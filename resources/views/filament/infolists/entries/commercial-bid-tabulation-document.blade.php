@php
    $company = strtoupper((string) ($record->company ?? 'lbi'));
    $companySuffix = $company === 'LBA' ? 'AMANAH' : 'INTERNASIONAL';
    $purchasePlan = $record->purchasePlanItem?->purchasePlan;
    $products = array_slice(array_values($record->products ?? []), 0, 4);
    $supplierCount = count($products);
    $firstProduct = $products[0] ?? [];
    $tabulationItems = array_values(array_filter(
        $firstProduct['specifications'] ?? [],
        fn (mixed $item): bool => is_array($item),
    ));

    if ($tabulationItems === []) {
        $tabulationItems = [['name' => '', 'value' => '', 'qty' => 1, 'unit' => 'Pcs']];
    }

    $formatRupiah = fn (mixed $value): string => 'Rp '.number_format((float) $value, 0, ',', '.');
@endphp

<style>
    .cbt-view-table-scroll {
        width: 100%;
        overflow: visible;
        border: 1.5px solid #475569;
        border-radius: 0.5rem;
        background: #ffffff;
    }

    .dark .cbt-view-table-scroll {
        border-color: #475569;
        background: #0f172a;
    }

    .cbt-view-table {
        width: 100%;
        min-width: 0;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 0.68rem;
        color: #0f172a;
    }

    .dark .cbt-view-table {
        color: #f1f5f9;
    }

    .cbt-view-table th,
    .cbt-view-table td {
        border: 1px solid #94a3b8;
        padding: 0.22rem 0.25rem;
        vertical-align: top;
    }

    .dark .cbt-view-table th,
    .dark .cbt-view-table td {
        border-color: #334155;
    }

    .cbt-view-table thead th {
        background: #e2e8f0;
        color: #0f172a;
        font-weight: 700;
        text-align: center;
        vertical-align: middle;
    }

    .dark .cbt-view-table thead th {
        background: #1e293b;
        color: #f8fafc;
    }

    .cbt-view-table thead th.cbt-view-selected,
    .cbt-view-table td.cbt-view-selected,
    .cbt-view-table tfoot td.cbt-view-selected {
        background: #ecfdf5;
    }

    .dark .cbt-view-table thead th.cbt-view-selected,
    .dark .cbt-view-table td.cbt-view-selected,
    .dark .cbt-view-table tfoot td.cbt-view-selected {
        background: rgba(16, 185, 129, 0.14);
    }

    .cbt-view-supplier {
        min-width: 0;
        text-align: left;
    }

    .cbt-view-badge {
        display: inline-flex;
        padding: 0.12rem 0.45rem;
        border-radius: 9999px;
        background: #cbd5e1;
        color: #0f172a;
        font-size: 0.58rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    .cbt-view-badge-selected {
        background: #059669;
        color: #ffffff;
    }

    .cbt-view-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.12rem;
        margin-top: 0.25rem;
        font-size: 0.56rem;
        line-height: 1.15;
        text-align: left;
    }

    .cbt-view-meta > div {
        display: flex;
        flex-direction: column;
        gap: 0.08rem;
        min-width: 0;
    }

    .cbt-view-meta dt {
        display: block;
        color: #475569;
    }

    .dark .cbt-view-meta dt {
        color: #94a3b8;
    }

    .cbt-view-meta dd {
        margin: 0;
        color: #0f172a;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .dark .cbt-view-meta dd {
        color: #e2e8f0;
    }

    .cbt-view-subheader {
        background: #f1f5f9 !important;
        color: #334155;
        font-size: 0.58rem;
        white-space: nowrap;
    }

    .dark .cbt-view-subheader {
        background: #172033 !important;
        color: #cbd5e1 !important;
    }

    .cbt-view-number {
        width: 28px;
        text-align: center;
    }

    .cbt-view-description {
        width: 150px;
    }

    .cbt-view-total {
        min-width: 0;
        text-align: right;
        font-weight: 700;
        white-space: nowrap;
    }

    .cbt-view-price-details {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        margin: 0;
        text-align: left;
    }

    .cbt-view-price-details > div {
        display: flex;
        flex-direction: column;
        gap: 0.05rem;
    }

    .cbt-view-price-details dt {
        color: #475569;
        font-size: 0.6rem;
    }

    .dark .cbt-view-price-details dt {
        color: #94a3b8;
    }

    .cbt-view-price-details dd {
        margin: 0;
        font-size: 0.68rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }

    .cbt-view-table tbody tr:nth-child(even) td:not(.cbt-view-selected) {
        background: #f8fafc;
    }

    .dark .cbt-view-table tbody tr:nth-child(even) td:not(.cbt-view-selected) {
        background: rgba(30, 41, 59, 0.45);
    }

    .cbt-view-table tfoot th,
    .cbt-view-table tfoot td {
        background: #f8fafc;
        padding: 0.28rem 0.35rem;
        text-align: right;
        font-weight: 700;
        white-space: nowrap;
    }

    .dark .cbt-view-table tfoot th,
    .dark .cbt-view-table tfoot td {
        background: #0f172a;
        color: #f8fafc;
    }

    .cbt-view-table tfoot tr.cbt-view-grand th,
    .cbt-view-table tfoot tr.cbt-view-grand td {
        background: #e2e8f0;
        font-size: 0.72rem;
        font-weight: 800;
    }

    .dark .cbt-view-table tfoot tr.cbt-view-grand th,
    .dark .cbt-view-table tfoot tr.cbt-view-grand td {
        background: #334155;
        color: #ffffff;
    }

    @media (max-width: 1024px) {
        .cbt-view-table-scroll {
            overflow-x: auto;
        }

        .cbt-view-table {
            min-width: 980px;
            table-layout: auto;
        }
    }

    @media print {
        .cbt-view-table-scroll {
            overflow: visible;
            border-radius: 0;
        }

        .cbt-view-table {
            min-width: 0;
            table-layout: fixed;
            font-size: 6.5px;
        }

        .cbt-view-supplier {
            min-width: 0;
        }

        .cbt-view-description {
            width: 120px;
        }

        .cbt-view-meta {
            font-size: 5.5px;
        }

        .cbt-view-total {
            word-break: break-all;
        }
    }
