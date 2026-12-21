<?php

namespace App\Models;

use Database\Factories\OfficeSupplyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'opening_stock', 'purchased_quantity', 'unit', 'storage_location', 'notes'])]
class OfficeSupply extends Model
{
    /** @use HasFactory<OfficeSupplyFactory> */
    use HasFactory;

    /**
     * @return HasMany<OfficeSupplyIssue, $this>
     */
    public function issues(): HasMany
    {
        return $this->hasMany(OfficeSupplyIssue::class);
    }

    /**
     * @return HasMany<OfficeSupplyRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(OfficeSupplyRequest::class);
    }

    public function availableQuantity(): int
    {
        $totalStock = (int) $this->opening_stock + (int) $this->purchased_quantity;
        $usedStock = (int) $this->issues()->sum('quantity');

        return $totalStock - $usedStock;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_stock' => 'integer',
            'purchased_quantity' => 'integer',
        ];
    }
}
