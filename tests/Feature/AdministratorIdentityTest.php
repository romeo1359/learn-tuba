<?php

namespace Tests\Feature;

use App\Domain\Identity\RoleAssignmentService;
use App\Domain\Identity\Totp;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\IdentityRolesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministratorIdentityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        self::assertSame('mysql', DB::connection()->getDriverName());
        self::assertSame('touba_phase2_test', DB::connection()->getDatabaseName());
        $this->seed(IdentityRolesSeeder::class);
    }

    public function test_admin_requires_password_then_totp_setup_before_authenticated_session(): void
    {
        $user = $this->administrator(['totp_secret' => null, 'totp_enabled_at' => null]);
        $this->post(route('admin.login.store'), ['phone' => '۰۹۱۲۱۲۳۴۵۶۷', 'password' => 'Strong-test-password-2026'])
            ->assertRedirect(route('admin.two-factor.enroll'));
        self::assertGuest();

        $secret = (string) session('admin.totp_setup_secret');
        self::assertNotSame('', $secret);
        $step = intdiv(now()->timestamp, 30);
        $code = app(Totp::class)->code($secret, $step);
        $this->post(route('admin.two-factor.enroll.store'), ['code' => $code])
            ->assertRedirect(route('admin.recovery-codes'));
        $this->assertAuthenticatedAs($user);
        self::assertNotNull($user->fresh()->totp_enabled_at);
        self::assertSame(10, count($user->fresh()->recovery_codes));

        $recoveryCodes = session('admin.recovery_codes_once');
        self::assertCount(10, $recoveryCodes);
        $this->get(route('admin.recovery-codes'))->assertOk()->assertSeeText($recoveryCodes[0]);
        $this->get(route('admin.recovery-codes'))->assertNotFound();
    }

    public function test_totp_code_cannot_be_replayed_for_a_second_session(): void
    {
        $this->travelTo(now()->startOfMinute());
        $user = $this->administrator(['totp_secret' => null, 'totp_enabled_at' => null]);
        $this->post(route('admin.login.store'), ['phone' => '09121234567', 'password' => 'Strong-test-password-2026'])
            ->assertRedirect(route('admin.two-factor.enroll'));
        $secret = (string) session('admin.totp_setup_secret');
        $step = intdiv(now()->timestamp, 30);
        $totp = app(Totp::class);
        $this->post(route('admin.two-factor.enroll.store'), ['code' => $totp->code($secret, $step)])
            ->assertRedirect(route('admin.recovery-codes'));

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.login.store'), ['phone' => '09121234567', 'password' => 'Strong-test-password-2026'])
            ->assertRedirect(route('admin.two-factor.challenge'));
        $this->post(route('admin.two-factor.verify'), ['code' => $totp->code($secret, $step)])
            ->assertSessionHasErrors('code');
        self::assertGuest();

        $this->travel(30)->seconds();
        $nextStep = intdiv(now()->timestamp, 30);
        $this->post(route('admin.two-factor.verify'), ['code' => $totp->code($secret, $nextStep)])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_recovery_code_is_consumed_once(): void
    {
        $user = $this->administrator();
        $rawCode = strtoupper(bin2hex(random_bytes(5)));
        $user->forceFill(['recovery_codes' => [Hash::make($rawCode)]])->save();
        $this->post(route('admin.login.store'), ['phone' => '09121234567', 'password' => 'Strong-test-password-2026'])
            ->assertRedirect(route('admin.two-factor.challenge'));
        $this->post(route('admin.two-factor.verify'), ['code' => $rawCode])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        self::assertCount(0, $user->fresh()->recovery_codes);

        $this->post(route('admin.logout'));
        $this->post(route('admin.login.store'), ['phone' => '09121234567', 'password' => 'Strong-test-password-2026']);
        $this->post(route('admin.two-factor.verify'), ['code' => $rawCode])->assertSessionHasErrors('code');
        self::assertGuest();
    }

    public function test_non_super_administrator_cannot_grant_privileged_roles(): void
    {
        $this->expectException(AuthorizationException::class);
        $manager = User::factory()->create(['phone' => '+989121234580', 'totp_secret' => 'JBSWY3DPEHPK3PXP', 'totp_enabled_at' => now()]);
        $manager->roles()->attach(Role::query()->where('slug', 'administrator')->value('id'));
        $target = User::factory()->create(['phone' => '+989121234581']);
        $privilegedRole = Role::query()->where('slug', 'super-administrator')->firstOrFail();

        app(RoleAssignmentService::class)->assign($manager, $target, $privilegedRole);
    }

    public function test_admin_login_uses_generic_failure_and_does_not_authenticate_invalid_user(): void
    {
        $this->post(route('admin.login.store'), ['phone' => '09129999999', 'password' => 'wrong-secret'])
            ->assertSessionHasErrors('phone')
            ->assertDontSee('09129999999');
        self::assertGuest();
    }

    public function test_inactive_admin_is_not_allowed_to_login(): void
    {
        $this->administrator(['is_active' => false]);
        $this->post(route('admin.login.store'), ['phone' => '09121234567', 'password' => 'Strong-test-password-2026'])
            ->assertSessionHasErrors('phone');
        self::assertGuest();
    }

    public function test_student_cannot_enter_administrator_routes(): void
    {
        $student = User::factory()->create(['phone' => '+989121234568']);
        $student->roles()->attach(Role::query()->where('slug', 'student')->value('id'));
        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.health'))->assertForbidden();
    }

    public function test_content_manager_has_dashboard_but_not_system_health_permission(): void
    {
        $manager = User::factory()->create(['phone' => '+989121234569']);
        $manager->roles()->attach(Role::query()->where('slug', 'content-manager')->value('id'));
        $manager->forceFill(['totp_secret' => 'JBSWY3DPEHPK3PXP', 'totp_enabled_at' => now(), 'recovery_codes' => []])->save();
        $this->actingAs($manager)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($manager)->get(route('admin.health'))->assertForbidden();
    }

    public function test_health_route_never_renders_environment_credentials(): void
    {
        $user = $this->administrator(['totp_secret' => 'ANY-SECRET']);
        $user->forceFill(['totp_enabled_at' => now(), 'recovery_codes' => []])->save();
        $this->actingAs($user)->get(route('admin.health'))->assertOk()->assertDontSee('DB_PASSWORD')->assertDontSee('DB_USERNAME');
    }

    private function administrator(array $attributes = []): User
    {
        $user = User::factory()->create([
            'phone' => '+989121234567',
            'password' => Hash::make('Strong-test-password-2026'),
            'totp_secret' => 'JBSWY3DPEHPK3PXP',
            'totp_enabled_at' => now(),
            'recovery_codes' => [],
            ...$attributes,
        ]);
        $role = Role::query()->where('slug', 'super-administrator')->firstOrFail();
        $user->roles()->attach($role->id);

        return $user;
    }
}
