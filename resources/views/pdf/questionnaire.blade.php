{{-- resources/views/pdf/questionnaire.blade.php --}}
@extends('pdf.layouts.base', ['title' => $questionnaire_name ?? 'PDF Questionnaire'])

@section('body')
    {{-- Hero + Title banner (di luar page agar full-bleed stabil) --}}
    {{-- @include('pdf.partials.hero') --}}
    @include('pdf.partials.title-banner')

    {{-- Halaman 1 --}}
    @include('pdf.pages.page-1')

    {{-- Halaman 2 --}}
    @include('pdf.pages.page-2')

    {{-- (Opsional) Halaman T&C tambahan — kalau perlu tampilkan pakai includeWhen --}}
    {{-- @includeWhen(!empty($show_tnc), 'pdf.pages.tnc') --}}
@endsection
