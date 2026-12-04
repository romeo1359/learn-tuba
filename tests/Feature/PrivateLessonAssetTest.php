<?php

namespace Tests\Feature;

use App\Models\LessonAsset;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateLessonAssetTest extends TestCase
{
    use DatabaseTransactions;

    private string $testDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        self::assertSame('mysql', DB::connection()->getDriverName());
        self::assertSame('touba_phase2_test', DB::connection()->getDatabaseName());
        $this->testDirectory = 'integration-'.bin2hex(random_bytes(6));
        Storage::disk('private')->makeDirectory($this->testDirectory);
    }

    protected function tearDown(): void
    {
        Storage::disk('private')->deleteDirectory($this->testDirectory);
        parent::tearDown();
    }

    public function test_published_preview_is_downloadable_but_paid_asset_is_not_public(): void
    {
        $lesson = $this->lesson('published');
        Storage::disk('private')->put($this->testDirectory.'/preview.txt', 'safe preview');
        Storage::disk('private')->put($this->testDirectory.'/full.txt', 'paid course content');
        $preview = $this->asset($lesson, $this->testDirectory.'/preview.txt', true);
        $private = $this->asset($lesson, $this->testDirectory.'/full.txt', false);

        $this->get(route('lesson-assets.show', $preview))->assertOk()->assertDownload('preview.txt');
        $this->get(route('lesson-assets.show', $private))->assertForbidden();
    }

    public function test_active_entitlement_grants_private_asset_and_revocation_removes_access(): void
    {
        $lesson = $this->lesson('published');
        Storage::disk('private')->put($this->testDirectory.'/full-entitled.txt', 'paid course content');
        $asset = $this->asset($lesson, $this->testDirectory.'/full-entitled.txt', false);
        $user = User::factory()->create(['phone' => '+989121234577']);
        $productId = DB::table('products')->insertGetId([
            'type' => 'lesson', 'name' => 'Test product', 'slug' => 'test-product-'.$user->id,
            'price_rial' => 1000, 'status' => 'published', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'public_id' => (string) str()->uuid(), 'user_id' => $user->id, 'status' => 'paid',
            'subtotal_rial' => 1000, 'discount_rial' => 0, 'total_rial' => 1000,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $orderItemId = DB::table('order_items')->insertGetId([
            'order_id' => $orderId, 'product_id' => $productId, 'product_type_snapshot' => 'lesson',
            'name_snapshot' => 'Test product', 'unit_price_rial' => 1000, 'quantity' => 1,
            'line_total_rial' => 1000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($user)->get(route('lesson-assets.show', $asset))->assertForbidden();
        $entitlementId = DB::table('entitlements')->insertGetId([
            'user_id' => $user->id, 'lesson_id' => $lesson, 'source_order_item_id' => $orderItemId,
            'granted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($user)->get(route('lesson-assets.show', $asset))->assertOk();
        DB::table('entitlements')->where('id', $entitlementId)->update(['revoked_at' => now()]);
        $this->actingAs($user)->get(route('lesson-assets.show', $asset))->assertForbidden();
    }

    public function test_storage_path_traversal_is_rejected(): void
    {
        $lesson = $this->lesson('published');
        $asset = $this->asset($lesson, '../.env', true);
        $this->get(route('lesson-assets.show', $asset))->assertNotFound();
    }

    private function lesson(string $status): int
    {
        $courseId = DB::table('courses')->insertGetId([
            'title' => 'Asset test course', 'slug' => 'asset-test-course-'.$status.'-'.str()->random(8),
            'status' => $status, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('lessons')->insertGetId([
            'course_id' => $courseId, 'title' => 'Asset test lesson', 'slug' => 'asset-test-lesson',
            'sort_order' => 1, 'status' => $status, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function asset(int $lessonId, string $path, bool $preview): LessonAsset
    {
        return LessonAsset::query()->create([
            'lesson_id' => $lessonId, 'kind' => 'document', 'storage_disk' => 'private', 'storage_path' => $path,
            'original_name' => basename($path), 'mime_type' => 'text/plain', 'size_bytes' => 20, 'is_preview' => $preview,
        ]);
    }
}
