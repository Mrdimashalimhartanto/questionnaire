{{-- resources/views/pdf/questionnaire.blade.php --}}
@extends('pdf.layouts.base')

@section('title', $title ?? 'Questionnaire')

@section('content')
    <h2 class="question-title">{{ $heading ?? 'Pernyataan & Ketentuan' }}</h2>

    {{-- Helpers umum untuk semua partial --}}
    @include('pdf.partials.helpers')

    @foreach ($answers as $index => $item)
        @php
            $type = (string) ($item['type'] ?? '');
            $answer = $item['answer'] ?? '';
        @endphp

        <div class="question no-page-break">
            <p><strong>{{ $index + 1 }}.</strong> {{ $item['question'] ?? '-' }}</p>

            @switch($type)
                @case('1')
                    @include('pdf.types.type_1', compact('item', 'answer'))
                @break

                @case('2')
                    @include('pdf.types.type_2', compact('item', 'answer'))
                @break

                @case('3')
                    @include('pdf.types.type_3', [
                        'item' => $item,
                        'answer' => $answer,
                        'toArray' => $toArray,
                        'norm' => $norm,
                        'aliasYN' => $aliasYN,
                    ])
                @break

                @case('4')
                    @include('pdf.types.type_4', compact('item', 'answer'))
                @break

                @case('5')
                    @include('pdf.types.type_5', [
                        'item' => $item,
                        'answer' => $answer,
                        'aliasYN' => $aliasYN,
                    ])
                @break

                @case('6')
                    @include('pdf.types.type_6', [
                        'item' => $item,
                        'answer' => $answer,
                        'aliasYN' => $aliasYN,
                    ])
                @break

                @case('7')
                    @include('pdf.types.type_7', compact('item', 'answer'))
                @break

                @case('8')
                    @include('pdf.types.type_8', compact('item', 'answer'))
                @break

                @default
                    <div class="box">{{ is_scalar($answer) ? $answer : json_encode($answer, JSON_UNESCAPED_UNICODE) }}</div>
            @endswitch
        </div>
    @endforeach

    {{-- contoh pemisah halaman manual jika perlu: --}}
    {{-- <div class="page-break"></div> --}}
@endsection
