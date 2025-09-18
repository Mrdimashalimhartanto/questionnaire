@extends('pdf.layouts.base')


@section('title', 'PDF Questionnaire')


@section('body')
    {{-- Optional hero (full bleed) --}}
    <div class="page-full">
        <img class="full-width" src="{{ public_path('assets/images/banner-questionnaire.png') }}" alt="Hero Banner">
    </div>


    {{-- Title banner --}}
    <div class="banner-wrapper">
        <img class="full-width" src="{{ public_path('assets/images/banner_title_questionnaire.png') }}" alt="Title Banner">
    </div>


    {{-- === PAGE 1 === --}}
    @include('pdf.partials.page-1', ['answers' => $answers])


    {{-- === PAGE 2 === --}}
    @include('pdf.partials.page-2')
@endsection
