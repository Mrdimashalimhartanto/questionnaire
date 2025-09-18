@extends('pdf.layouts.print')

@section('title', 'Questionnaire')

@push('head')
    {{-- kalau ada CSS khusus halaman, taruh di sini --}}
@endpush

@section('body')
    {{-- Hero (opsional, satu halaman penuh) --}}
    @if (!empty($showHero))
        <div class="page">
            <img class="full-width" src="{{ public_path('assets/images/banner-questionnaire.png') }}" alt="Hero Banner">
        </div>
    @endif

    {{-- Urutan halaman --}}
    @include('pdf.pages.page-1')
    @include('pdf.pages.page-2')
    @include('pdf.pages.tnc')
@endsection
