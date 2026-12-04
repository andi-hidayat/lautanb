<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->renameDocumentType('sales_order', 'service_order');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->renameDocumentType('service_order', 'sales_order');
    }

    private function renameDocumentType(string $from, string $to): void
    {
        DB::transaction(function () use ($from, $to): void {
            $sequences = DB::table('purchase_plan_order_sequences')
                ->where('document_type', $from)
                ->get();

            foreach ($sequences as $sequence) {
                $destination = DB::table('purchase_plan_order_sequences')
                    ->where('company', $sequence->company)
                    ->where('document_type', $to)
                    ->where('sequence_year', $sequence->sequence_year)
                    ->first();

                if ($destination === null) {
                    DB::table('purchase_plan_order_sequences')
                        ->where('id', $sequence->id)
                        ->update(['document_type' => $to]);

                    continue;
                }

                DB::table('purchase_plan_order_sequences')
                    ->where('id', $destination->id)
                    ->update([
                        'last_number' => max((int) $destination->last_number, (int) $sequence->last_number),
                    ]);

                DB::table('purchase_plan_order_sequences')
                    ->where('id', $sequence->id)
                    ->delete();
            }

            DB::table('purchase_plans')
                ->where('document_type', $from)
                ->update(['document_type' => $to]);
        });
    }
};
