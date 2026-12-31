@php
    $request = $purchaseRequest ?? $record;
    $companySuffix = strtoupper((string) $request->company) === 'LBA' ? 'AMANAH' : 'INTERNASIONAL';

    if (! isset($signatures)) {
        $signatures = [];
        $approvalPositions = array_values(array_filter(
            $request->signingPositions(),
            fn (\App\Enums\SignaturePosition $position): bool => $position !== \App\Enums\SignaturePosition::User,
        ));
        $approvedHistory = $request->approvalHistories
            ->where('round', $request->approval_round)
            ->where('action', 'approved')
            ->where('stage', '!=', \App\Enums\SignaturePosition::User->value)
            ->values();

        foreach ($request->signingPositions() as $position) {
            $signature = $request->getAttribute($position->signatureField());
            $legacyStage = $request->approvalStep($position)['legacy_stage'] ?? null;

            if (blank($signature) && is_string($legacyStage)) {
                $signature = $request->getAttribute($legacyStage.'_signature');
            }

            if (blank($signature) && $position === \App\Enums\SignaturePosition::PresidentDirectorLbi) {
                $signature = $request->getAttribute('bod_director_lbi_signature');
            }

            $signatureUri = null;

            if (is_string($signature) && preg_match('/^data:image\/(png|jpeg);base64,([A-Za-z0-9+\/=]+)$/', $signature, $matches) === 1) {
                $signatureUri = $signature;
            } elseif (is_string($signature) && ! str_starts_with($signature, '/') && ! str_contains($signature, '..') && ! str_contains($signature, '\\')) {
                foreach (['public', 'local'] as $disk) {
                    $storage = \Illuminate\Support\Facades\Storage::disk($disk);

                    if (! $storage->exists($signature)) {
                        continue;
                    }

                    $contents = $storage->get($signature);
                    $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);

                    if (in_array($mimeType, ['image/png', 'image/jpeg'], true)) {
                        $signatureUri = 'data:'.$mimeType.';base64,'.base64_encode($contents);
                    }

                    break;
                }
            }

            $latestApproval = null;

            if ($position !== \App\Enums\SignaturePosition::User) {
                $latestApproval = $approvedHistory
                    ->filter(fn ($approval): bool => in_array(
                        $approval->stage,
                        [$position->value, $request->approvalStep($position)['legacy_stage'] ?? null],
                        true,
                    ))
                    ->last();
                $approvalIndex = array_search($position, $approvalPositions, true);
                $latestApproval ??= $approvalIndex === false ? null : $approvedHistory->get($approvalIndex);
            }

            $signatures[] = [
                'position' => $position->value,
                'name' => $position === \App\Enums\SignaturePosition::User
                    ? ($request->requestedBy?->employee?->name ?? $request->requestedBy?->name ?? $position->getLabel())
                    : ($latestApproval?->actor?->name ?? $request->signerNameFor($position) ?? $position->getLabel()),
                'data_uri' => $signatureUri,
                'signed_at' => blank($signature)
                    ? null
                    : ($position === \App\Enums\SignaturePosition::User ? $request->created_at : $latestApproval?->acted_at),
            ];
        }
    }

    $creatorSignatures = array_values(array_filter(
        $signatures,
        fn (array $signature): bool => $signature['position'] === \App\Enums\SignaturePosition::User->value,
    ));
    $approvalSignatures = array_values(array_filter(
        $signatures,
        fn (array $signature): bool => $signature['position'] !== \App\Enums\SignaturePosition::User->value,
    ));
    if (count($approvalSignatures) > 1) {
        $finalApprovalSignature = [array_pop($approvalSignatures)];
    } else {
        $finalApprovalSignature = $approvalSignatures;
        $approvalSignatures = [];
    }
    $signatureGroups = array_values(array_filter([
        ['label' => 'Dibuat oleh', 'signatures' => $creatorSignatures],
        ['label' => 'Diperiksa oleh', 'signatures' => $approvalSignatures],
        ['label' => 'Disetujui oleh', 'signatures' => $finalApprovalSignature],
    ], fn (array $group): bool => $group['signatures'] !== []));
    $items = $request->items;
    $subtotal = (float) $items->sum(
        fn (\App\Models\PurchaseRequestItem $item): float => (float) $item->unit_price * (float) $item->quantity,
    );
    $shippingTotal = (float) $items->sum('shipping_cost');
    $ppnTotal = (float) $items->sum('tax_amount');
    $pphTotal = (float) $items->sum('pph_amount');
    $ppnLabel = $subtotal > 0 && abs($ppnTotal - round($subtotal * 0.11)) < 1
        ? 'PPN 11% (IDR)'
        : 'PPN (IDR)';
