@php
    $creatorSignature = is_string($record->creator_signature) && str_starts_with($record->creator_signature, 'data:image/')
        ? $record->creator_signature
        : null;
    $supervisorSignature = is_string($record->supervisor_signature) && str_starts_with($record->supervisor_signature, 'data:image/')
        ? $record->supervisor_signature
        : null;
    $companySuffix = strtoupper((string) ($record->company ?? 'lbi')) === 'LBA'
        ? 'AMANAH'
        : 'INTERNASIONAL';
@endphp

<div
    class="w-full min-w-0 overflow-x-auto rounded-2xl border border-slate-300 bg-white shadow-sm ring-1 ring-black/5 dark:border-slate-700 dark:bg-slate-900 dark:ring-white/5"
    role="region"
    aria-label="Detail laporan inspeksi"
>
    <style>
        .inspection-attachment-content table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .inspection-attachment-content th,
        .inspection-attachment-content td {
            border: 1px solid #94a3b8;
            padding: 0.5rem;
            vertical-align: top;
            overflow-wrap: anywhere;
        }

        .inspection-attachment-content th {
            background: #f1f5f9;
            font-weight: 600;
        }

        .dark .inspection-attachment-content th,
        .dark .inspection-attachment-content td {
            border-color: #475569;
        }

        .dark .inspection-attachment-content th {
            background: #1e293b;
        }
    </style>

    <div class="min-w-[850px] bg-white text-xs leading-5 text-slate-800 dark:bg-slate-900 dark:text-slate-100">
        <table class="w-full table-fixed border-collapse">
            <tbody>
                <tr>
                    <td class="w-1/3 border border-slate-300 p-3 text-center dark:border-slate-600">
                        <div class="flex flex-col items-center gap-1">
                            <img src="{{ asset('images/lbilogo_rendered.png') }}" alt="Logo PT Lautan Berkah" class="h-10 w-10 object-contain">
                            <span class="text-[11px] font-bold uppercase leading-tight text-slate-700 dark:text-slate-200">
                                PT Lautan Berkah<br>{{ $companySuffix }}
                            </span>
                        </div>
                    </td>
                    <td class="w-1/3 border border-slate-300 px-3 text-center text-xl font-extrabold uppercase tracking-tight text-slate-900 dark:border-slate-600 dark:text-white">
                        Laporan Inspeksi
                    </td>
                    <td class="w-1/3 border border-slate-300 p-0 text-[10px] dark:border-slate-600">
                        <table class="w-full border-collapse">
                            <tbody>
                                <tr>
                                    <th class="border border-slate-200 px-2 py-1 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">No. Report</th>
                                    <td class="border border-slate-200 px-2 py-1 text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $record->inspection_number ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="border border-slate-200 px-2 py-1 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">Tgl. Terbit</th>
                                    <td class="border border-slate-200 px-2 py-1 text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ filled($record->issue_date) ? $record->issue_date : '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="border border-slate-200 px-2 py-1 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">Tipe</th>
                                    <td class="border border-slate-200 px-2 py-1 text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $record->document_report_type ?: '-' }}</td>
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
                    <td colspan="2" class="border border-slate-300 px-3 py-2 font-semibold text-slate-900 dark:border-slate-600 dark:text-white">{{ $record->title ?: '-' }}</td>
                </tr>
                <tr>
                    <th colspan="2" class="border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Deskripsi</th>
                </tr>
                <tr>
                    <td colspan="2" class="border border-slate-300 px-3 py-3 whitespace-pre-line text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ $record->description ?: '-' }}</td>
                </tr>
                <tr>
                    <th colspan="2" class="border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">
                        Lampiran
                    </th>
                </tr>
                <tr>
                    <td colspan="2" class="border border-slate-300 px-3 py-3 text-slate-700 dark:border-slate-600 dark:text-slate-200">
                        @if (filled($record->attachment))
                            <div class="inspection-attachment-content prose prose-sm max-w-none dark:prose-invert">{!! $record->attachment !!}</div>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        <table class="w-full table-fixed border-collapse">
            <thead>
                <tr>
                    <th class="border border-slate-300 bg-slate-100 px-2 py-2 text-center text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Dibuat oleh</th>
                    <th class="border border-slate-300 bg-slate-100 px-2 py-2 text-center text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Disetujui oleh</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    @foreach ([
                        'creator' => ['Pembuat', $creatorSignature],
                        'supervisor' => ['Atasan', $supervisorSignature],
                    ] as $key => [$label, $signature])
                        <td class="h-24 border border-slate-300 p-3 text-center align-middle dark:border-slate-600">
                            @if ($signature)
                                <img src="{{ $signature }}" alt="Tanda tangan {{ strtolower($label) }}" class="mx-auto h-20 w-full object-contain">
                            @else
                                <span class="text-slate-400 dark:text-slate-500">Belum ditandatangani</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <td class="border border-slate-300 px-2 py-2 text-center font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">Pembuat</td>
                    <td class="border border-slate-300 px-2 py-2 text-center font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">Atasan</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
