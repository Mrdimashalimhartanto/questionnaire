@extends('pdf.layouts.base')

@section('title', 'PDF Questionnaire')

@section('body')
    <div class="page-full">
        <img class="full-width" src="{{ public_path('assets/images/banner-questionnaire.png') }}" alt="Hero Banner">
    </div>

    <div class="banner-wrapper">
        <img class="full-width" src="{{ public_path('assets/images/banner_title_questionnaire.png') }}" alt="Title Banner">
    </div>

    @include('pdf.partials.page-1', ['answers' => $answers])
    @include('pdf.partials.page-2')
@endsection