</style>

<div class="w-full min-w-0 rounded-lg border border-slate-300 bg-white shadow-sm ring-1 ring-black/5 dark:border-slate-700 dark:bg-slate-900 dark:ring-white/5">
    <div class="w-full bg-white text-xs text-slate-800 dark:bg-slate-900 dark:text-slate-100">
        <table class="w-full table-fixed border-collapse">
            <tbody>
                <tr>
                    <td class="w-1/4 border border-slate-300 p-3 text-center align-middle dark:border-slate-600">
                        <img src="{{ asset('images/company-logo.png') }}" alt="Logo PT Lautan Berkah" class="mx-auto mb-1 h-[60px] w-auto object-contain">
                        <div class="text-xs font-bold uppercase leading-tight tracking-wide text-slate-900 dark:text-white">
                            PT Lautan Berkah<br>{{ $companySuffix }}
                        </div>
                    </td>
                    <td class="w-[44%] border border-slate-300 px-3 text-center align-middle text-xl font-extrabold uppercase tracking-wide text-slate-900 dark:border-slate-600 dark:text-white">
                        Tabulasi Penawaran Komersial
                    </td>
                    <td class="w-[32%] border border-slate-300 p-0 align-top dark:border-slate-600">
                        <table class="w-full border-collapse text-xs">
                            <tbody>
                                <tr>
                                    <th class="w-[34%] border-b border-r border-slate-300 bg-slate-50 px-2 py-1 text-left font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">No.Doc</th>
                                    <td class="border-b border-slate-300 px-2 py-1 dark:border-slate-700">FRM-PRC-001-05</td>
                                </tr>
                                <tr>
                                    <th class="border-b border-r border-slate-300 bg-slate-50 px-2 py-1 text-left font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">No.CB</th>
                                    <td class="border-b border-slate-300 px-2 py-1 dark:border-slate-700">00/CBT/{{ $company }}/BPN/x-2026</td>
                                </tr>
                                <tr>
                                    <th class="border-b border-r border-slate-300 bg-slate-50 px-2 py-1 text-left font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">No.PR</th>
                                    <td class="border-b border-slate-300 px-2 py-1 dark:border-slate-700">00/{{ $company }}/BPN/x-2026</td>
                                </tr>
                                <tr>
                                    <th class="border-b border-r border-slate-300 bg-slate-50 px-2 py-1 text-left font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Tanggal</th>
                                    <td class="border-b border-slate-300 px-2 py-1 dark:border-slate-700">{{ $record->created_at?->format('d-m-Y') ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="border-r border-slate-300 bg-slate-50 px-2 py-1 text-left font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">No. Proyek</th>
                                    <td class="px-2 py-1">{{ $purchasePlan?->project_number ?: '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </tbody>
        </table>

        <table class="w-full table-fixed border-collapse">
            <tbody>
                <tr>
                    <th class="w-40 border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Commercial Bid Tabulation</th>
                    <td class="border border-slate-300 px-3 py-2 font-semibold text-slate-900 dark:border-slate-600 dark:text-white">{{ $record->title ?: '-' }}</td>
                </tr>
                <tr>
                    <th class="w-40 border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Deskripsi</th>
                    <td class="border border-slate-300 px-3 py-2 whitespace-pre-line text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ $record->description ?: '-' }}</td>
                </tr>
            </tbody>
        </table>

        <div class="cbt-view-table-scroll">
            <table class="cbt-view-table">
                <thead>
                    <tr>
                        <th rowspan="2" class="cbt-view-number">No</th>
                        <th rowspan="2" class="cbt-view-description">Deskripsi / Nama Produk &amp; Spesifikasi</th>
                        <th rowspan="2">Jml</th>
                        <th rowspan="2">Satuan</th>
                        @foreach ($products as $supplierIndex => $product)
                            <th colspan="2" class="{{ ($product['is_selected'] ?? false) ? 'cbt-view-selected' : '' }}">
                                <div class="cbt-view-supplier">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="cbt-view-badge {{ ($product['is_selected'] ?? false) ? 'cbt-view-badge-selected' : '' }}">
                                            Pemasok {{ $supplierIndex + 1 }}{{ ($product['is_selected'] ?? false) ? ' • Dipilih' : '' }}
                                        </span>
                                    </div>
                                    <div class="mt-2 font-semibold">{{ $product['supplier_name'] ?: '-' }}</div>
                                    <dl class="cbt-view-meta">
                                        <div>
                                            <dt>No. Penawaran:</dt>
                                            <dd>{{ $product['quote_number'] ?: '-' }}</dd>
                                        </div>
                                        <div>
                                            <dt>PPN 11%:</dt>
                                            <dd>{{ (int) ($product['is_pkp'] ?? 0) === 1 ? 'Ya' : 'Tidak' }}</dd>
                                        </div>
                                        <div>
                                            <dt>Tgl. Penawaran:</dt>
                                            <dd>{{ $product['quote_date'] ?: '-' }}</dd>
                                        </div>
                                        <div>
                                            <dt>Berlaku Sampai:</dt>
                                            <dd>{{ $product['valid_until'] ?: '-' }}</dd>
                                        </div>
                                    </dl>
                                </div>
                            </th>
                        @endforeach
                    </tr>
                    <tr>
                        @foreach ($products as $product)
                            @foreach (['Rincian Harga', 'Total Harga'] as $column)
                                <th class="cbt-view-subheader {{ ($product['is_selected'] ?? false) ? 'cbt-view-selected' : '' }}">{{ $column }}</th>
                            @endforeach
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tabulationItems as $itemIndex => $tabulationItem)
                        <tr>
                            <td class="cbt-view-number">{{ $itemIndex + 1 }}</td>
                            <td class="cbt-view-description">
                                <div class="font-medium">{{ $tabulationItem['name'] ?: '-' }}</div>
                                @if (filled($tabulationItem['value'] ?? null))
                                    <div class="mt-1 whitespace-pre-line text-slate-500 dark:text-slate-400">{{ $tabulationItem['value'] }}</div>
                                @endif
                            </td>
                            <td class="text-center">{{ $tabulationItem['qty'] ?? 1 }}</td>
                            <td class="text-center">{{ $tabulationItem['unit'] ?: 'Pcs' }}</td>

                            @foreach ($products as $supplierIndex => $product)
                                @php
                                    $supplierSpecifications = array_values(array_filter(
                                        $product['specifications'] ?? [],
                                        fn (mixed $item): bool => is_array($item),
                                    ));
                                    $supplierItem = $supplierSpecifications[$itemIndex] ?? [];
                                    $unitPrice = (float) ($supplierItem['unit_price'] ?? 0);
                                    $shippingCost = (float) ($supplierItem['shipping_cost'] ?? 0);
                                    $taxAmount = (float) ($supplierItem['tax_amount'] ?? 0);
                                    $quantity = (float) ($tabulationItem['qty'] ?? 1);
                                    $totalPrice = $quantity * $unitPrice + $shippingCost + $taxAmount;
                                    $selectedClass = ($product['is_selected'] ?? false) ? 'cbt-view-selected' : '';
                                @endphp
                                <td class="{{ $selectedClass }}">
                                    <dl class="cbt-view-price-details">
                                        <div>
                                            <dt>Harga Unit (Rp)</dt>
                                            <dd>{{ $formatRupiah($unitPrice) }}</dd>
                                        </div>
                                        <div>
                                            <dt>Ongkir (Rp)</dt>
                                            <dd>{{ $formatRupiah($shippingCost) }}</dd>
                                        </div>
                                        <div>
                                            <dt>Pajak (Rp)</dt>
                                            <dd>{{ $formatRupiah($taxAmount) }}</dd>
                                        </div>
                                    </dl>
                                </td>
                                <td class="{{ $selectedClass }} cbt-view-total">{{ $formatRupiah($totalPrice) }}</td>
                            @endforeach
                        </tr>
                    @endforeach

                    @if ($tabulationItems === [])
                        <tr>
                            <td colspan="{{ 4 + ($supplierCount * 2) }}" class="px-3 py-3 text-center text-slate-500 dark:text-slate-400">No tabulation data has been added.</td>
                        </tr>
                    @endif
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4">SUBTOTAL HARGA</th>
                        @foreach ($products as $supplierIndex => $product)
                            @php
                                $subtotal = 0;
                                foreach ($tabulationItems as $itemIndex => $tabulationItem) {
                                    $supplierSpecifications = array_values(array_filter($product['specifications'] ?? [], fn (mixed $item): bool => is_array($item)));
                                    $supplierItem = $supplierSpecifications[$itemIndex] ?? [];
                                    $subtotal += (float) ($tabulationItem['qty'] ?? 1) * (float) ($supplierItem['unit_price'] ?? 0);
                                }
                            @endphp
                            <td colspan="2" class="{{ ($product['is_selected'] ?? false) ? 'cbt-view-selected' : '' }}">{{ $formatRupiah($subtotal) }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th colspan="4">PPN 11%</th>
                        @foreach ($products as $product)
                            @php
                                $subtotal = 0;
                                foreach ($tabulationItems as $itemIndex => $tabulationItem) {
                                    $supplierSpecifications = array_values(array_filter($product['specifications'] ?? [], fn (mixed $item): bool => is_array($item)));
                                    $supplierItem = $supplierSpecifications[$itemIndex] ?? [];
                                    $subtotal += (float) ($tabulationItem['qty'] ?? 1) * (float) ($supplierItem['unit_price'] ?? 0);
                                }
                                $ppn = (int) ($product['is_pkp'] ?? 0) === 1 ? round($subtotal * 0.11) : 0;
                            @endphp
                            <td colspan="2" class="{{ ($product['is_selected'] ?? false) ? 'cbt-view-selected' : '' }}">{{ $formatRupiah($ppn) }}</td>
                        @endforeach
                    </tr>
                    <tr class="cbt-view-grand">
                        <th colspan="4">TOTAL HARGA</th>
                        @foreach ($products as $product)
                            @php
                                $subtotal = 0;
                                $shipping = 0;
                                $tax = 0;
                                foreach ($tabulationItems as $itemIndex => $tabulationItem) {
                                    $supplierSpecifications = array_values(array_filter($product['specifications'] ?? [], fn (mixed $item): bool => is_array($item)));
                                    $supplierItem = $supplierSpecifications[$itemIndex] ?? [];
                                    $subtotal += (float) ($tabulationItem['qty'] ?? 1) * (float) ($supplierItem['unit_price'] ?? 0);
                                    $shipping += (float) ($supplierItem['shipping_cost'] ?? 0);
                                    $tax += (float) ($supplierItem['tax_amount'] ?? 0);
                                }
                                $ppn = (int) ($product['is_pkp'] ?? 0) === 1 ? round($subtotal * 0.11) : 0;
                                $grandTotal = $subtotal + $shipping + $tax + $ppn;
                            @endphp
                            <td colspan="2" class="{{ ($product['is_selected'] ?? false) ? 'cbt-view-selected' : '' }}">{{ $formatRupiah($grandTotal) }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>

        <table class="w-full table-fixed border-collapse">
            <tbody>
                <tr>
                    <th colspan="2" class="border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Alasan Pemasok Dipilih</th>
                </tr>
                <tr>
                    <td colspan="2" class="border border-slate-300 px-3 py-3 whitespace-pre-line text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ $record->selection_rationale ?: '-' }}</td>
                </tr>
            </tbody>
        </table>

        @php
            $attachmentSuppliers = [];

            foreach ($products as $supplierIndex => $product) {
                $attachments = $product['attachment'] ?? [];
                $attachments = is_array($attachments) ? $attachments : [$attachments];
                $attachments = array_values(array_filter(
                    $attachments,
                    fn (mixed $attachment): bool => is_string($attachment) && filled($attachment),
                ));

                if ($attachments !== []) {
                    $attachmentSuppliers[] = [
                        'index' => $supplierIndex,
                        'name' => $product['supplier_name'] ?? '',
                        'attachments' => $attachments,
                    ];
                }
            }
        @endphp

        @if ($attachmentSuppliers !== [])
            <details class="mt-4 rounded-lg border border-slate-300 dark:border-slate-600">
                <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-50 dark:text-white dark:hover:bg-white/5">
                    Lampiran Penawaran
                </summary>
                <div class="space-y-3 p-3 pt-0">
                    @foreach ($attachmentSuppliers as $supplier)
                        <section class="rounded-lg border border-slate-200 p-3 dark:border-slate-700">
                            <h3 class="mb-3 text-sm font-semibold text-slate-900 dark:text-white">
                                Pemasok {{ $supplier['index'] + 1 }}: {{ $supplier['name'] ?: '-' }}
                            </h3>

                            <div class="space-y-3">
                                @foreach ($supplier['attachments'] as $attachment)
                                    @php
                                        $storage = \Illuminate\Support\Facades\Storage::disk('public');
                                        $attachmentUrl = $storage->exists($attachment)
                                            ? $storage->url($attachment)
                                            : null;
                                        $extension = strtolower(pathinfo($attachment, PATHINFO_EXTENSION));
                                        $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                                        $isPdf = $extension === 'pdf';

                                        if ($attachmentUrl === null) {
                                            $storage = \Illuminate\Support\Facades\Storage::disk('local');
                                            $attachmentUrl = $storage->exists($attachment)
                                                ? $storage->temporaryUrl($attachment, now()->addHour())
                                                : null;
                                        }
                                    @endphp

                                    @if ($attachmentUrl === null)
                                        <p role="status" class="text-sm text-rose-600 dark:text-rose-400">
                                            Lampiran {{ basename($attachment) }} tidak ditemukan.
                                        </p>
                                    @elseif ($isPdf)
                                        <div x-data="{ isOpen: false }" class="min-w-0">
                                            <button
                                                type="button"
                                                @click="isOpen = !isOpen"
                                                :aria-expanded="isOpen.toString()"
                                                class="inline-flex items-center gap-2 text-start text-sm font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400"
                                            >
                                                <span>Lihat PDF:</span>
                                                <span>{{ basename($attachment) }}</span>
                                            </button>

                                            <template x-if="isOpen">
                                                <div class="mt-3 min-w-0">
                                                    <purchase-request-pdf-preview
                                                        data-pdf-url="{{ $attachmentUrl }}"
                                                        role="region"
                                                        aria-label="Pratinjau {{ basename($attachment) }}"
                                                    >
                                                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                                            <button
                                                                type="button"
                                                                data-action="rotate"
                                                                aria-pressed="false"
                                                                class="inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-white/5"
                                                            >
                                                                <span data-portrait-label>Putar ke landscape</span>
                                                                <span data-landscape-label hidden>Kembalikan ke potret</span>
                                                            </button>
                                                            <a
                                                                href="{{ $attachmentUrl }}"
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                class="text-sm text-primary-600 hover:text-primary-500 dark:text-primary-400"
                                                            >
                                                                Buka di tab baru
                                                            </a>
                                                        </div>

                                                        <div class="purchase-request-pdf-frame">
                                                            <div class="purchase-request-pdf-scroll" data-pdf-container>
                                                                <div class="pdfViewer purchase-request-pdf-viewer" data-pdf-viewer></div>
                                                            </div>
                                                        </div>

                                                        <p data-pdf-loading role="status" class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                                                            Memuat pratinjau PDF...
                                                        </p>
                                                        <p data-pdf-error hidden role="alert" class="mt-2 text-sm text-danger-600 dark:text-danger-400"></p>
                                                    </purchase-request-pdf-preview>
                                                </div>
                                            </template>
                                        </div>
                                    @elseif ($isImage)
                                        <a
                                            href="{{ $attachmentUrl }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex flex-col gap-2 text-sm text-primary-600 hover:text-primary-500 dark:text-primary-400"
                                        >
                                            <img
                                                src="{{ $attachmentUrl }}"
                                                alt="Lampiran {{ $supplier['name'] }} - {{ basename($attachment) }}"
                                                loading="lazy"
                                                class="max-h-64 max-w-full rounded-lg object-contain"
                                            >
                                            {{ basename($attachment) }}
                                        </a>
                                    @else
                                        <a
                                            href="{{ $attachmentUrl }}"
                                            download
                                            class="text-sm text-primary-600 hover:text-primary-500 dark:text-primary-400"
                                        >
                                            {{ basename($attachment) }}
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            </details>
        @endif
    </div>
</div>
