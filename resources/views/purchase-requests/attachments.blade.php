<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Lampiran Permintaan Pembelian</title>
    <style>
        @page {
            size: 595.28pt 935.43pt;
            margin: 18pt;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        .attachment-sheet {
            width: 100%;
            height: 895pt;
        }

        .attachment-grid {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }

        .attachment-grid td {
            width: 50%;
            padding: 4pt;
            vertical-align: top;
        }

        .attachment-card {
            box-sizing: border-box;
            padding: 6pt;
            border: 1pt solid #e5e7eb;
            border-radius: 8pt;
        }

        .attachment-image-frame {
            width: 100%;
            height: 255pt;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 6pt;
            background: #f9fafb;
        }

        .attachment-image-frame td {
            width: 100%;
            height: 255pt;
            padding: 0;
            text-align: center;
            vertical-align: middle;
        }

        img {
            display: block;
            width: 100%;
            height: auto;
            max-height: 255pt;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <div class="attachment-sheet">
        <table class="attachment-grid">
            @foreach (array_chunk($attachmentPage, 2) as $attachmentRow)
                <tr>
                    @foreach ($attachmentRow as $attachment)
                        <td>
                            <div class="attachment-card">
                                <table class="attachment-image-frame">
                                    <tr>
                                        <td>
                                            <img src="{{ $attachment['data_uri'] }}" alt="Lampiran">
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </td>
                    @endforeach
                    @if (count($attachmentRow) === 1)
                        <td></td>
                    @endif
                </tr>
            @endforeach
        </table>
    </div>
</body>
</html>
