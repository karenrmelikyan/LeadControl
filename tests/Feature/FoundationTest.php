<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') !== 'mysql'
            || DB::connection()->getDatabaseName() !== 'leadcontrol_test') {
            throw new \RuntimeException('Unsafe test database.');
        }
    }

    public function test_registration_validation_hashing_and_protected_route(): void
    {
        $this->get('/companies')->assertRedirect('/login');
        $this->post('/register', ['name'=>'A', 'email'=>'bad', 'password'=>'short'])
            ->assertSessionHasErrors(['email','password']);
        $this->post('/register', ['name'=>'Alice', 'email'=>'alice@example.test',
            'password'=>'long-secret-123', 'password_confirmation'=>'long-secret-123'])
            ->assertRedirect('/companies');
        $this->assertAuthenticated();
        $user = User::where('email','alice@example.test')->firstOrFail();
        $this->assertNotSame('long-secret-123', $user->getRawOriginal('password'));
        $this->assertNotNull($user->public_id);
    }

    public function test_login_failure_success_and_logout(): void
    {
        $user = User::factory()->create(['password'=>'long-secret-123']);
        $this->post('/login', ['email'=>$user->email, 'password'=>'wrong'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email'=>$user->email, 'password'=>'long-secret-123'])
            ->assertRedirect('/companies');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_company_owner_created_atomically_and_multiple_companies_accessible(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/companies', ['name'=>'First', 'slug'=>'first'])
            ->assertRedirect();
        $this->post('/companies', ['name'=>'Second', 'slug'=>'second'])->assertRedirect();
        $this->assertSame(2, Company::count());
        $this->assertSame(2, CompanyMembership::where('user_id',$user->id)
            ->where('role','owner')->where('status','active')->count());
        $this->get('/companies')->assertSee('First')->assertSee('Second');
        foreach (Company::all() as $company) {
            $this->get(route('companies.workspace',$company))->assertOk()->assertSee($company->name);
            $this->post(route('companies.select',$company))->assertRedirect(route('companies.workspace',$company));
        }
        $this->post('/companies', ['name'=>'Bad', 'slug'=>'first'])->assertSessionHasErrors('slug');
        $this->assertSame(2, Company::count());
    }

    public function test_company_creation_rolls_back_if_membership_insert_fails(): void
    {
        $user = User::factory()->create();
        CompanyMembership::creating(function (): void { throw new \RuntimeException('fixture failure'); });
        try {
            $this->actingAs($user)->post('/companies', ['name'=>'Atomic', 'slug'=>'atomic']);
        } catch (\RuntimeException $exception) {
            $this->assertSame('fixture failure', $exception->getMessage());
        }
        $this->assertDatabaseMissing('companies', ['slug'=>'atomic']);
    }

    public function test_cross_company_access_revocation_and_context_cleanup(): void
    {
        $alice = User::factory()->create(); $bob = User::factory()->create();
        $first = Company::create(['name'=>'First','slug'=>'first']);
        $second = Company::create(['name'=>'Second','slug'=>'second']);
        $first->memberships()->create(['user_id'=>$alice->id,'role'=>'owner','status'=>'active']);
        $second->memberships()->create(['user_id'=>$bob->id,'role'=>'owner','status'=>'active']);
        $this->actingAs($alice)->get(route('companies.workspace',$second))->assertNotFound();
        $this->post(route('companies.select',$second))->assertNotFound();
        $this->get('/companies')->assertSee('First')->assertDontSee('Second');
        $this->get(route('companies.workspace',$first))->assertOk();
        $this->expectException(\LogicException::class);
        app(TenantContext::class)->company();
    }

    public function test_inactive_membership_cannot_switch_and_roles_do_not_cross_companies(): void
    {
        $user = User::factory()->create();
        $first = Company::create(['name'=>'First','slug'=>'first']);
        $second = Company::create(['name'=>'Second','slug'=>'second']);
        $first->memberships()->create(['user_id'=>$user->id,'role'=>'owner','status'=>'active']);
        $second->memberships()->create(['user_id'=>$user->id,'role'=>'viewer','status'=>'active']);
        $this->actingAs($user)->assertTrue($user->can('company-owner',$first));
        $this->assertFalse($user->can('company-owner',$second));
        $this->get(route('companies.workspace',$second))->assertOk();
        $second->memberships()->where('user_id',$user->id)->update(['status'=>'disabled']);
        $this->get(route('companies.workspace',$second))->assertNotFound();
        $this->get(route('companies.workspace',$first))->assertOk();
    }

    public function test_password_reset_token_changes_password_without_real_mail(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        \Illuminate\Support\Facades\Notification::assertSentTo($user,
            \Illuminate\Auth\Notifications\ResetPassword::class);
        $token = \Illuminate\Support\Facades\Password::createToken($user);
        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'new-long-secret-123',
            'password_confirmation' => 'new-long-secret-123',
        ])->assertRedirect('/login');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('new-long-secret-123', $user->fresh()->password));
    }

    public function test_company_context_cannot_be_selected_by_manipulated_identifier(): void
    {
        $alice = User::factory()->create(); $bob = User::factory()->create();
        $mine = Company::create(['name'=>'Mine','slug'=>'mine']);
        $foreign = Company::create(['name'=>'Foreign','slug'=>'foreign']);
        $mine->memberships()->create(['user_id'=>$alice->id,'role'=>'owner','status'=>'active']);
        $foreign->memberships()->create(['user_id'=>$bob->id,'role'=>'owner','status'=>'active']);
        $this->actingAs($alice)->post('/companies', [
            'name'=>'Third', 'slug'=>'third', 'company_id'=>$foreign->id,
            'role'=>'owner', 'user_id'=>$bob->id,
        ])->assertRedirect();
        $created = Company::where('slug','third')->firstOrFail();
        $this->assertDatabaseHas('company_memberships', [
            'company_id'=>$created->id,'user_id'=>$alice->id,'role'=>'owner']);
        $this->assertDatabaseMissing('company_memberships', [
            'company_id'=>$created->id,'user_id'=>$bob->id]);
        $this->get('/companies/'.$foreign->public_id)->assertNotFound();
        $this->get('/companies/'.$foreign->id)->assertNotFound();
        $this->assertSame(0, CompanyMembership::where('company_id',$foreign->id)
            ->where('user_id',$alice->id)->count());
    }
}
