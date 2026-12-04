@php
    $items = $plan->items;
    $subtotal = (float) $items->sum('total_cost');
    $taxTotal = $plan->tax_amount === null
        ? $subtotal * (float) $plan->tax_percentage / 100
        : (float) $plan->tax_amount;
    $pphTotal = (float) ($plan->pph_amount ?? 0);
    $total = $subtotal + $taxTotal + $pphTotal;
    $documentType = $plan->document_type === 'service_order' ? 'Service Order' : 'Purchase Order';
    $companyName = strtoupper((string) $plan->company) === 'LBA'
        ? 'PT LAUTAN BERKAH AMANAH'
        : 'PT LAUTAN BERKAH INTERNASIONAL';
    $purpose = strip_tags((string) $plan->purpose);
@endphp

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 24px;
        }

        body {
            color: #1f2937;
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th,
        td {
            border: 1px solid #94a3b8;
            padding: 6px;
            vertical-align: top;
        }

        th {
            background: #e2e8f0;
            text-align: left;
        }

        .header td {
            height: 72px;
            text-align: center;
            vertical-align: middle;
        }

        .logo {
            height: 48px;
            width: 48px;
        }

        .title {
            font-size: 20px;
            font-weight: bold;
        }

        .section-title {
            font-size: 13px;
            font-weight: bold;
            margin: 16px 0 6px;
        }

        .totals {
            margin: 10px 0 10px auto;
            width: 42%;
        }

        .totals th {
            background: #fff;
            font-weight: normal;
        }

        .signature {
            margin: 18px 0 0 auto;
            width: 42%;
        }

        .signature-space {
            height: 72px;
            text-align: center;
            vertical-align: middle;
        }

        .signature-image {
            display: block;
            height: 60px;
            max-width: 180px;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width: 25%">
                <img class="logo" src="{{ $logoDataUri }}" alt="Logo perusahaan"><br>
                <strong>{{ $companyName }}</strong>
            </td>
            <td class="title" style="width: 45%">{{ $documentType }}</td>
            <td style="width: 30%; text-align: left">
                <strong>Order No.</strong> {{ $plan->order_number ?: '-' }}<br>
                <strong>Date</strong> {{ $plan->order_date?->format('d-m-Y H:i:s') ?: '-' }}<br>
                <strong>Year</strong> {{ $plan->year }}
            </td>
        </tr>
    </table>

    <table style="margin-top: 8px">
        <tr>
            <th style="width: 18%">To</th>
            <td style="width: 32%">{{ $plan->recipient_name ?: '-' }}</td>
            <th style="width: 18%">Project</th>
            <td style="width: 32%">{{ $plan->purchase_item_name }}</td>
        </tr>
        <tr>
            <th>Address</th>
            <td>{{ $plan->recipient_address ?: '-' }}</td>
            <th>Requisition</th>
            <td>{{ $plan->requisition_number ?: '-' }}</td>
        </tr>
        <tr>
            <th>Telp / Fax</th>
            <td>{{ $plan->recipient_phone ?: '-' }}</td>
            <th>Quotation No.</th>
            <td>{{ $plan->quotation_number ?: '-' }}</td>
        </tr>
        <tr>
            <th>Attention</th>
            <td>{{ $plan->attention ?: '-' }}</td>
            <th>Purpose</th>
            <td>{{ $purpose ?: '-' }}</td>
        </tr>
    </table>

    <p class="section-title">Order Items</p>
    <table>
        <thead>
            <tr>
                <th style="width: 5%">No</th>
                <th style="width: 40%">Description</th>
                <th style="width: 8%">Qty</th>
                <th style="width: 10%">Satuan</th>
                <th style="width: 18%">Price</th>
                <th style="width: 19%">Total Price</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->item_name }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ $item->unit ?: '-' }}</td>
                    <td>{{ \App\Models\PurchasePlan::formatRupiah((float) $item->unit_price) }}</td>
                    <td>{{ \App\Models\PurchasePlan::formatRupiah((float) $item->total_cost) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center">No order items have been added.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <th>Jumlah (IDR)</th>
            <td>{{ \App\Models\PurchasePlan::formatRupiah($subtotal) }}</td>
        </tr>
        <tr>
            <th>PPN (IDR)</th>
            <td>{{ \App\Models\PurchasePlan::formatRupiah($taxTotal) }}</td>
        </tr>
        <tr>
            <th>PPh (IDR)</th>
            <td>{{ \App\Models\PurchasePlan::formatRupiah($pphTotal) }}</td>
        </tr>
        <tr>
            <th><strong>Total Price (IDR)</strong></th>
            <td><strong>{{ \App\Models\PurchasePlan::formatRupiah($total) }}</strong></td>
        </tr>
    </table>

    <table>
        <tr>
            <th style="width: 18%">Comment</th>
            <td>{{ $plan->special_comments ?: '-' }}</td>
        </tr>
        <tr>
            <th>Status Persetujuan</th>
            <td>{{ ucfirst($plan->approval_status) }}</td>
        </tr>
    </table>

    <table class="signature">
        <tr>
            <th style="text-align: center">Authorized</th>
        </tr>
        <tr>
            <td class="signature-space">
                @if ($plan->approval_status === \App\Models\PurchasePlan::APPROVAL_STATUS_APPROVED && filled($plan->president_director_signature))
                    <img class="signature-image" src="{{ $plan->president_director_signature }}" alt="Authorized signature">
                @endif
            </td>
        </tr>
        <tr>
            <td style="text-align: center">
                {{ $plan->presidentDirectorSignedBy?->name ?: '-' }}<br>
                {{ $companyName }}
            </td>
        </tr>
        <tr>
            <td style="text-align: center">
                {{ $plan->president_director_signed_at?->format('d-m-Y H:i:s') ?: '-' }}
            </td>
        </tr>
    </table>
</body>
</html>
