@php
    $companySuffix = ($company ?? 'lbi') === 'lba' ? 'AMANAH' : 'INTERNASIONAL';
    $companyName = 'PT LAUTAN BERKAH '.$companySuffix;
    $documentRows = $documentRows ?? [
        ['label' => 'No.Doc', 'value' => $docNumber ?? 'FRM-PRC-001-05'],
        ['label' => 'No.CB', 'value' => $cbNumber ?? '00/CBT/LBI/BPN/x-2026'],
        ['label' => 'No.PR', 'value' => $prNumber ?? '00/LBI/BPN/x-2026'],
        ['label' => 'Tanggal', 'value' => $tabulationDate ?? today()->format('d-m-Y')],
        ['label' => 'No. Proyek', 'value' => $projectNumber ?? '-'],
    ];
    $title = $title ?? 'TABULASI PENAWARAN KOMERSIAL';
@endphp

<style>
    .cbt-header-wrap {
        width: 100%;
        overflow-x: auto;
        border: 1.5px solid #475569;
        border-radius: 0.5rem;
        background: #ffffff;
    }

    .dark .cbt-header-wrap {
        border-color: #475569;
        background: #111827;
    }

    .cbt-header-table {
        width: 100%;
        min-width: 720px;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .cbt-header-table > tbody > tr > td {
        border-right: 1.5px solid #475569;
        padding: 0.75rem;
        vertical-align: middle;
    }

    .cbt-header-table > tbody > tr > td:last-child {
        border-right: 0;
        padding: 0;
    }

    .cbt-header-logo-cell {
        width: 24%;
        text-align: center;
    }

    .cbt-header-logo {
        display: block;
        height: 60px;
        width: auto;
        max-width: 100%;
        margin: 0 auto 0.375rem;
        object-fit: contain;
    }

    .cbt-header-company {
        font-size: 0.75rem;
        font-weight: 700;
        line-height: 1.25;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #0f172a;
    }

    .dark .cbt-header-company {
        color: #f8fafc;
    }

    .cbt-header-title-cell {
        width: 44%;
        text-align: center;
    }

    .cbt-header-title {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 800;
        line-height: 1.25;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #0f172a;
    }

    .dark .cbt-header-title {
        color: #f8fafc;
    }

    .cbt-header-meta-cell {
        width: 32%;
        vertical-align: top;
    }

    .cbt-meta-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 0.75rem;
    }

    .cbt-meta-table tr:not(:last-child) th,
    .cbt-meta-table tr:not(:last-child) td {
        border-bottom: 1px solid #94a3b8;
    }

    .dark .cbt-meta-table tr:not(:last-child) th,
    .dark .cbt-meta-table tr:not(:last-child) td {
        border-bottom-color: #334155;
    }

    .cbt-meta-table th {
        width: 34%;
        padding: 0.35rem 0.5rem;
        border-right: 1px solid #94a3b8;
        background: #f8fafc;
        text-align: left;
        font-weight: 600;
        color: #334155;
        white-space: nowrap;
    }

    .dark .cbt-meta-table th {
        border-right-color: #334155;
        background: #1e293b;
        color: #cbd5e1;
    }

    .cbt-meta-table td {
        width: 66%;
        padding: 0.35rem 0.5rem;
        text-align: left;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }

    .dark .cbt-meta-table td {
        color: #f1f5f9;
    }
</style>

<div class="cbt-header-wrap">
    <table class="cbt-header-table">
        <tbody>
            <tr>
                <td class="cbt-header-logo-cell">
                    <img
                        src="{{ asset('images/company-logo.png') }}"
                        alt="Logo {{ $companyName }}"
                        class="cbt-header-logo"
                    >
                    <div class="cbt-header-company">
                        PT LAUTAN BERKAH<br>{{ $companySuffix }}
                    </div>
                </td>
                <td class="cbt-header-title-cell">
                    <h1 class="cbt-header-title">{{ $title }}</h1>
                </td>
                <td class="cbt-header-meta-cell">
                    <table class="cbt-meta-table">
                        <tbody>
                            @foreach ($documentRows as $row)
                                <tr>
                                    <th scope="row">{{ $row['label'] }}</th>
                                    <td>{{ $row['value'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
</div>
