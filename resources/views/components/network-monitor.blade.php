{{-- ✅ Styles tambahan --}}
<style>
    [x-cloak] {
        display: none !important;
    }

    .network-banner-offline {
        background-color: #dc2626 !important;
        color: #fff !important;
    }

    /* merah */
    .network-banner-online {
        background-color: #16a34a !important;
        color: #ffffff !important;
    }

    /* hijau */
</style>

<div x-data="networkMonitor()" x-init="init()" @online.window="setOnline(true)" @offline.window="setOnline(false)"
    class="isolate z-[9999]" x-cloak>

    <!-- Wrapper center -->
    <div class="fixed inset-x-0 top-4 flex flex-col items-center gap-3 z-[9999] pointer-events-none">

        <!-- 🔴 Offline -->
        <div x-show="!isOnline" x-transition
            class="pointer-events-auto w-[min(90vw,42rem)]
                text-white shadow-xl rounded-lg ring-1 ring-black/10
                bg-red-600 dark:bg-red-700 network-banner-offline">
            <div class="px-4 py-3 flex items-start gap-3">
                <svg class="h-5 w-5 shrink-0 mt-0.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v4m0 4h.01M10.29 3.86l-8.2 14.2A2 2 0 0 0 3.8 21h16.4a2 2 0 0 0 1.71-2.94l-8.2-14.2a2 2 0 0 0-3.42 0z" />
                </svg>
                <div class="text-sm leading-5">
                    <div class="font-semibold">Koneksi internet terputus</div>
                    <div class="opacity-90">Cek jaringan Anda. Sistem akan mencoba ulang otomatis…</div>
                </div>
                <button @click="hardRefresh()"
                    class="ml-auto text-white underline font-semibold text-sm hover:text-white/90">
                    Muat ulang
                </button>
            </div>
        </div>

        <!-- 🟢 Kembali online -->
        <div x-show="onlineBack" x-transition
            class="pointer-events-auto w-[min(90vw,42rem)]
                text-white shadow-xl rounded-lg ring-1 ring-black/10
                bg-green-600 dark:bg-green-700 network-banner-online">
            <div class="px-4 py-3 flex items-start gap-3">
                <svg class="h-5 w-5 shrink-0 mt-0.5 text-white" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <div class="text-sm leading-5">
                    <div class="font-semibold">Anda sudah online lagi 🎉</div>
                    <div class="opacity-90">Koneksi stabil, silakan lanjutkan aktivitas Anda.</div>

                </div>
                <button @click="onlineBack=false" class="ml-auto text-white/90 hover:text-white text-sm underline">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function networkMonitor() {
        return {
            // status
            isOnline: navigator.onLine,

            // toast flags
            onlineBack: false,

            // timers
            onlineTimer: null,

            // kontrol toast "online lagi"
            shouldShowOnlineToast: false,

            init() {
                window.addEventListener('focus', () => this.checkOnline());
                this.checkOnline();
            },

            async setOnline(val) {
                const wasOffline = !this.isOnline && val === true;
                this.isOnline = val;

                if (val && wasOffline) {
                    this.showOnlineToast();
                }
            },

            checkOnline() {
                if (navigator.onLine) {
                    if (!this.isOnline) {
                        this.isOnline = true;
                        this.showOnlineToast();
                    }
                } else {
                    this.isOnline = false;
                }
            },

            showOnlineToast() {
                clearTimeout(this.onlineTimer);
                this.onlineBack = true;
                this.onlineTimer = setTimeout(() => (this.onlineBack = false), 2000);
            },

            hardRefresh() {
                window.location.reload();
            },
        }
    }
</script>
