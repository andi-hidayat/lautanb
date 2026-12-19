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

    public function availableQuantityInHundredths(): int
    {
        $totalStock = (int) round(((float) $this->opening_stock + (float) $this->purchased_quantity) * 100);
        $usedStock = (int) round((float) $this->issues()->sum('quantity') * 100);

        return $totalStock - $usedStock;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_stock' => 'decimal:2',
            'purchased_quantity' => 'decimal:2',
        ];
    }
}
