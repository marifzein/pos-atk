@extends(
    preg_match('/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino/i', request()->header('User-Agent')) 
    || preg_match('/(ipad|tablet|(android(?!.*mobile)))/i', request()->header('User-Agent')) 
    ? 'layouts.mobile-app' 
    : 'layouts.app'
)

@section('title', 'Tutup Shift Kasir')

@section('page_title', 'TUTUP SHIFT')
@section('page_subtitle', 'Finalisasi laporan harian')

@section('content')
<div class="max-w-2xl mx-auto p-0 md:p-8 md:px-4 pb-24">

    <!-- Header -->
    <div class="mb-8 border-b border-slate-200 pb-5 hidden md:block">
        <h1 class="text-3xl font-bold text-slate-800">Finalisasi & Tutup Shift</h1>
        <p class="text-sm text-slate-500 mt-1">Hitung dan masukkan total uang fisik di laci kasir secara teliti sebelum menutup sesi kerja.</p>
    </div>

    <div class="space-y-6">

        @php
            $isOverdue = \Carbon\Carbon::parse($activeShift->opened_at)->toDateString() < \Carbon\Carbon::today()->toDateString();
            $diffDays = \Carbon\Carbon::parse($activeShift->opened_at)->startOfDay()->diffInDays(\Carbon\Carbon::today());
        @endphp

        <!-- ⚠️ Banner Peringatan Shift Tertinggal / Berganti Hari -->
        @if($isOverdue)
            <div id="banner-overdue" class="bg-amber-200 text-amber-950 rounded-xl shadow-md p-5 border-2 border-amber-600 ">
                <div class="flex items-start gap-3.5">
                    <div class="w-12 h-12 p-2 border border-2 border-amber-600/60 rounded-full ">
                        <i class="ri-alarm-warning-fill text-2xl text-red-700 leading-none flex items-center justify-center animate-pulse"></i>
                    </div>
                    <div>
                        <h4 class="text-base font-extrabold uppercase tracking-wide">Peringatan: Shift Belum Ditutup!</h4>
                        <p class="text-sm mt-1 text-amber-950 leading-relaxed">
                            Anda belum menutup shift di tanggal 
                            <strong class="text-amber-700 underline font-black">{{ \Carbon\Carbon::parse($activeShift->opened_at)->translatedFormat('d F Y') }}</strong> 
                            ({{ $diffDays }} hari yang lalu). <br>Silakan tanya manager toko bila lupa jumlah uang yang kemarin Anda setor.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        
        <!-- Info Sesi Shift -->
        <div class="bg-white rounded-xl shadow-xs border border-slate-100 p-5 md:p-6">
            <h3 class="text-sm md:text-base font-semibold text-slate-700 mb-4 flex items-center gap-2">
                <i class="ri-file-text-line text-lg text-green-600 font-normal"></i> Informasi Sesi Shift
            </h3>
            <div class="grid grid-cols-2 gap-x-3 gap-y-3 text-xs md:text-sm">
                <div>
                    <span class="text-slate-400 block">Operator Kasir</span>
                    <span class="text-slate-700 font-semibold text-base">{{ auth()->user()->name }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block">Waktu Mulai (Opened At)</span>
                    {{-- <span class="text-slate-700 font-semibold text-base">{{ $activeShift->opened_at->format('d M Y - H:i') }}</span> --}}
                    <span class="text-slate-700 font-semibold text-base {{ $isOverdue ? 'text-amber-600 font-bold' : '' }}">
                        {{ $activeShift->opened_at->format('d M Y - H:i') }}
                        @if($isOverdue)
                            <span class="block text-xs font-normal text-rose-500">({{ $diffDays }} hari lalu)</span>
                        @endif
                    </span>
                </div>
            </div>
        </div>

        <!-- Input Uang Fisik (Blind Closing) -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
            <h3 class="text-base font-semibold text-slate-800 mb-2 flex items-center gap-2">
                <i class="ri-safe-2-line text-lg text-green-600 font-normal"></i> Input Uang Fisik Laci
            </h3>
            <p class="text-xs text-slate-500 mb-6">Hitung seluruh uang tunai yang ada di laci kasir (termasuk modal awal + hasil penjualan) dan masukkan jumlah akhirnya di bawah ini.</p>

            <form action="{{ route('kasir.store-close') }}" method="POST" id="formCloseShift">
                @csrf
                
                <div class="mb-6">
                    <label for="ending_cash_actual" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        Total Uang Fisik Nyata (Rp)
                    </label>
                    <div class="relative rounded-xl shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <span class="text-slate-400 font-semibold text-sm">Rp</span>
                        </div>
                        <input 
                            type="number" 
                            name="ending_cash_actual" 
                            id="ending_cash_actual" 
                            class="block w-full pl-12 pr-4 py-4 border-2 border-indigo-200 rounded-xl bg-indigo-50/20 text-slate-800 font-black focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none transition text-2xl text-center"
                            placeholder="0"
                            required
                            autofocus
                        >
                    </div>
                </div>

                <!-- Tombol Submit Akhir -->
                <button 
                    type="submit" 
                    class="w-full bg-slate-800 hover:bg-slate-900 text-emerald-400 font-bold py-4 px-4 rounded-xl shadow-lg transition duration-200 text-sm uppercase tracking-wider flex items-center justify-center gap-2"
                >
                    <i class="ri-lock-2-line font-normal text-lg"></i> Kunci & Tutup Shift
                </button>
            </form>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    // 1. Kunci unik storage untuk halaman tutup shift
    window.pageTourKey = 'tatakas_close_shift_tour_seen';

    // 2. Susun langkah tour
    const steps = [];

    // Jika shift terlewat hari, sorot peringatannya terlebih dahulu
    const bannerOverdue = document.getElementById('banner-overdue');
    if (bannerOverdue) {
        steps.push({
            element: '#banner-overdue',
            popover: {
                title: 'Perhatian: Shift Terlewat!',
                description: 'Shift ini belum ditutup sejak hari sebelumnya. Pastikan nominal yang Anda masukkan sesuai dengan uang fisik yang sebenarnya disetor.',
                side: 'bottom',
                align: 'start'
            }
        });
    }

    // Langkah utama penutupan shift
    steps.push(
        {
            element: '.grid.grid-cols-2',
            popover: {
                title: 'Informasi Sesi Shift',
                description: 'Ini info kasir yang bertugas dan waktu shift mulai dibuka.',
                side: 'bottom',
                align: 'start'
            }
        },
        {
            element: '#ending_cash_actual',
            popover: {
                title: 'Hitung Uang Fisik',
                description: 'Hitung seluruh uang fisik nyata di laci kasir (modal awal + penerimaan kas) lalu ketik total akhirnya di kolom ini. Bila lupa jumlahnya bisa tanya ke Manager toko',
                side: 'top',
                align: 'start'
            }
        },
        {
            element: '#formCloseShift button[type="submit"]',
            popover: {
                title: 'Kunci & Finalisasi',
                description: 'Klik tombol ini untuk menutup sesi shift dan mencetak rekonsiliasi laporan kasir.',
                side: 'top',
                align: 'center'
            }
        }
    );

    // 3. Daftarkan ke runner global layout
    window.pageTourSteps = steps;
</script>
@endpush