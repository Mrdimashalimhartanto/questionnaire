<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #333;
            font-size: 14px;
            margin: 0;
            padding: 0;
        }

        header,
        footer {
            position: fixed;
            left: 0;
            right: 0;
            width: 100%;
        }

        header {
            top: 0;
            height: 80px;
        }

        footer {
            bottom: 0;
            height: 60px;
        }

        .page {
            padding: 100px 50px 80px 50px;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            margin-top: 30px;
        }

        table {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
        }

        td {
            vertical-align: top;
            padding: 4px;
        }

        .question {
            font-weight: bold;
        }

        .answer {
            margin-top: 4px;
        }

        .yes-no {
            margin-top: 8px;
        }

        .yes-no img {
            vertical-align: middle;
            margin-right: 5px;
        }

        .checkbox-image {
            width: 16px;
        }
    </style>
</head>

<body>
    {{-- Header --}}
    <header>
        <img src="{{ asset('assets/images/target-dana/header-image.png') }}" width="100%">
    </header>

    {{-- Footer --}}
    <footer>
        <img src="{{ asset('assets/images/target-dana/footer-image-page-1.png') }}" width="100%">
    </footer>

    {{-- Content --}}
    <div class="page">
        {{-- Basic Info --}}
        <table>
            <tr>
                <td style="width: 40%;">Nama Pemegang Polis</td>
                <td style="width: 5%;">:</td>
                <td>{{ $data['questionnaire_name'] ?? '-' }}</td>
            </tr>
            <tr>
                <td>Nama Tertanggung</td>
                <td>:</td>
                <td>{{ $data['questionnaire_description'] ?? '-' }}</td>
            </tr>
            <tr>
                <td>Nomor QNR</td>
                <td>:</td>
                <td>{{ $data['qnr_id'] ?? '-' }}</td>
            </tr>
        </table>

        {{-- Section Answers --}}
        <div class="section-title">Jawaban Questionnaire</div>

        @if(!empty($data['answers']) && is_array($data['answers']))
            <table>
                @foreach($data['answers'] as $index => $answer)
                    <tr>
                        <td style="width: 5%;">{{ $index + 1 }}.</td>
                        <td style="width: 95%;">
                            <div class="question">
                                {{ $answer['question'] ?? '-' }}
                            </div>
                            <div class="answer">
                                @if(is_array($answer['answer']))
                                    {{-- Multiple Choice --}}
                                    <ul>
                                        @foreach($answer['answer'] as $a)
                                            <li>{{ $a }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    {{-- Single Answer --}}
                                    {{ $answer['answer'] ?? '-' }}
                                @endif
                            </div>

                            {{-- Optional Yes/No visual --}}
                            @if(isset($answer['answer']) && in_array(strtolower($answer['answer']), ['ya', 'tidak']))
                                <div class="yes-no">
                                    <img src="{{ asset('assets/images/target-dana/' . (strtolower($answer['answer']) === 'ya' ? 'tick.png' : 'check-box-empty.png')) }}"
                                        class="checkbox-image">
                                    <span>{{ ucfirst($answer['answer']) }}</span>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @else
            <p>Tidak ada data jawaban.</p>
        @endif

        {{-- Statement --}}
        <div style="margin-top: 30px;">
            <p>
                Dengan ini saya menyatakan bahwa saya telah membaca dan memahami semua pertanyaan di atas serta
                menjawabnya dengan jujur dan sebenar-benarnya. Apabila ditemukan ketidaksesuaian, maka pihak perusahaan
                berhak mengambil tindakan sesuai ketentuan yang berlaku.
            </p>
            <div style="margin-top: 20px;">
                <img src="{{ asset('assets/images/target-dana/check-approve.png') }}" width="18px">
                <strong>Setuju</strong>
            </div>
        </div>
    </div>
</body>

</html>