<?php

declare(strict_types=1);

// Disposable SPECIALIST reference harness. Never point this at a production DB.
require __DIR__.'/tests/reference-bootstrap.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\{Category, City, Client, Lead, LeadMasterResponse, Master, MasterDistributionState, MasterWeightChange, PhoneCall};
use App\Services\{LeadDistributionService, LeadOfferAcceptanceService, MasterWeightService, TelegramLeadMessageService};
use Illuminate\Support\Facades\{DB, Http, Schema};

if (DB::getDefaultConnection() !== 'mysql'
    || DB::connection()->getDatabaseName() !== 'leadcontrol_specialist_reference_test'
    || !str_starts_with(DB::selectOne('SELECT CURRENT_USER() AS u')->u, 'leadcontrol_reference_test@')) {
    throw new RuntimeException('Unsafe reference target: '.DB::getDefaultConnection().'/'.DB::connection()->getDatabaseName().'/'.DB::selectOne('SELECT CURRENT_USER() AS u')->u);
}
DB::statement('SET SESSION innodb_lock_wait_timeout = 8');
Http::preventStrayRequests();

function fixture(string $name): array {
    $category = Category::create(['name' => 'Refrigerator', 'slug' => 'concurrency-'.$name]);
    $city = City::create(['name' => 'Yerevan', 'slug' => 'concurrency-'.$name,
        'is_active' => true, 'district_coverage_enabled' => false, 'currency_code' => 'AMD']);
    $phones = ['accept' => '+37499000001', 'swrr' => '+37499000002',
        'weight' => '+37499000003', 'reserve' => '+37499000004'];
    $client = Client::create(['phone' => $phones[$name]]);
    $call = PhoneCall::create(['client_id' => $client->id, 'category_id' => $category->id, 'from_phone' => $client->phone]);
    $lead = Lead::create(['client_id' => $client->id, 'phone_call_id' => $call->id,
        'category_id' => $category->id, 'city_id' => $city->id, 'status' => 'new',
        'distribution_status' => $name === 'swrr' ? Lead::DISTRIBUTION_STATUS_PERSONAL : Lead::DISTRIBUTION_STATUS_BROADCAST,
        'distribution_cycle' => 1, 'broadcast_started_at' => $name === 'swrr' ? null : now()]);
    $masters = [];
    foreach ([1, 2] as $n) {
        $master = Master::create(['name' => 'Concurrent '.$n, 'is_active' => true,
            'distribution_weight' => $name === 'swrr' ? ($n === 1 ? 2 : 1) : 50,
            'distribution_pool' => 'main']);
        $master->categories()->attach($category->id);
        $master->cities()->attach($city->id);
        $masters[] = $master;
    }
    return [$lead, $masters];
}

function response(Lead $lead, Master $master, bool $sent = true): LeadMasterResponse {
    return LeadMasterResponse::create(['lead_id' => $lead->id, 'master_id' => $master->id,
        'type' => LeadMasterResponse::TYPE_BROADCAST, 'distribution_cycle' => 1,
        'offered_at' => now(), 'sent_at' => $sent ? now() : null,
        'response_status' => LeadMasterResponse::STATUS_PENDING]);
}

