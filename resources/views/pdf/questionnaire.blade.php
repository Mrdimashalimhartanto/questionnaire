{{-- resources/views/pdf/questionnaire.blade.php --}}
@php
    $schema = $schema ?? []; // daftar pertanyaan (builder lu)
    $answers = $answers ?? []; // mapping jawaban
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Questionnaire PDF' }}</title>
    <style>
        @page {
            margin: 100px 40px 80px 40px;
            /* top right bottom left */
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #111;
        }

        /* Header & Footer fixed */
        header {
            position: fixed;
            top: -80px;
            left: 0;
            right: 0;
            height: 80px;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0;
            right: 0;
            height: 60px;
        }

        .hr {
            height: 1px;
            background: #e5e7eb;
            border: 0;
            margin: 8px 0 12px;
        }

        /* Pagination */
        .page-num:after {
            content: counter(page) " / " counter(pages);
        }

        /* Titles */
        .title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .subtitle {
            font-size: 12px;
            color: #374151;
        }

        /* Sections */
        .section {
            page-break-inside: avoid;
            margin-bottom: 12px;
        }

        .q {
            margin-bottom: 6px;
        }

        .q-label {
            font-weight: bold;
            margin-bottom: 4px;
        }

        .q-value {
            margin-left: 8px;
        }

        /* Avoid breaking complex blocks */
        .avoid-break {
            page-break-inside: avoid;
        }

        /* Table-like layout for Q/A (sturdy in DOMPDF) */
        .row {
            display: block;
        }

        .row .cell-label {
            display: inline-block;
            width: 34%;
            vertical-align: top;
            font-weight: bold;
        }

        .row .cell-value {
            display: inline-block;
            width: 64%;
            vertical-align: top;
        }

        /* Small utilities */
        .muted {
            color: #6b7280;
            font-size: 10px;
        }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border: 1px solid #9ca3af;
            border-radius: 4px;
            font-size: 10px;
        }

        .img {
            max-width: 100%;
            height: auto;
        }
    </style>
</head>

<body>

    {{-- HEADER --}}
    <header class="avoid-break">
        <table width="100%">
            <tr>
                <td width="20%">
                    <img src="{{ public_path('assets/pdf/logo-ciputra.png') }}" alt="Logo" style="height:50px;">
                </td>
                <td width="80%" align="right">
                    <div class="title">{{ $company ?? 'Asuransi Ciputra Life' }}</div>
                    <div class="subtitle">Questionnaire • QNR: {{ $qnr_id ?? '-' }}</div>
                    <div class="muted">Generated at: {{ $generated_at ?? now()->format('d M Y H:i') }}</div>
                </td>
            </tr>
        </table>
        <div class="hr"></div>
    </header>

    {{-- FOOTER --}}
    <footer class="avoid-break">
        <div class="hr"></div>
        <table width="100%">
            <tr>
                <td class="muted">© {{ date('Y') }} {{ $company ?? 'Ciputra Life' }} — Confidential</td>
                <td align="right" class="muted">Halaman <span class="page-num"></span></td>
            </tr>
        </table>
    </footer>

    <main>
        {{-- HERO / SUMMARY --}}
        <div class="section avoid-break">
            <div class="row"><span class="cell-label">QNR ID</span><span
                    class="cell-value">{{ $qnr_id }}</span></div>
            <div class="row"><span class="cell-label">Nama Kuesioner</span><span
                    class="cell-value">{{ $questionnaire->questionnaire_name ?? ($questionnaire->questionnaire_name ?? '-') }}</span></div>
            <div class="row"><span class="cell-label">Deskripsi</span><span
                    class="cell-value">{{ $questionnaire->questionnaire_description ?? '-' }}</span></div>
            {{-- contoh property instance lain --}}
            @if (!empty($instance?->external_id))
                <div class="row"><span class="cell-label">External ID</span><span
                        class="cell-value">{{ $instance->external_id }}</span></div>
            @endif
        </div>

        {{-- DAFTAR PERTANYAAN --}}
        @foreach ($schema ?? [] as $idx => $item)
            @php
                $type = (int) ($item['question_type'] ?? 0);
            @endphp
            <div class="section">
                <div class="q">
                    <div class="q-label">{{ $idx + 1 . '. ' . ($item['question_desc'] ?? 'Pertanyaan') }}</div>

                    {{-- Routing ke partial sesuai type --}}
                    @switch($type)
                        @case(1)
                            {{-- TEXT --}}
                            @include('pdf._partials.types.type_text', [
                                'item' => $item,
                                'answers' => $answers,
                            ])
                        @break

                        @case(2)
                            {{-- DATE --}}
                            @include('pdf._partials.types.type_date', [
                                'item' => $item,
                                'answers' => $answers,
                            ])
                        @break

                        @case(3)
                            {{-- SINGLE CHOICE --}}
                            @include('pdf._partials.types.type_single_choice', [
                                'item' => $item,
                                'answers' => $answers,
                            ])
                        @break

                        @case(4)
                            {{-- MULTIPLE CHOICE --}}
                            @include('pdf._partials.types.type_multiple_choice', [
                                'item' => $item,
                                'answers' => $answers,
                            ])
                        @break

                        @case(5)
                            {{-- YES/NO + ADDITIONAL --}}
                            @include('pdf._partials.types.type_yesno_additional', [
                                'item' => $item,
                                'answers' => $answers,
                            ])
                        @break

                        @case(6)
                            {{-- CHILD QUESTION --}}
                            @include('pdf._partials.types.type_child_question', [
                                'item' => $item,
                                'answers' => $answers,
                            ])
                        @break

                        @case(7)
                            {{-- NESTED QUESTIONNAIRE --}}
                            @include('pdf._partials.types.type_nested_questionnaire', [
                                'item' => $item,
                                'answers' => $answers,
                            ])
                        @break

                        @case(8)
                            {{-- KTP UPLOAD --}}
                            @include('pdf._partials.types.type_ktp_upload', [
                                'item' => $item,
                                'answers' => $answers,
                            ])
                        @break

                        @default
                            <div class="q-value muted">Tipe pertanyaan tidak dikenali.</div>
                    @endswitch
                </div>
            </div>
        @endforeach

        {{-- Statement/Confirmation (opsional) --}}
        <div class="section avoid-break">
            <span class="badge">Pernyataan</span>
            <div class="q-value" style="margin-top:6px;">
                Dengan ini saya menyatakan bahwa seluruh jawaban telah diisi dengan jujur dan sesuai kondisi sebenarnya.
            </div>
        </div>
    </main>
</body>

</html>
