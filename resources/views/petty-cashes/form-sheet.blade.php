@php
    $pettyCash = $record;
    $items = $pettyCash->transactionItems();
@endphp

<div
    class="w-full min-w-0 overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm ring-1 ring-black/5 dark:border-slate-700 dark:bg-slate-900 dark:ring-white/5"
    role="region"
    aria-label="Dokumen buku kas kecil, geser ke samping untuk melihat seluruh kolom"
    tabindex="0"
>
    <div class="min-w-[850px] overflow-hidden bg-white font-sans text-xs leading-5 text-slate-800 dark:bg-slate-900 dark:text-slate-100">
        <table class="w-full table-fixed border-collapse border-b border-slate-200 dark:border-slate-700">
            <tbody>
                <tr>
                    <td class="w-1/4 border border-slate-300 p-3 text-center dark:border-slate-600">
                        <div class="flex flex-col items-center gap-1">
                            <img class="h-10 w-10 object-contain" src="{{ asset('images/lbilogo_rendered.png') }}" alt="Logo PT Lautan Berkah">
                            <span class="text-[11px] font-bold uppercase leading-tight text-slate-700 dark:text-slate-200">PT Lautan Berkah</span>
                        </div>
                    </td>
                    <td class="w-[44%] border border-slate-300 px-3 text-center text-xl font-extrabold uppercase tracking-tight text-slate-900 dark:border-slate-600 dark:text-white">
                        Buku Kas Kecil
                    </td>
                    <td class="w-[32%] border border-slate-300 p-0 text-[10px] dark:border-slate-600">
                        <table class="w-full border-collapse">
                            <tbody>
                                <tr>
                                    <th class="w-1/2 border border-slate-200 px-2 py-1 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">No. Transaksi</th>
                                    <td class="border border-slate-200 px-2 py-1 text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $pettyCash->number ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="border border-slate-200 px-2 py-1 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">Tanggal</th>
                                    <td class="border border-slate-200 px-2 py-1 text-slate-800 dark:border-slate-700 dark:text-slate-200">
                                        {{ filled($pettyCash->date) ? \Illuminate\Support\Carbon::parse($pettyCash->date)->format('d-m-Y') : '-' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </tbody>
        </table>

        <table class="w-full table-fixed border-collapse">
            <thead>
                <tr>
                    <th class="w-[5%] border border-slate-300 bg-slate-100 px-2 py-2 text-center font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">No</th>
                    <th class="w-[11%] border border-slate-300 bg-slate-100 px-2 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Tanggal</th>
                    <th class="w-[14%] border border-slate-300 bg-slate-100 px-2 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">PR Number</th>
                    <th class="w-[9%] border border-slate-300 bg-slate-100 px-2 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">COA</th>
                    <th class="w-[27%] border border-slate-300 bg-slate-100 px-2 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Description</th>
                    <th class="w-[11%] border border-slate-300 bg-slate-100 px-2 py-2 text-right font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Debit</th>
                    <th class="w-[11%] border border-slate-300 bg-slate-100 px-2 py-2 text-right font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Credit</th>
                    <th class="w-[12%] border border-slate-300 bg-slate-100 px-2 py-2 text-right font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Balance</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $index => $item)
                    <tr class="odd:bg-white even:bg-slate-50/70 dark:odd:bg-slate-900 dark:even:bg-slate-800/40">
                        <td class="border border-slate-300 px-2 py-2 text-center text-slate-500 dark:border-slate-600 dark:text-slate-400">{{ $item['number'] ?? $index + 1 }}</td>
                        <td class="border border-slate-300 px-2 py-2 text-slate-600 dark:border-slate-600 dark:text-slate-300">
                            {{ filled($item['date'] ?? null) ? \Illuminate\Support\Carbon::parse($item['date'])->format('d-m-Y') : '-' }}
                        </td>
                        <td class="border border-slate-300 px-2 py-2 text-slate-600 dark:border-slate-600 dark:text-slate-300">{{ $item['pr_number'] ?? '-' }}</td>
                        <td class="border border-slate-300 px-2 py-2 text-slate-600 dark:border-slate-600 dark:text-slate-300">{{ $item['coa'] ?? '-' }}</td>
                        <td class="whitespace-pre-line border border-slate-300 px-2 py-2 font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ $item['description'] ?? '-' }}</td>
                        <td class="border border-slate-300 px-2 py-2 text-right tabular-nums text-slate-800 dark:border-slate-600 dark:text-slate-100">Rp {{ number_format((float) ($item['debit'] ?? 0), 0, ',', '.') }}</td>
                        <td class="border border-slate-300 px-2 py-2 text-right tabular-nums text-slate-800 dark:border-slate-600 dark:text-slate-100">Rp {{ number_format((float) ($item['credit'] ?? 0), 0, ',', '.') }}</td>
                        <td class="border border-slate-300 px-2 py-2 text-right font-semibold tabular-nums text-slate-800 dark:border-slate-600 dark:text-slate-100">Rp {{ number_format((float) ($item['balance'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-slate-100 font-bold text-slate-900 dark:bg-slate-800 dark:text-white">
                    <td colspan="5" class="border border-slate-300 px-2 py-2 text-right dark:border-slate-600">Total</td>
                    <td class="border border-slate-300 px-2 py-2 text-right tabular-nums dark:border-slate-600">Rp {{ number_format((float) $pettyCash->debit, 0, ',', '.') }}</td>
                    <td class="border border-slate-300 px-2 py-2 text-right tabular-nums dark:border-slate-600">Rp {{ number_format((float) $pettyCash->credit, 0, ',', '.') }}</td>
                    <td class="border border-slate-300 px-2 py-2 text-right tabular-nums dark:border-slate-600">Rp {{ number_format((float) $pettyCash->balance, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
