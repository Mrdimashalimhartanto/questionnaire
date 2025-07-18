<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Hasil Pengisian Questionnaire</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            color: #333;
        }

        .header,
        .footer {
            width: 100%;
            margin-bottom: 20px;
        }

        .logo {
            float: left;
            width: 50%;
        }

        .info {
            float: right;
            width: 50%;
            text-align: right;
        }

        .clear {
            clear: both;
        }

        .title {
            text-align: center;
            margin-top: 30px;
            margin-bottom: 10px;
        }

        .meta {
            margin-top: 20px;
            margin-bottom: 20px;
        }

        .answers-table {
            width: 100%;
            border-collapse: collapse;
        }

        .answers-table th,
        .answers-table td {
            border: 1px solid #ccc;
            padding: 8px;
            vertical-align: top;
        }

        .answers-table th {
            background-color: #f5f5f5;
        }

        .footer {
            text-align: center;
            margin-top: 40px;
            font-size: 11px;
            color: #777;
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="logo">
            <img src="{{ public_path('images/logo.png') }}" alt="Logo" width="150">
        </div>
        <div class="info">
            <strong>QNR ID:</strong> {{ $qnr_id }}<br>
            <strong>Tanggal Submit:</strong> {{ $formatted_date }}
        </div>
        <div class="clear"></div>
    </div>

    <div class="title">
        <h2>{{ $questionnaire_name }}</h2>
        <p>{{ $questionnaire_description }}</p>
    </div>

    <div class="meta">
        <strong>Jawaban Questionnaire:</strong>
    </div>

    <table class="answers-table">
        <thead>
            <tr>
                <th style="width: 5%">No</th>
                <th style="width: 45%">Pertanyaan</th>
                <th style="width: 50%">Jawaban</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($answers as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item['question_text'] ?? '-' }}</td>
                    <td>
                        @if (is_array($item['answer']))
                            {{ implode(', ', $item['answer']) }}
                        @else
                            {{ $item['answer'] ?? '-' }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        &copy; {{ date('Y') }} - Sistem Questionnaire. Terima kasih telah mengisi questionnaire ini.
    </div>

</body>

</html>
