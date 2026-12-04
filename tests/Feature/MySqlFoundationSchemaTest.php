<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class MySqlFoundationSchemaTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        self::assertSame('testing', app()->environment());
        self::assertSame('mysql', DB::connection()->getDriverName());
        self::assertSame('touba_phase2_test', DB::connection()->getDatabaseName());
    }

    public function test_all_application_tables_use_innodb_and_utf8mb4(): void
    {
        $tables = DB::select(
            'SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?',
            ['touba_phase2_test'],
        );

        self::assertNotEmpty($tables);

        foreach ($tables as $table) {
            self::assertSame('InnoDB', $table->ENGINE, $table->TABLE_NAME.' engine');
            self::assertStringStartsWith('utf8mb4_', $table->TABLE_COLLATION, $table->TABLE_NAME.' collation');
        }
    }

    public function test_money_columns_are_integer_rial_and_not_float(): void
    {
        $columns = DB::select(
            "SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, COLUMN_COMMENT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND RIGHT(COLUMN_NAME, 5) = '_rial'",
            ['touba_phase2_test'],
        );

        self::assertNotEmpty($columns);

        foreach ($columns as $column) {
            self::assertContains($column->DATA_TYPE, ['bigint', 'int', 'mediumint', 'smallint', 'tinyint']);
            self::assertStringContainsString('Iranian rial (IRR)', $column->COLUMN_COMMENT);
        }
    }

    public function test_normalized_phone_has_database_uniqueness(): void
    {
        DB::table('users')->insertGetId([
            'phone' => '+989121234567',
            'name' => 'آزمون',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);
        DB::table('users')->insert([
            'phone' => '+989121234567',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_foreign_keys_and_product_lesson_pair_are_enforced(): void
    {
        $courseId = DB::table('courses')->insertGetId([
            'title' => 'دوره آزمایشی',
            'slug' => 'foundation-test-course',
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $lessonId = DB::table('lessons')->insertGetId([
            'course_id' => $courseId,
            'title' => 'جلسه آزمایشی',
            'slug' => 'foundation-test-lesson',
            'sort_order' => 1,
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $productId = DB::table('products')->insertGetId([
            'type' => 'lesson',
            'name' => 'محصول آزمایشی',
            'slug' => 'foundation-test-product',
            'price_rial' => 123456789,
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('product_lessons')->insert(['product_id' => $productId, 'lesson_id' => $lessonId]);

        $this->expectException(QueryException::class);
        DB::table('product_lessons')->insert(['product_id' => $productId, 'lesson_id' => $lessonId]);
    }

    public function test_missing_course_foreign_key_is_rejected(): void
    {
        $this->expectException(QueryException::class);

        DB::table('lessons')->insert([
            'course_id' => 999999999,
            'title' => 'جلسه نامعتبر',
            'slug' => 'missing-course-lesson',
            'sort_order' => 1,
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_destination_amount_reservations_cannot_be_duplicated(): void
    {
        $userId = DB::table('users')->insertGetId([
            'phone' => '+989121234568',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'public_id' => (string) str()->uuid(),
            'user_id' => $userId,
            'status' => 'pending',
            'subtotal_rial' => 100000,
            'discount_rial' => 0,
            'total_rial' => 100000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $bankAccountId = DB::table('bank_accounts')->insertGetId([
            'provider' => 'saman',
            'label' => 'Test account',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $intentId = DB::table('payment_intents')->insertGetId([
            'public_id' => (string) str()->uuid(),
            'order_id' => $orderId,
            'bank_account_id' => $bankAccountId,
            'amount_rial' => 100001,
            'status' => 'reserved',
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $reservation = [
            'bank_account_id' => $bankAccountId,
            'payment_intent_id' => $intentId,
            'amount_rial' => 100001,
            'quarantine_until' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('amount_reservations')->insert($reservation);

        $secondIntentId = DB::table('payment_intents')->insertGetId([
            'public_id' => (string) str()->uuid(),
            'order_id' => $orderId,
            'bank_account_id' => $bankAccountId,
            'amount_rial' => 100001,
            'status' => 'reserved',
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);
        DB::table('amount_reservations')->insert([
            ...$reservation,
            'payment_intent_id' => $secondIntentId,
        ]);
    }
}
