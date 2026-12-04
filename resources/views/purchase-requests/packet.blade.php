<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Dokumen Permintaan Pembelian</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18px;
        }

        body {
            margin: 0;
        }

    </style>
</head>
<body>
    @include('purchase-requests.form-sheet', [
        'purchaseRequest' => $purchaseRequest,
        'signatures' => $signatures,
        'logoDataUri' => $logoDataUri,
        'renderForPdf' => true,
    ])
</body>
</html>