function ensure(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

if (($argv[1] ?? '') === 'worker') {
    [$script, , $scenario, $barrier, $slot, $leadId, $masterId, $responseId] = $argv;
    $reservationWrites = 0;
    if ($scenario === 'reserve') {
        LeadMasterResponse::updating(function (LeadMasterResponse $row) use (&$reservationWrites): void {
            if ($row->isDirty('broadcast_delivery_attempted_at')
                && $row->getOriginal('broadcast_delivery_attempted_at') === null) {
                $reservationWrites++;
            }
        });
    }
    file_put_contents($barrier.'.ready.'.$slot, (string) getmypid());
    $deadline = microtime(true) + 10;
    while (!is_file($barrier.'.go')) {
        if (microtime(true) > $deadline) throw new RuntimeException('Barrier timeout');
        usleep(10000);
    }
    file_put_contents($barrier.'.attempt.'.$slot, (string) microtime(true));
    $started = microtime(true);
    try {
        $result = match ($scenario) {
            'accept' => app(LeadOfferAcceptanceService::class)->accept((int) $responseId, Master::findOrFail($masterId))['result'],
            'swrr' => app(LeadDistributionService::class)->buildSequence(Lead::findOrFail($leadId))->pluck('id')->all(),
            'weight' => app(MasterWeightService::class)->applyEvent(Master::findOrFail($masterId), MasterWeightChange::EVENT_OFFER_ACCEPTED,
                'concurrency:weight:event', Lead::findOrFail($leadId))->id,
            'reserve' => app(TelegramLeadMessageService::class)->sendBroadcastOffer(
                Lead::findOrFail($leadId), LeadMasterResponse::findOrFail($responseId))->broadcast_delivery_attempted_at !== null,
            default => throw new RuntimeException('Unknown scenario'),
        };
        echo json_encode(['slot' => $slot, 'result' => $result,
            'reservation_writes' => $reservationWrites,
            'elapsed_ms' => round((microtime(true)-$started)*1000)], JSON_THROW_ON_ERROR);
    } catch (Throwable $e) {
        echo json_encode(['slot' => $slot, 'exception' => get_class($e), 'message' => $e->getMessage(),
            'elapsed_ms' => round((microtime(true)-$started)*1000)], JSON_THROW_ON_ERROR);
        exit(2);
    }
    exit;
}

if (($argv[1] ?? '') !== 'run') throw new RuntimeException('Use run or worker');
require __DIR__.'/tests/Feature/BroadcastLifecycleTest.php';
$test = new Tests\Feature\BroadcastLifecycleTest('test_first_broadcast_accept_wins_and_cancels_competitors');
(new ReflectionMethod($test, 'migrateDatabases'))->invoke($test);

$work = __DIR__.'/storage/concurrency';
if (!is_dir($work)) mkdir($work, 0700, true);
$report = [];
foreach (['accept', 'swrr', 'weight', 'reserve'] as $scenario) {
    [$lead, $masters] = fixture($scenario);
    $secondLead = null;
    $responses = [];
    if ($scenario === 'swrr') {
        $secondLead = Lead::create(['client_id' => $lead->client_id, 'phone_call_id' => $lead->phone_call_id,
            'category_id' => $lead->category_id, 'city_id' => $lead->city_id, 'status' => 'new',
            'distribution_status' => Lead::DISTRIBUTION_STATUS_PERSONAL, 'distribution_cycle' => 1]);
    } else {
        $responses[] = response($lead, $masters[0], $scenario !== 'reserve');
        if ($scenario === 'accept') $responses[] = response($lead, $masters[1]);
    }
    $barrier = $work.'/'.bin2hex(random_bytes(8));
    $resourceId = $scenario === 'swrr' || $scenario === 'weight' ? $masters[0]->id : $lead->id;
    DB::beginTransaction();
    DB::table($scenario === 'swrr' || $scenario === 'weight' ? 'masters' : 'leads')
        ->where('id', $resourceId)->lockForUpdate()->first();
    $processes = [];
    try {
        foreach ([0, 1] as $slot) {
            $targetLead = $scenario === 'swrr' && $slot === 1 ? $secondLead : $lead;
            $master = $scenario === 'accept' ? $masters[$slot] : $masters[0];
            $response = $scenario === 'accept' ? $responses[$slot] : ($responses[0] ?? null);
            $command = [PHP_BINARY, __FILE__, 'worker', $scenario, $barrier, (string) $slot,
                (string) $targetLead->id, (string) $master->id, (string) ($response?->id ?? 0)];
            $out = $barrier.'.out.'.$slot; $err = $barrier.'.err.'.$slot;
            $proc = proc_open($command, [0 => ['pipe','r'], 1 => ['file',$out,'w'], 2 => ['file',$err,'w']], $pipes, __DIR__);
            if (!is_resource($proc)) throw new RuntimeException('Worker start failed');
            fclose($pipes[0]);
            $processes[] = [$proc, $out, $err];
        }
        $deadline = microtime(true) + 10;
        while (!is_file($barrier.'.ready.0') || !is_file($barrier.'.ready.1')) {
            if (microtime(true) > $deadline) throw new RuntimeException('Ready timeout');
            usleep(10000);
        }
        file_put_contents($barrier.'.go', '1');
        while (!is_file($barrier.'.attempt.0') || !is_file($barrier.'.attempt.1')) {
            if (microtime(true) > $deadline) throw new RuntimeException('Attempt timeout');
            usleep(10000);
        }
        usleep(350000);
        DB::commit();
        $outcomes = [];
        foreach ($processes as [$proc, $out, $err]) {
            $deadline = microtime(true) + 12;
            while (proc_get_status($proc)['running']) {
                if (microtime(true) > $deadline) { proc_terminate($proc); throw new RuntimeException('Worker execution timeout'); }
                usleep(20000);
            }
            proc_close($proc);
            $outcomes[] = json_decode(file_get_contents($out), true, flags: JSON_THROW_ON_ERROR);
            ensure(file_get_contents($err) === '', 'Worker stderr: '.file_get_contents($err));
        }
        ensure(count($outcomes) === 2 && !isset($outcomes[0]['exception']) && !isset($outcomes[1]['exception']),
            'Concurrent worker failed');
        $final = match ($scenario) {
            'accept' => ['lead_owner' => Lead::findOrFail($lead->id)->claimed_by_master_id,
                'accepted' => LeadMasterResponse::where('lead_id',$lead->id)->where('response_status','accepted')->count(),
                'weights' => MasterWeightChange::where('lead_id',$lead->id)->count()],
            'swrr' => MasterDistributionState::where('city_id',$lead->city_id)->orderBy('master_id')
                ->get(['master_id','rotation_balance','first_offers_count'])->toArray(),
            'weight' => ['weight' => Master::findOrFail($masters[0]->id)->distribution_weight,
                'events' => MasterWeightChange::where('event_key','concurrency:weight:event')->count()],
            'reserve' => ['reserved' => LeadMasterResponse::findOrFail($responses[0]->id)->broadcast_delivery_attempted_at !== null,
                'sent' => LeadMasterResponse::findOrFail($responses[0]->id)->sent_at],
        };
        if ($scenario === 'accept') ensure($final['accepted'] === 1 && $final['weights'] === 1
            && in_array($final['lead_owner'], array_column($masters,'id')), 'Double/missing acceptance');
        if ($scenario === 'swrr') ensure(count($final) === 2
            && array_sum(array_column($final,'first_offers_count')) === 2
            && array_column($final,'rotation_balance') === [1,-1]
            && in_array([$masters[0]->id, $masters[1]->id], array_column($outcomes, 'result'), true)
            && in_array([$masters[1]->id, $masters[0]->id], array_column($outcomes, 'result'), true),
            'Lost or non-serial SWRR update');
        if ($scenario === 'weight') ensure($final['events'] === 1 && $final['weight'] === 51, 'Double weight adjustment');
        if ($scenario === 'reserve') ensure($final['reserved'] && $final['sent'] === null
            && array_sum(array_column($outcomes, 'reservation_writes')) === 1, 'Double/missing reservation');
        $report[$scenario] = ['outcomes' => $outcomes, 'final' => $final];
    } finally {
        if (DB::transactionLevel() > 0) DB::rollBack();
        foreach ($processes as [$proc]) if (is_resource($proc) && proc_get_status($proc)['running']) proc_terminate($proc);
    }
}
echo json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
