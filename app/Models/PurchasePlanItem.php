<?php

namespace App\Models;

use Database\Factories\PurchasePlanItemFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'purchase_plan_id',
    'item_name',
    'unit',
    'supplier_name',
    'unit_price',
    'quantity',
    'total_cost',
    'spesification',
    'attachment',
    'image_attachments',
    'pdf_attachments',
])]
class PurchasePlanItem extends Model
{
    /** @use HasFactory<PurchasePlanItemFactory> */
    use HasFactory;

    /**
     * Get the purchase plan that owns the item.
     *
     * @return BelongsTo<PurchasePlan, $this>
     */
    public function purchasePlan(): BelongsTo
    {
        return $this->belongsTo(PurchasePlan::class);
    }

    /**
     * Get the commercial bid tabulations for this planned item.
     *
     * @return HasMany<CommercialBidTabulation, $this>
     */
    public function commercialBidTabulations(): HasMany
    {
        return $this->hasMany(CommercialBidTabulation::class, 'purchase_plan_item_id');
    }

    /**
     * Get all image paths, including attachments saved before multi-image uploads were added.
     *
     * @return array<int, string>
     */
    public function imageAttachmentPaths(): array
    {
        $imageAttachments = is_array($this->image_attachments) ? $this->image_attachments : [];
        $legacyAttachment = is_string($this->attachment) ? [$this->attachment] : [];

        return array_values(array_unique([
            ...$legacyAttachment,
            ...array_filter($imageAttachments, static fn (mixed $path): bool => is_string($path) && filled($path)),
        ]));
    }

    /**
     * Build a short-lived URL for an attachment belonging to this item.
     */
    public function attachmentUrl(string $path): ?string
    {
        $pdfPaths = is_array($this->pdf_attachments) ? $this->pdf_attachments : [];
        $attachmentPaths = array_filter(
            [...$this->imageAttachmentPaths(), ...$pdfPaths],
            static fn (mixed $attachmentPath): bool => is_string($attachmentPath),
        );

        if (
            ! in_array($path, $attachmentPaths, true)
            || ! str_starts_with($path, 'purchase-plan-item-attachments/')
            || str_starts_with($path, '/')
            || str_contains($path, '..')
            || str_contains($path, '\\')
        ) {
            throw new AuthorizationException('Lampiran tidak termasuk dalam item Order Plan ini.');
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            return null;
        }

        return $disk->temporaryUrl($path, now()->addMinutes(30));
    }

    protected function casts(): array
    {
        return [
            'image_attachments' => 'array',
            'pdf_attachments' => 'array',
        ];
    }

    /**
     * Calculate the total cost of a single raw item state.
     *
     * @param  array<string, mixed>  $item
     */
    public static function calculateTotalCost(array $item): float
    {
        return (float) ($item['unit_price'] ?? 0) * (float) ($item['quantity'] ?? 0);
    }
}
