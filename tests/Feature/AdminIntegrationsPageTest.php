<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\IdentityRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminIntegrationsPageTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        self::assertSame('touba_phase2_test', DB::connection()->getDatabaseName());
        $this->seed(IdentityRolesSeeder::class);
    }

    public function test_integration_reference_is_restricted_to_system_managers(): void
    {
        $admin = User::factory()->create(['phone' => '+989121239991', 'totp_secret' => 'JBSWY3DPEHPK3PXP', 'totp_enabled_at' => now()]);
        $admin->roles()->attach(Role::query()->where('slug', 'super-administrator')->value('id'));

        $this->actingAs($admin)->get(route('admin.integrations'))
            ->assertOk()
            ->assertSeeText('SpotPlayer')
            ->assertSeeText('Max SMS / پنل‌چی')
            ->assertSeeText('زرین‌پال')
            ->assertSeeText('هیچ اتصال، کلید یا تراکنش زنده‌ای')
            ->assertDontSee('name="api_key"')
            ->assertDontSee('name="merchant_id"');
    }

    public function test_content_manager_cannot_view_integration_configuration(): void
    {
        $manager = User::factory()->create(['phone' => '+989121239992', 'totp_secret' => 'JBSWY3DPEHPK3PXP', 'totp_enabled_at' => now()]);
        $manager->roles()->attach(Role::query()->where('slug', 'content-manager')->value('id'));

        $this->actingAs($manager)->get(route('admin.integrations'))->assertForbidden();
    }
}