@endphp

@if ($renderForPdf ?? false)
<style>
    .purchase-request-form-sheet-viewport {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow: visible;
        border: 1.5px solid #475569;
        background: #fff;
    }

    .purchase-request-form-sheet {
        width: 90%;
        margin: 0 auto;
        border: 0;
        background: #fff;
        color: #1e293b;
        font-family: Arial, sans-serif;
        font-size: 10px;
        line-height: 1.35;
    }

    .purchase-request-form-sheet table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .purchase-request-form-sheet th,
    .purchase-request-form-sheet td {
        border: 1.5px solid #475569;
        padding: 4px;
        vertical-align: middle;
        overflow-wrap: anywhere;
    }

    .purchase-request-form-sheet .form-header > tbody > tr > td {
        height: 88px;
    }

    .purchase-request-form-sheet .company-cell,
    .purchase-request-form-sheet .document-meta {
        width: 33.333%;
    }

    .purchase-request-form-sheet .form-header .company-cell {
        padding: 8px;
    }

    .purchase-request-form-sheet .company-brand {
        display: block;
        text-align: center;
    }

    .purchase-request-form-sheet .company-brand img {
        display: block;
        width: 40px;
        height: 40px;
        margin: 0 auto 4px;
        object-fit: contain;
    }

    .purchase-request-form-sheet .company-name {
        display: inline-block;
        color: #334155;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.25;
        text-transform: uppercase;
    }

    .purchase-request-form-sheet .form-title {
        width: 33.333%;
        text-align: center;
        font-size: 20px;
        font-weight: 800;
        text-transform: uppercase;
    }

    .purchase-request-form-sheet .document-meta {
        font-size: 10px;
    }

    .purchase-request-form-sheet .document-meta th {
        width: 48%;
        text-align: left;
        font-weight: 600;
    }

    .purchase-request-form-sheet .document-meta td {
        width: 52%;
    }

    .purchase-request-form-sheet .document-meta th,
    .purchase-request-form-sheet .document-meta td {
        height: auto;
        padding: 2px 4px;
        line-height: 1.1;
    }

    .purchase-request-form-sheet .request-meta {
        background: #f8fafc;
    }

    .purchase-request-form-sheet .request-meta td {
        font-size: 10px;
        font-weight: 600;
        padding: 5px 8px;
    }

    .purchase-request-form-sheet .request-date-cell {
        width: 60%;
    }

    .purchase-request-form-sheet .request-number-cell {
        width: 40%;
        text-align: center;
    }

    .purchase-request-form-sheet .items-table thead th {
        background: #f1f5f9;
    }

    .purchase-request-form-sheet .items-table .number,
    .purchase-request-form-sheet .items-table .account {
        text-align: center;
    }

    .purchase-request-form-sheet .items-table .reference,
    .purchase-request-form-sheet .items-table .item,
    .purchase-request-form-sheet .items-table .notes {
        text-align: left;
    }

    .purchase-request-form-sheet .items-table .number {
        width: 4%;
    }

    .purchase-request-form-sheet .items-table .reference {
        width: 16%;
    }

    .purchase-request-form-sheet .items-table .item {
        width: 37%;
    }

    .purchase-request-form-sheet .items-table .amount {
        width: 14%;
        text-align: right;
        white-space: nowrap;
    }

    .purchase-request-form-sheet .items-table .account {
        width: 16%;
    }

    .purchase-request-form-sheet .items-table .notes {
        width: 13%;
    }

    .purchase-request-form-sheet .items-table tbody tr:nth-child(even) {
        background: #f8fafc;
    }

    .purchase-request-form-sheet .items-table .description {
        white-space: pre-line;
    }

    .purchase-request-form-sheet .totals-table {
        width: 40%;
        margin: 8px 0 8px auto;
    }

    .purchase-request-form-sheet .totals-table th {
        width: 54%;
        text-align: left;
        font-weight: 500;
    }

    .purchase-request-form-sheet .totals-table .currency {
        width: 10%;
        text-align: center;
        white-space: nowrap;
    }

    .purchase-request-form-sheet .totals-table .amount {
        text-align: right;
        white-space: nowrap;
    }

    .purchase-request-form-sheet .totals-table .grand-total th,
    .purchase-request-form-sheet .totals-table .grand-total td {
        background: #f8fafc;
        font-weight: 700;
    }

    .purchase-request-form-sheet .comments-label {
        width: 12%;
        font-weight: 700;
        white-space: nowrap;
    }

    .purchase-request-form-sheet .signature-groups th {
        text-align: center;
        font-weight: 600;
    }

    .purchase-request-form-sheet .signature-grid {
        page-break-inside: avoid;
    }

    .purchase-request-form-sheet .signature-grid .signature-image-cell {
        height: 80px;
        padding: 12px 8px;
        text-align: center;
        vertical-align: middle;
    }

    .purchase-request-form-sheet .signature-grid .signature-name-cell {
        height: 36px;
        padding: 8px;
        text-align: center;
        font-size: 11px;
    }

    .purchase-request-form-sheet .signature-grid .signature-timestamp-cell {
        height: 24px;
        padding: 4px;
        text-align: center;
        font-size: 10px;
    }

    .purchase-request-form-sheet .signature-image {
        display: block;
        width: 100%;
        height: 56px;
        margin: 0 auto;
        object-fit: contain;
    }

    .purchase-request-form-sheet .signature-empty {
        height: 56px;
    }

    @media print {
        .purchase-request-form-sheet-viewport {
            overflow: visible;
        }
    }
