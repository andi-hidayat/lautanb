@php
    $items = $record->items;
    $subtotal = (float) $items->sum('total_cost');
    $taxTotal = $record->tax_amount === null
        ? $subtotal * (float) $record->tax_percentage / 100
        : (float) $record->tax_amount;
    $pphTotal = (float) ($record->pph_amount ?? 0);
    $total = $subtotal + $taxTotal + $pphTotal;
    $approvalStatus = match ($record->approval_status) {
        \App\Models\PurchasePlan::APPROVAL_STATUS_APPROVED => 'Disetujui',
        \App\Models\PurchasePlan::APPROVAL_STATUS_REJECTED => 'Ditolak',
        default => 'Menunggu Tanda Tangan Presiden Direktur',
    };
    $approvalStatusClasses = match ($record->approval_status) {
        \App\Models\PurchasePlan::APPROVAL_STATUS_APPROVED => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200',
        \App\Models\PurchasePlan::APPROVAL_STATUS_REJECTED => 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-200',
        default => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-200',
    };
    $documentType = $record->document_type === 'service_order' ? 'Service Order' : 'Purchase Order';
    $companySuffix = strtoupper((string) $record->company) === 'LBA' ? 'AMANAH' : 'INTERNASIONAL';
    $companyName = strtoupper((string) $record->company) === 'LBA'
        ? 'PT LAUTAN BERKAH AMANAH'
        : 'PT LAUTAN BERKAH INTERNASIONAL';
    $purpose = html_entity_decode(strip_tags((string) $record->purpose), ENT_QUOTES | ENT_HTML5, 'UTF-8');
@endphp

<div
    class="w-full min-w-0 overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm ring-1 ring-black/5 dark:border-slate-700 dark:bg-slate-900 dark:ring-white/5"
    role="region"
    aria-label="Order document, scroll horizontally to see all columns"
    tabindex="0"
