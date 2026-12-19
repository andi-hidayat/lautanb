<?php

namespace App\Models;

use Database\Factories\SalarySlipFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Fillable(['user_id', 'pay_period', 'file_path', 'uploaded_by'])]
class SalarySlip extends Model
{
    /** @use HasFactory<SalarySlipFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function downloadFor(User $viewer): StreamedResponse
    {
        $salarySlip = static::query()->findOrFail($this->getKey());

        Gate::forUser($viewer)->authorize('view', $salarySlip);

        if (! str_starts_with($salarySlip->file_path, 'salary-slips/')) {
            throw new AuthorizationException('This file is not a salary slip.');
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($salarySlip->file_path)) {
            throw new RuntimeException('The salary slip file could not be found.');
        }

        return $disk->download(
            $salarySlip->file_path,
            "salary-slip-{$salarySlip->pay_period}.pdf",
        );
    }
}
