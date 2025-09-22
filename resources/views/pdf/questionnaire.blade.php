{{-- resources/views/pdf/questionnaire.blade.php --}}
@extends('pdf.layouts.base', ['title' => $questionnaire_name ?? 'PDF Questionnaire'])

@section('body')
    {{-- ===== Title Banner Header ===== --}}
    @include('pdf.partials.title-banner', [
        'title' => 'Form Pengisian Questionnaire',
        'subtitle' => 'Asuransi Ciputra Indonesia',
        // 'logoPath' => public_path('assets/images/ciputra-life.png'), // opsional override
    ])

    {{-- Spacer sekali supaya konten tidak ketutup header --}}
    <div class="pdf-header-spacer"></div>

    {{-- ===== Halaman 1 ===== --}}
    @include('pdf.pages.page-1')

    {{-- ===== Halaman 2 ===== --}}
    @include('pdf.pages.page-2')

    {{-- (Opsional) Halaman T&C tambahan — kalau perlu tampilkan pakai includeWhen --}}
    {{-- @includeWhen(!empty($show_tnc), 'pdf.pages.tnc') --}}
@endsection