>
    <div class="min-w-[720px] overflow-hidden bg-white font-sans text-sm leading-6 text-slate-800 dark:bg-slate-900 dark:text-slate-100">
        <table class="w-full table-fixed border-collapse border-b border-slate-200 dark:border-slate-700">
            <tbody>
                <tr>
                    <td class="w-[24%] border border-slate-300 px-4 py-5 text-center dark:border-slate-600">
                        <div class="flex flex-col items-center gap-2">
                            <img
                                class="h-14 w-14 object-contain"
                                src="{{ asset('images/lbilogo_rendered.png') }}"
                                alt="Logo PT Lautan Berkah"
                            >
                            <span class="text-xs font-bold uppercase leading-tight tracking-wide text-slate-700 dark:text-slate-200">
                                PT Lautan Berkah<br>{{ $companySuffix }}
                            </span>
                        </div>
                    </td>
                    <td class="w-[46%] border border-slate-300 px-4 text-center text-2xl font-extrabold uppercase tracking-wide text-slate-900 dark:border-slate-600 dark:text-white">
                        {{ $documentType }}
                    </td>
                    <td class="w-[30%] border border-slate-300 p-0 dark:border-slate-600">
                        <table class="w-full border-collapse text-xs">
                            <tbody>
                                <tr>
                                    <th class="w-[45%] border border-slate-200 px-3 py-2 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">Order No.</th>
                                    <td class="break-words border border-slate-200 px-3 py-2 font-medium text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $record->order_number ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="border border-slate-200 px-3 py-2 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">Date</th>
                                    <td class="border border-slate-200 px-3 py-2 font-medium text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $record->order_date?->format('d-m-Y H:i:s') ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="border border-slate-200 px-3 py-2 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">Year</th>
                                    <td class="border border-slate-200 px-3 py-2 font-medium text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $record->year }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </tbody>
        </table>

        <table class="w-full border-collapse bg-slate-50 dark:bg-slate-800/70">
            <tbody>
                <tr>
                    <th class="w-[12%] border border-slate-300 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:text-slate-400">To</th>
                    <td class="w-[38%] break-words border border-slate-300 px-3 py-3 font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ $record->recipient_name ?: '-' }}</td>
                    <th class="w-[12%] border border-slate-300 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:text-slate-400">Project</th>
                    <td class="w-[38%] break-words border border-slate-300 px-3 py-3 font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ $record->purchase_item_name }}</td>
                </tr>
                <tr>
                    <th class="border border-slate-300 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:text-slate-400">Address</th>
                    <td class="whitespace-pre-line break-words border border-slate-300 px-3 py-3 text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ $record->recipient_address ?: '-' }}</td>
                    <th class="border border-slate-300 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:text-slate-400">Requisition</th>
                    <td class="break-words border border-slate-300 px-3 py-3 font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ $record->requisition_number ?: '-' }}</td>
                </tr>
                <tr>
                    <th class="border border-slate-300 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:text-slate-400">Telp / Fax</th>
                    <td class="break-words border border-slate-300 px-3 py-3 text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ $record->recipient_phone ?: '-' }}</td>
                    <th class="border border-slate-300 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:text-slate-400">Quotation No.</th>
                    <td class="break-words border border-slate-300 px-3 py-3 font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ $record->quotation_number ?: '-' }}</td>
                </tr>
                <tr>
                    <th class="border border-slate-300 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:text-slate-400">Attention</th>
                    <td class="break-words border border-slate-300 px-3 py-3 text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ $record->attention ?: '-' }}</td>
                    <th class="border border-slate-300 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:text-slate-400">Purpose</th>
                    <td class="whitespace-pre-line break-words border border-slate-300 px-3 py-3 text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ $purpose ?: '-' }}</td>
                </tr>
            </tbody>
        </table>

        <table class="w-full table-fixed border-collapse">
            <caption class="caption-top px-4 py-4 text-left text-base font-bold text-slate-900 dark:text-white">
                Order Items
            </caption>
            <thead>
                <tr>
                    <th class="w-[4%] border border-slate-300 bg-slate-100 px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">No</th>
                    <th class="w-[40%] border border-slate-300 bg-slate-100 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Description</th>
                    <th class="w-[8%] border border-slate-300 bg-slate-100 px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Qty</th>
                    <th class="w-[10%] border border-slate-300 bg-slate-100 px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Satuan</th>
                    <th class="w-[19%] border border-slate-300 bg-slate-100 px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Price</th>
                    <th class="w-[19%] border border-slate-300 bg-slate-100 px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Total Price</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $index => $item)
                    <tr class="odd:bg-white even:bg-slate-50/70 dark:odd:bg-slate-900 dark:even:bg-slate-800/40">
                        <td class="border border-slate-300 px-3 py-3 text-center tabular-nums text-slate-500 dark:border-slate-600 dark:text-slate-400">{{ $index + 1 }}</td>
                        <td class="break-words border border-slate-300 px-3 py-3 font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ $item->item_name }}</td>
                        <td class="border border-slate-300 px-3 py-3 text-right tabular-nums text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ $item->quantity }}</td>
                        <td class="border border-slate-300 px-3 py-3 text-center text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ $item->unit ?: '-' }}</td>
                        <td class="whitespace-nowrap border border-slate-300 px-3 py-3 text-right tabular-nums text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ \App\Models\PurchasePlan::formatRupiah((float) $item->unit_price) }}</td>
                        <td class="whitespace-nowrap border border-slate-300 px-3 py-3 text-right font-semibold tabular-nums text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ \App\Models\PurchasePlan::formatRupiah((float) $item->total_cost) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="border border-slate-300 px-2 py-6 text-center text-slate-500 dark:border-slate-600 dark:text-slate-400">No order items have been added.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="flex justify-end">
            <table class="w-[40%] min-w-80 border-collapse text-sm">
                <tbody>
                    <tr>
                        <th class="w-[54%] border border-slate-300 py-2 pr-3 text-left font-medium text-slate-500 dark:border-slate-600 dark:text-slate-400">Jumlah (IDR)</th>
                        <td class="w-[10%] border border-slate-300 px-2 py-2 text-center text-slate-500 dark:border-slate-600 dark:text-slate-400">Rp</td>
                        <td class="border border-slate-300 py-2 text-right tabular-nums text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ number_format($subtotal, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th class="border border-slate-300 py-2 pr-3 text-left font-medium text-slate-500 dark:border-slate-600 dark:text-slate-400">PPN (IDR)</th>
                        <td class="border border-slate-300 px-2 py-2 text-center text-slate-500 dark:border-slate-600 dark:text-slate-400">Rp</td>
                        <td class="border border-slate-300 py-2 text-right tabular-nums text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ number_format($taxTotal, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th class="border border-slate-300 py-2 pr-3 text-left font-medium text-slate-500 dark:border-slate-600 dark:text-slate-400">PPh (IDR)</th>
                        <td class="border border-slate-300 px-2 py-2 text-center text-slate-500 dark:border-slate-600 dark:text-slate-400">Rp</td>
                        <td class="border border-slate-300 py-2 text-right tabular-nums text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ number_format($pphTotal, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th class="border border-slate-300 bg-slate-100 py-3 pr-3 text-left font-bold text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-white">Total Price (IDR)</th>
                        <td class="border border-slate-300 bg-slate-100 px-2 py-3 text-center font-bold text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-white">Rp</td>
                        <td class="border border-slate-300 bg-slate-100 py-3 text-right font-bold tabular-nums text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-white">{{ number_format($total, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <table class="w-full border-collapse border-t border-slate-200 dark:border-slate-700">
            <tbody>
                <tr>
                    <th class="w-[12%] border border-slate-300 px-3 py-3 text-left align-top text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:text-slate-400">Comment</th>
                    <td class="whitespace-pre-line break-words border border-slate-300 px-3 py-3 text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ $record->special_comments ?: '-' }}</td>
                </tr>
            </tbody>
        </table>

        <section class="border-b border-slate-200 bg-slate-50 px-4 py-4 dark:border-slate-700 dark:bg-slate-800/70">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-sm font-semibold text-slate-600 dark:text-slate-300">Status Persetujuan</span>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $approvalStatusClasses }}">{{ $approvalStatus }}</span>
            </div>

            @if ($record->approval_status === \App\Models\PurchasePlan::APPROVAL_STATUS_REJECTED)
                <div class="mt-3 text-slate-700 dark:text-slate-200">
                    <p class="font-semibold">Alasan Penolakan</p>
                    <p class="whitespace-pre-line">{{ $record->rejection_reason }}</p>
                    <p class="mt-1 text-slate-500 dark:text-slate-400">
                        {{ $record->rejectedBy?->name ?: 'Presiden Direktur' }}
                        ·
                        {{ $record->rejected_at?->format('d-m-Y H:i:s') }}
                    </p>
                </div>
            @endif
        </section>

        <div class="flex justify-end">
            <table class="w-[40%] min-w-80 border-collapse text-xs">
                <tbody>
                    <tr>
                        <th class="border border-slate-300 px-2 py-2 text-center font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:text-slate-400">Authorized</th>
                    </tr>
                    <tr>
                        <td class="h-20 border border-slate-300 px-2 py-3 text-center align-middle dark:border-slate-600">
                            @if ($record->approval_status === \App\Models\PurchasePlan::APPROVAL_STATUS_APPROVED && filled($record->president_director_signature))
                                <img
                                    class="mx-auto block h-16 max-w-48 object-contain"
                                    src="{{ $record->president_director_signature }}"
                                    alt="Tanda tangan Presiden Direktur"
                                >
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-slate-300 px-2 py-2 text-center text-[11px] font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">
                            {{ $record->presidentDirectorSignedBy?->name ?: '-' }}<br>
                            {{ $companyName }}
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-slate-300 px-2 py-1 text-center text-[10px] tabular-nums text-slate-500 dark:border-slate-600 dark:text-slate-400">
                            {{ $record->president_director_signed_at?->format('d-m-Y H:i:s') ?: '-' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
