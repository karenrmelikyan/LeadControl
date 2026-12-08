<?php

declare(strict_types=1);

require dirname(__DIR__).'/mysql-bootstrap.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\{Category, City, Company, Contractor, District, User};
use App\Services\CoverageService;
use Illuminate\Support\Facades\DB;

if (DB::getDefaultConnection() !== 'mysql'
    || DB::connection()->getDatabaseName() !== 'leadcontrol_test'
    || !str_starts_with(DB::selectOne('SELECT CURRENT_USER() AS u')->u, 'leadcontrol_test@')) {
    throw new RuntimeException('Unsafe concurrency test database');
}
DB::statement('SET SESSION innodb_lock_wait_timeout = 8');

if (($argv[1] ?? '') === 'worker') {
    [$script, , $mode, $barrier, $slot, $companyId, $contractorId, $cityId, $categoryId, $districtId, $actorId] = $argv;
    file_put_contents($barrier.'.ready.'.$slot, (string) getmypid());
    $deadline=microtime(true)+10;
    while (!is_file($barrier.'.go')) {
        if (microtime(true)>$deadline) throw new RuntimeException('Barrier timeout');
        usleep(10000);
    }
    file_put_contents($barrier.'.attempt.'.$slot, (string) microtime(true));
    $start=microtime(true);
    try {
        app(CoverageService::class)->add((int)$companyId,(int)$contractorId,(int)$cityId,(int)$categoryId,
            $districtId === 'null' ? null : (int)$districtId,(int)$actorId);
        $outcome='created';
    } catch (\Illuminate\Validation\ValidationException $e) {
        $outcome='rejected';
    }
    echo json_encode(['slot'=>$slot,'outcome'=>$outcome,'elapsed_ms'=>round((microtime(true)-$start)*1000)],JSON_THROW_ON_ERROR);
    exit;
}

if (($argv[1] ?? '') !== 'run') throw new RuntimeException('Use run');
$root=dirname(__DIR__,2);
$work=$root.'/storage/app/coverage-concurrency';
if (!is_dir($work)) mkdir($work,0700,true);
$report=[];
foreach (['duplicate','mixed'] as $mode) {
    $tag=bin2hex(random_bytes(5));
    $user=User::create(['name'=>'Concurrency Test','email'=>$tag.'@example.test','password'=>bcrypt('synthetic-password')]);
    $company=Company::create(['name'=>'Concurrency '.$tag,'slug'=>'concurrency-'.$tag]);
    $city=City::create(['company_id'=>$company->id,'country_code'=>'US','name'=>'Metro','slug'=>'metro',
        'timezone'=>'UTC','currency_code'=>'USD']);
    $category=Category::create(['company_id'=>$company->id,'name'=>'Service','slug'=>'service']);
    DB::table('city_categories')->insert(['company_id'=>$company->id,'city_id'=>$city->id,'category_id'=>$category->id,
        'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
    $contractor=Contractor::create(['company_id'=>$company->id,'display_name'=>'Worker']);
    $district=District::create(['company_id'=>$company->id,'city_id'=>$city->id,'name'=>'North','slug'=>'north']);
    $barrier=$work.'/'.$tag;
    DB::beginTransaction();
    DB::table('contractors')->where('id',$contractor->id)->lockForUpdate()->first();
    $processes=[];
    try {
        foreach ([0,1] as $slot) {
            $districtArg=$mode==='mixed' && $slot===1 ? (string)$district->id : 'null';
            $command=[PHP_BINARY,__FILE__,'worker',$mode,$barrier,(string)$slot,(string)$company->id,
                (string)$contractor->id,(string)$city->id,(string)$category->id,$districtArg,(string)$user->id];
            $out=$barrier.'.out.'.$slot; $err=$barrier.'.err.'.$slot;
            $proc=proc_open($command,[0=>['pipe','r'],1=>['file',$out,'w'],2=>['file',$err,'w']],$pipes,$root);
            if (!is_resource($proc)) throw new RuntimeException('Worker start failed');
            fclose($pipes[0]);
            $processes[]=[$proc,$out,$err];
        }
        $deadline=microtime(true)+10;
        while (!is_file($barrier.'.ready.0') || !is_file($barrier.'.ready.1')) {
            if (microtime(true)>$deadline) throw new RuntimeException('Ready timeout');
            usleep(10000);
        }
        file_put_contents($barrier.'.go','1');
        while (!is_file($barrier.'.attempt.0') || !is_file($barrier.'.attempt.1')) {
            if (microtime(true)>$deadline) throw new RuntimeException('Attempt timeout');
            usleep(10000);
        }
        usleep(350000);
        DB::commit();
        $outcomes=[];
        foreach ($processes as [$proc,$out,$err]) {
            $deadline=microtime(true)+12;
            while (proc_get_status($proc)['running']) {
                if (microtime(true)>$deadline) {proc_terminate($proc);throw new RuntimeException('Execution timeout');}
                usleep(20000);
            }
            proc_close($proc);
            if (file_get_contents($err)!=='') throw new RuntimeException('Worker stderr: '.file_get_contents($err));
            $outcomes[]=json_decode(file_get_contents($out),true,flags:JSON_THROW_ON_ERROR);
        }
        $active=DB::table('contractor_coverages')->where('company_id',$company->id)
            ->where('contractor_id',$contractor->id)->where('is_active',true)->get();
        $audit=DB::table('contractor_changes')->where('company_id',$company->id)
            ->where('contractor_id',$contractor->id)->count();
        if (count(array_filter($outcomes,fn ($x)=>$x['outcome']==='created'))!==1
            || count(array_filter($outcomes,fn ($x)=>$x['outcome']==='rejected'))!==1
            || $active->count()!==1 || $audit!==1) {
            throw new RuntimeException('Concurrency invariant failed: '.json_encode($outcomes));
        }
        $report[$mode]=['outcomes'=>$outcomes,'active_rows'=>$active->count(),
            'district_id'=>$active->first()->district_id,'audit_rows'=>$audit];
    } finally {
        if (DB::transactionLevel()>0) DB::rollBack();
        foreach ($processes as [$proc]) if (is_resource($proc) && proc_get_status($proc)['running']) proc_terminate($proc);
    }
}
echo json_encode($report,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