</style>
@endif

<div
    class="purchase-request-form-sheet-viewport w-full min-w-0 overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm ring-1 ring-black/5 dark:border-slate-700 dark:bg-slate-900 dark:ring-white/5 print:overflow-visible print:rounded-none print:border-0 print:bg-white print:shadow-none print:ring-0"
    role="region"
    aria-label="Form permintaan dana, geser ke samping untuk melihat seluruh kolom"
    tabindex="0"
>
<div class="purchase-request-form-sheet min-w-[850px] overflow-hidden bg-white font-sans text-xs leading-5 text-slate-800 dark:bg-slate-900 dark:text-slate-100 print:w-full print:min-w-0 print:overflow-visible print:bg-white print:text-slate-900">
    <table class="form-header w-full table-fixed border-collapse border-b border-slate-200 dark:border-slate-700">
        <tbody>
            <tr>
                <td class="company-cell border border-slate-300 p-3 dark:border-slate-600">
                    <div class="company-brand flex flex-col items-center gap-1 text-center">
                        <img class="h-10 w-10 shrink-0 object-contain" src="{{ $logoDataUri ?? asset('images/lbilogo_rendered.png') }}" alt="Logo PT Lautan Berkah">
                        <span class="company-name text-[11px] font-bold uppercase leading-tight text-slate-700 dark:text-slate-200">PT Lautan Berkah<br>{{ $companySuffix }}</span>
                    </div>
                </td>
                <td class="form-title border border-slate-300 px-3 text-center text-xl font-extrabold uppercase tracking-tight text-slate-900 dark:border-slate-600 dark:text-white md:text-2xl">Form Permintaan Dana</td>
                <td class="document-meta border border-slate-300 text-[10px] dark:border-slate-600">
                    <table class="w-full border-collapse">
                        <tbody>
                            <tr><th class="w-1/2 border border-slate-200 px-2 py-0.5 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">No. Dok</th><td class="border border-slate-200 px-2 py-0.5 text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $request->document_number ?: '-' }}</td></tr>
                            <tr><th class="border border-slate-200 px-2 py-0.5 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">No. Rev</th><td class="border border-slate-200 px-2 py-0.5 text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $request->revision_number ?: '-' }}</td></tr>
                            <tr><th class="border border-slate-200 px-2 py-0.5 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">Tgl. Terbit</th><td class="border border-slate-200 px-2 py-0.5 text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $request->issue_date?->format('d-m-Y') ?: '-' }}</td></tr>
                            <tr><th class="border border-slate-200 px-2 py-0.5 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">Tgl. Berlaku</th><td class="border border-slate-200 px-2 py-0.5 text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $request->effective_date?->format('d-m-Y') ?: '-' }}</td></tr>
                            <tr><th class="border border-slate-200 px-2 py-0.5 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">Halaman</th><td class="border border-slate-200 px-2 py-0.5 text-slate-800 dark:border-slate-700 dark:text-slate-200">01 dari 01</td></tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <table class="request-meta w-full border-collapse bg-slate-50 dark:bg-slate-800/70">
        <tbody>
            <tr>
                <td class="request-date-cell border border-slate-300 px-3 py-2 font-semibold text-slate-700 dark:border-slate-600 dark:text-slate-200">Tanggal&nbsp;&nbsp;: {{ $request->needed_at?->format('d-M-y') ?: '-' }}</td>
                <td class="request-number-cell border border-slate-300 px-3 py-2 text-center font-bold text-slate-900 dark:border-slate-600 dark:text-white">No. PERDA&nbsp;&nbsp;: {{ $request->purchase_request_number ?: 'PR-'.$request->getKey() }}</td>
            </tr>
        </tbody>
    </table>

    <table class="w-full table-fixed border-collapse">
        <tbody>
            <tr>
                <th class="w-36 border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Judul</th>
                <td class="border border-slate-300 px-3 py-2 font-semibold text-slate-900 dark:border-slate-600 dark:text-white">{{ $request->title ?: '-' }}</td>
            </tr>
            <tr>
                <th class="w-36 border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Deskripsi Singkat</th>
                <td class="border border-slate-300 px-3 py-2 whitespace-pre-line text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ $request->description ?: '-' }}</td>
            </tr>
            <tr>
                <th class="w-36 border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Tanggal Terbit</th>
                <td class="border border-slate-300 px-3 py-2 text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ $request->issue_date?->format('d-m-Y') ?: '-' }}</td>
            </tr>
        </tbody>
    </table>

    <table class="items-table w-full table-fixed border-collapse">
        <thead>
            <tr>
                <th class="number w-[4%] border border-slate-300 bg-slate-100 px-2 py-2 text-center font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">No</th>
                <th class="reference w-[16%] border border-slate-300 bg-slate-100 px-2 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Referensi</th>
                <th class="item w-[37%] border border-slate-300 bg-slate-100 px-2 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Nama Barang</th>
                <th class="amount w-[14%] border border-slate-300 bg-slate-100 px-2 py-2 text-right font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Total</th>
                <th class="account w-[16%] border border-slate-300 bg-slate-100 px-2 py-2 text-center font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">No. Rekening</th>
                <th class="notes w-[13%] border border-slate-300 bg-slate-100 px-2 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $index => $item)
                <tr class="odd:bg-white even:bg-slate-50/70 dark:odd:bg-slate-900 dark:even:bg-slate-800/40">
                    <td class="number border border-slate-300 px-2 py-2 text-center text-slate-500 dark:border-slate-600 dark:text-slate-400">{{ $index + 1 }}</td>
                    <td class="border border-slate-300 px-2 py-2 text-slate-600 dark:border-slate-600 dark:text-slate-300">{{ $item->reference ?: '-' }}</td>
                    <td class="description border border-slate-300 px-2 py-2 font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">
                        {{ $item->item_required_name }}
                        @if ($item->quantity || $item->unit)
                            ({{ $item->quantity }} {{ $item->unit }})
                        @endif
                    </td>
                    <td class="amount border border-slate-300 px-2 py-2 text-right font-semibold tabular-nums text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ \App\Models\PurchaseRequest::formatRupiah((float) $item->unit_price * (float) $item->quantity) }}</td>
                    @if (($request->account_payment_mode ?? 'single') === 'per_item')
                        <td class="account border border-slate-300 px-2 py-2 text-center leading-5 text-slate-600 dark:border-slate-600 dark:text-slate-300">
                            Pay To: {{ $item->pay_to ?: '-' }}<br>
                            Bank/Merchant: {{ $item->bank_merchant_name ?: '-' }}<br>
                            Rekening: {{ $item->account_number ?: '-' }}
                        </td>
                    @elseif ($index === 0)
                        <td class="account border border-slate-300 px-2 py-2 text-center leading-5 text-slate-600 dark:border-slate-600 dark:text-slate-300" rowspan="{{ max(1, $items->count()) }}">
                            Pay To: {{ $request->pay_to ?: '-' }}<br>
                            Bank/Merchant: {{ $request->bank_merchant_name ?: '-' }}<br>
                            Rekening: {{ $request->account_number ?: '-' }}
                        </td>
                    @endif
                    <td class="notes border border-slate-300 px-2 py-2 text-slate-600 dark:border-slate-600 dark:text-slate-300">
                        @if (filled($item->description))
                            <span class="description block whitespace-pre-line">{{ $item->description }}</span>
                        @endif
                        @if (blank($item->description))
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="number border border-slate-300 px-2 py-2 text-center text-slate-500 dark:border-slate-600 dark:text-slate-400">-</td>
                    <td class="border border-slate-300 px-2 py-2 text-slate-600 dark:border-slate-600 dark:text-slate-300">-</td>
                    <td class="border border-slate-300 px-2 py-2 text-slate-600 dark:border-slate-600 dark:text-slate-300">-</td>
                    <td class="amount border border-slate-300 px-2 py-2 text-right font-semibold text-slate-800 dark:border-slate-600 dark:text-slate-100">Rp 0</td>
                    <td class="account border border-slate-300 px-2 py-2 text-center text-slate-600 dark:border-slate-600 dark:text-slate-300">
                        Pay To: {{ $request->pay_to ?: '-' }}<br>
                        Bank/Merchant: {{ $request->bank_merchant_name ?: '-' }}<br>
                        Rekening: {{ $request->account_number ?: '-' }}
                    </td>
                    <td class="border border-slate-300 px-2 py-2 text-slate-600 dark:border-slate-600 dark:text-slate-300">-</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="flex justify-end">
        <table class="totals-table w-[40%] min-w-80 border-collapse text-xs">
            <tbody>
                <tr>
                    <th class="border border-slate-300 py-1.5 pr-3 text-left font-medium text-slate-500 dark:border-slate-600 dark:text-slate-400">Sub Total (IDR)</th>
                    <td class="currency border border-slate-300 px-2 py-1.5 text-center text-slate-500 dark:border-slate-600 dark:text-slate-400">Rp</td>
                    <td class="amount border border-slate-300 py-1.5 text-right tabular-nums text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ number_format($subtotal, 0, ',', '.') }}</td>
                </tr>
                @if ($shippingTotal > 0)
                    <tr>
                        <th class="border border-slate-300 py-1.5 pr-3 text-left font-medium text-slate-500 dark:border-slate-600 dark:text-slate-400">Biaya Pengiriman (IDR)</th>
                        <td class="currency border border-slate-300 px-2 py-1.5 text-center text-slate-500 dark:border-slate-600 dark:text-slate-400">Rp</td>
                        <td class="amount border border-slate-300 py-1.5 text-right tabular-nums text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ number_format($shippingTotal, 0, ',', '.') }}</td>
                    </tr>
                @endif
                <tr>
                    <th class="border border-slate-300 py-1.5 pr-3 text-left font-medium text-slate-500 dark:border-slate-600 dark:text-slate-400">{{ $ppnLabel }}</th>
                    <td class="currency border border-slate-300 px-2 py-1.5 text-center text-slate-500 dark:border-slate-600 dark:text-slate-400">Rp</td>
                    <td class="amount border border-slate-300 py-1.5 text-right tabular-nums text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ number_format($ppnTotal, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <th class="border border-slate-300 py-1.5 pr-3 text-left font-medium text-slate-500 dark:border-slate-600 dark:text-slate-400">PPh (IDR)</th>
                    <td class="currency border border-slate-300 px-2 py-1.5 text-center text-slate-500 dark:border-slate-600 dark:text-slate-400">Rp</td>
                    <td class="amount border border-slate-300 py-1.5 text-right tabular-nums text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ number_format($pphTotal, 0, ',', '.') }}</td>
                </tr>
                <tr class="grand-total">
                    <th class="border border-slate-300 bg-slate-50 py-2 pr-3 text-left font-bold text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-white">Grand Total (IDR)</th>
                    <td class="currency border border-slate-300 bg-slate-50 px-2 py-2 text-center font-bold text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-white">Rp</td>
                    <td class="amount border border-slate-300 bg-slate-50 py-2 text-right font-bold tabular-nums text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-white">{{ number_format((float) $request->total_cost, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <table class="comments-table w-full border-collapse border-t border-slate-200 dark:border-slate-700">
        <tbody>
            @if (filled($request->purchase_tipe))
                <tr>
                    <td class="comments-label w-28 border border-slate-300 py-2 pr-3 align-top font-semibold text-slate-500 dark:border-slate-600 dark:text-slate-400">Jenis:</td>
                    <td class="border border-slate-300 py-2 text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ $request->purchase_tipe }}</td>
                </tr>
            @endif
            <tr>
                <td class="comments-label w-28 border border-slate-300 py-2 pr-3 align-top font-semibold text-slate-500 dark:border-slate-600 dark:text-slate-400">Comment:</td>
                <td class="border border-slate-300 py-2 text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ $request->comment ?: '-' }}</td>
            </tr>
        </tbody>
    </table>

    <table class="signature-groups w-full border-collapse">
        <tbody>
            <tr>
                @foreach ($signatureGroups as $group)
                    <th class="border border-slate-300 px-2 py-2 text-center text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:text-slate-400" colspan="{{ count($group['signatures']) }}">{{ $group['label'] }}</th>
                @endforeach
            </tr>
        </tbody>
    </table>
    <table class="signature-grid w-full border-collapse">
        <tbody>
            <tr>
                @foreach ($signatures as $signature)
                    <td class="signature-image-cell border border-slate-300 px-2 py-3 text-center align-middle dark:border-slate-600">
                        @if (filled($signature['data_uri'] ?? null))
                            <img class="signature-image block h-14 w-full object-contain mix-blend-multiply dark:mix-blend-screen dark:invert" src="{{ $signature['data_uri'] }}" alt="Tanda tangan {{ $signature['name'] }}">
                        @else
                            <div class="signature-empty h-14"></div>
                        @endif
                    </td>
                @endforeach
            </tr>
            <tr>
                @foreach ($signatures as $signature)
                    <td class="signature-name-cell border border-slate-300 px-2 py-2 text-center text-[11px] font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ $signature['name'] }}</td>
                @endforeach
            </tr>
            <tr>
                @foreach ($signatures as $signature)
                    <td class="signature-timestamp-cell border border-slate-300 px-2 py-1 text-center text-[10px] tabular-nums text-slate-500 dark:border-slate-600 dark:text-slate-400">
                        {{ ($signature['signed_at'] ?? null)?->format('d-m-Y H:i:s') ?: '-' }}
                    </td>
                @endforeach
            </tr>
        </tbody>
    </table>
</div>
</div>
