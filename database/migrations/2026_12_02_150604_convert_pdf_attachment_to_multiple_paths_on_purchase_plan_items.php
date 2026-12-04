<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('purchase_plan_items', function (Blueprint $table): void {
            $table->json('pdf_attachments')->nullable()->after('pdf_attachment');
        });

        DB::table('purchase_plan_items')
            ->whereNotNull('pdf_attachment')
            ->orderBy('id')
            ->get(['id', 'pdf_attachment'])
            ->each(function (object $item): void {
                $paths = json_decode($item->pdf_attachment, true);
                $paths = is_array($paths) ? $paths : [$item->pdf_attachment];
                $paths = array_values(array_filter($paths, static fn (mixed $path): bool => is_string($path) && filled($path)));

                DB::table('purchase_plan_items')
                    ->where('id', $item->id)
                    ->update(['pdf_attachments' => json_encode($paths, JSON_THROW_ON_ERROR)]);
            });

        Schema::table('purchase_plan_items', function (Blueprint $table): void {
            $table->dropColumn('pdf_attachment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $items = DB::table('purchase_plan_items')
            ->whereNotNull('pdf_attachments')
            ->orderBy('id')
            ->get(['id', 'pdf_attachments']);

        $singleAttachments = [];

        foreach ($items as $item) {
            $paths = json_decode($item->pdf_attachments, true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($paths) || count($paths) > 1) {
                throw new RuntimeException('Cannot roll back multiple PDF attachments without losing files.');
            }

            $singleAttachments[$item->id] = $paths[0] ?? null;
        }

        Schema::table('purchase_plan_items', function (Blueprint $table): void {
            $table->string('pdf_attachment')->nullable()->after('attachment');
        });

        foreach ($singleAttachments as $id => $path) {
            DB::table('purchase_plan_items')
                ->where('id', $id)
                ->update(['pdf_attachment' => $path]);
        }

        Schema::table('purchase_plan_items', function (Blueprint $table): void {
            $table->dropColumn('pdf_attachments');
        });
    }
};
