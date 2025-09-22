{{-- resources/views/pdf/pages/tnc.blade.php --}}
<div class="page page-2">
    <div class="content-foreground">
        <div class="container">
            {{-- isi TnC kamu di sini, bisa pakai list/paragraph sesuai kebutuhan --}}
            @yield('tnc_content')
        </div>
    </div>
    @include('pdf.partials.footerbar')
</div>
