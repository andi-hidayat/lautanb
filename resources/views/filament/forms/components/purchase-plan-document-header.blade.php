@php
    $companySuffix = strtoupper($company) === 'LBA' ? 'AMANAH' : 'INTERNASIONAL';
    $documentTitle = strtoupper($documentType) === 'SERVICE_ORDER'
        ? 'Service Order'
        : 'Purchase Order';
    $documentNumberLabel = strtoupper($documentType) === 'SERVICE_ORDER'
        ? 'No. SO'
        : 'No. PO';
    $formattedDate = blank($orderDate)
        ? now()->format('d-m-Y')
        : \Illuminate\Support\Carbon::parse($orderDate)->format('d-m-Y');
@endphp

<div class="w-full overflow-x-auto rounded-xl border border-slate-300 bg-white shadow-sm ring-1 ring-black/5 dark:border-slate-700 dark:bg-slate-900 dark:ring-white/5">
    <table class="w-full min-w-[720px] table-fixed border-collapse">
        <tbody>
            <tr>
                <td class="w-1/4 border border-slate-300 p-3 text-center align-middle dark:border-slate-600">
                    <img src="{{ asset('images/company-logo.png') }}" alt="Logo PT Lautan Berkah" class="mx-auto mb-1 h-14 w-auto object-contain">
                    <div class="text-xs font-bold uppercase leading-tight tracking-wide text-slate-900 dark:text-white">
                        PT Lautan Berkah<br>{{ $companySuffix }}
                    </div>
                </td>
                <td class="w-[44%] border border-slate-300 px-3 text-center align-middle text-xl font-extrabold uppercase tracking-tight text-slate-900 dark:border-slate-600 dark:text-white">
                    Form {{ $documentTitle }}
                </td>
                <td class="w-[32%] border border-slate-300 p-0 align-top dark:border-slate-600">
                    <table class="w-full border-collapse text-xs">
                        <tbody>
                            <tr>
                                <th class="w-1/2 border-b border-r border-slate-300 bg-slate-50 px-2 py-1 text-left font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $documentNumberLabel }}</th>
                                <td class="border-b border-slate-300 px-2 py-1 text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $orderNumber ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th class="border-b border-r border-slate-300 bg-slate-50 px-2 py-1 text-left font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Tanggal</th>
                                <td class="border-b border-slate-300 px-2 py-1 text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $formattedDate }}</td>
                            </tr>
                            <tr>
                                <th class="border-r border-slate-300 bg-slate-50 px-2 py-1 text-left font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Divisi</th>
                                <td class="px-2 py-1 text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $division ?: '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
</div>
