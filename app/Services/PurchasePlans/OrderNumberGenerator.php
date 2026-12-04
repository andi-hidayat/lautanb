<?php

namespace App\Services\PurchasePlans;

use App\Models\PurchasePlan;
use App\Models\PurchaseRequestDocumentSetting;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class OrderNumberGenerator
{
    private const array ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    /**
     * Show the next available number without reserving it.
     */
    public function preview(
        string $documentType,
        string $company,
        CarbonInterface $orderDate,
        ?string $division = null,
    ): string {
        [$documentCode, $companyCode, $company] = $this->codes($documentType, $company);

        if ($documentType === 'service_order') {
            if (blank($division)) {
                throw new InvalidArgumentException('The Service Order division is required.');
            }

            $setting = $this->serviceOrderSetting($company, $division);
            $nextNumber = $this->nextAvailableServiceOrderNumber(
                $setting,
                $company,
                $companyCode,
                $division,
                $orderDate,
            );

            return $this->format($nextNumber, $documentCode, $companyCode, $orderDate, $division);
        }

        $sequence = $this->lastIssuedNumber($documentType, $company, $documentCode, $companyCode, $orderDate);

        return $this->format($sequence + 1, $documentCode, $companyCode, $orderDate, $division);
    }

    /**
     * Atomically reserve the next number for the order series and calendar year.
     */
    public function reserve(
        string $documentType,
        string $company,
        CarbonInterface $orderDate,
        ?string $division = null,
    ): string {
        [$documentCode, $companyCode, $company] = $this->codes($documentType, $company);

        if ($documentType === 'service_order') {
            if (blank($division)) {
                throw new InvalidArgumentException('The Service Order division is required.');
            }

            return $this->reserveServiceOrder($company, $documentCode, $companyCode, $division, $orderDate);
        }

        $year = $orderDate->year;

        return DB::transaction(function () use ($documentType, $company, $documentCode, $companyCode, $orderDate, $year, $division): string {
            DB::table('purchase_plan_order_sequences')->insertOrIgnore([
                'company' => $company,
                'document_type' => $documentType,
                'sequence_year' => $year,
                'last_number' => 0,
            ]);

            $sequence = DB::table('purchase_plan_order_sequences')
                ->where('company', $company)
                ->where('document_type', $documentType)
                ->where('sequence_year', $year)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                throw new RuntimeException('Unable to reserve the order number sequence.');
            }

            $nextNumber = max(
                (int) $sequence->last_number,
                $this->lastIssuedNumber($documentType, $company, $documentCode, $companyCode, $orderDate),
            ) + 1;

            DB::table('purchase_plan_order_sequences')
                ->where('id', $sequence->id)
                ->update(['last_number' => $nextNumber]);

            return $this->format($nextNumber, $documentCode, $companyCode, $orderDate, $division);
        });
    }

    private function reserveServiceOrder(
        string $company,
        string $documentCode,
        string $companyCode,
        string $division,
        CarbonInterface $orderDate,
    ): string {
        return DB::transaction(function () use ($company, $documentCode, $companyCode, $division, $orderDate): string {
            $setting = $this->serviceOrderSetting($company, $division, lockForUpdate: true);
            $nextNumber = $this->nextAvailableServiceOrderNumber(
                $setting,
                $company,
                $companyCode,
                $division,
                $orderDate,
            );

            $setting->update([
                'service_order_sequence_year' => $orderDate->year,
                'service_order_next_number' => $nextNumber + 1,
            ]);

            return $this->format($nextNumber, $documentCode, $companyCode, $orderDate, $division);
        });
    }

    private function serviceOrderSetting(
        string $company,
        string $division,
        bool $lockForUpdate = false,
    ): PurchaseRequestDocumentSetting {
        $query = PurchaseRequestDocumentSetting::query()
            ->where('company', $company)
            ->where('division', $division);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first()
            ?? throw new RuntimeException('Service Order document setting is missing for the selected company and division.');
    }

    private function nextAvailableServiceOrderNumber(
        PurchaseRequestDocumentSetting $setting,
        string $company,
        string $companyCode,
        string $division,
        CarbonInterface $orderDate,
    ): int {
        $nextNumber = $setting->service_order_sequence_year === null
            || $setting->service_order_sequence_year === $orderDate->year
            ? $setting->service_order_next_number
            : 1;
        $divisionCode = PurchaseRequestDocumentSetting::divisionCodeFor($division);
        $yearSuffix = $orderDate->format('y');
        $existingNumbers = PurchasePlan::query()
            ->where('company', $company)
            ->where('document_type', 'service_order')
            ->where('order_number', 'like', '%/SO-'.$companyCode.'/'.$divisionCode.'/%/'.$yearSuffix)
            ->pluck('order_number');
        $monthPattern = implode('|', self::ROMAN_MONTHS);
        $pattern = '/^(\d+)\/SO-'.preg_quote($companyCode, '/').'\/'
            .preg_quote($divisionCode, '/').'\/(?:'.$monthPattern.')\/'.preg_quote($yearSuffix, '/').'$/';
        $lastIssuedNumber = 0;

        foreach ($existingNumbers as $existingNumber) {
            if (is_string($existingNumber) && preg_match($pattern, $existingNumber, $matches) === 1) {
                $lastIssuedNumber = max($lastIssuedNumber, (int) $matches[1]);
            }
        }

        return max($nextNumber, $lastIssuedNumber + 1);
    }

    /**
     * @return array{string, string, string}
     */
    private function codes(string $documentType, string $company): array
    {
        $documentCode = match ($documentType) {
            'purchase_order' => 'PO',
            'service_order' => 'SO',
            default => throw new InvalidArgumentException('The order type is invalid.'),
        };

        $company = strtolower($company);
        $companyCode = match ($company) {
            'lbi' => 'LBI',
            'lba' => 'LBA',
            default => throw new InvalidArgumentException('The order company is invalid.'),
        };

        return [$documentCode, $companyCode, $company];
    }

    private function lastIssuedNumber(
        string $documentType,
        string $company,
        string $documentCode,
        string $companyCode,
        CarbonInterface $orderDate,
    ): int {
        $lastNumber = (int) DB::table('purchase_plan_order_sequences')
            ->where('company', $company)
            ->where('document_type', $documentType)
            ->where('sequence_year', $orderDate->year)
            ->value('last_number');

        $yearSuffix = $orderDate->format('y');
        $prefix = $documentCode.'-'.$companyCode;
        $existingNumbers = PurchasePlan::query()
            ->where('company', $company)
            ->where('document_type', $documentType)
            ->where('order_number', 'like', '%/'.$prefix.'/%/'.$yearSuffix)
            ->pluck('order_number');
        $monthPattern = implode('|', self::ROMAN_MONTHS);
        $divisionPattern = $documentType === 'purchase_order' ? '(?:[A-Z]+\/)?' : '';
        $pattern = '/^(\d+)\/'.preg_quote($prefix, '/').'\/'.$divisionPattern
            .'(?:'.$monthPattern.')\/'.preg_quote($yearSuffix, '/').'$/';

        foreach ($existingNumbers as $existingNumber) {
            if (is_string($existingNumber) && preg_match($pattern, $existingNumber, $matches) === 1) {
                $lastNumber = max($lastNumber, (int) $matches[1]);
            }
        }

        return $lastNumber;
    }

    private function format(
        int $number,
        string $documentCode,
        string $companyCode,
        CarbonInterface $orderDate,
        ?string $division = null,
    ): string {
        $segments = [
            sprintf('%03d', $number),
            $documentCode.'-'.$companyCode,
        ];

        if ($division !== null) {
            $segments[] = PurchaseRequestDocumentSetting::divisionCodeFor($division);
        }

        $segments[] = self::ROMAN_MONTHS[$orderDate->month];
        $segments[] = $orderDate->format('y');

        return implode('/', $segments);
    }
}
