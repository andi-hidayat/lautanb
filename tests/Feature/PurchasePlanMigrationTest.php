<?php

namespace Tests\Feature;

use App\Models\PurchasePlan;
use App\Models\PurchasePlanItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PurchasePlanMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_migration_creates_the_final_purchase_plan_schema_and_cascades_items(): void
    {
        $this->assertSame([
            'id',
            'purchase_item_name',
            'year',
            'description',
            'purpose',
            'company',
            'created_at',
            'updated_at',
            'document_type',
            'order_number',
            'order_date',
            'recipient_name',
            'recipient_address',
            'recipient_phone',
            'attention',
            'requisition_number',
            'quotation_number',
            'delivery_terms',
            'payment_terms',
            'special_comments',
            'tax_percentage',
            'tax_amount',
            'pph_amount',
            'approval_status',
            'president_director_signature',
            'president_director_signed_by',
            'president_director_signed_at',
            'rejection_reason',
            'rejected_by',
            'rejected_at',
        ], Schema::getColumnListing('purchase_plans'));

        $this->assertSame([
            'id',
            'purchase_plan_id',
            'item_name',
            'unit_price',
            'quantity',
            'total_cost',
            'created_at',
            'updated_at',
            'supplier_name',
            'spesification',
            'attachment',
            'image_attachments',
            'pdf_attachments',
            'unit',
        ], Schema::getColumnListing('purchase_plan_items'));

        $plan = PurchasePlan::factory()->create();
        $item = PurchasePlanItem::factory()->for($plan, 'purchasePlan')->create();

        $plan->delete();

        $this->assertDatabaseMissing('purchase_plan_items', [
            'id' => $item->id,
        ]);
    }

    public function test_legacy_sales_order_records_and_sequences_are_migrated_to_service_order(): void
    {
        $plan = PurchasePlan::factory()->create([
            'document_type' => 'sales_order',
            'order_number' => '058/SO-LBI/IX/26',
        ]);

        DB::table('purchase_plan_order_sequences')->insert([
            [
                'company' => 'lbi',
                'document_type' => 'sales_order',
                'sequence_year' => 2026,
                'last_number' => 58,
            ],
            [
                'company' => 'lbi',
                'document_type' => 'service_order',
                'sequence_year' => 2026,
                'last_number' => 52,
            ],
        ]);

        $migration = require database_path('migrations/2026_12_02_142858_rename_sales_order_to_service_order_in_purchase_plans.php');
        $migration->up();

        $this->assertDatabaseHas('purchase_plans', [
            'id' => $plan->id,
            'document_type' => 'service_order',
            'order_number' => '058/SO-LBI/IX/26',
        ]);
        $this->assertDatabaseHas('purchase_plan_order_sequences', [
            'company' => 'lbi',
            'document_type' => 'service_order',
            'sequence_year' => 2026,
            'last_number' => 58,
        ]);
        $this->assertDatabaseMissing('purchase_plan_order_sequences', [
            'company' => 'lbi',
            'document_type' => 'sales_order',
            'sequence_year' => 2026,
        ]);
    }
}
