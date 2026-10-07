<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TataKas')</title>
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">

    <!-- PWA Meta Assets -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#ffffff">
    {{-- <meta name="apple-mobile-web-app-capable" content="yes"> --}}
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="TataKas">
    <link rel="apple-touch-icon" href="{{ asset('images/icons/icon-192x192.png') }}">
    <!-- PWA Meta Assets end-->

    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">


    {{-- <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&display=swap" rel="stylesheet"> --}}
    
    <!-- Remixicon atau FontAwesome untuk Icon -->
    {{-- <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet"/> --}}
    <link href="{{ asset('css/remixicon/remixicon.css') }}" rel="stylesheet" />
    <link href="{{ asset('css/sidebar.css') }}" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>

    <!-- Driver.js Assets (CSS & JS via CDN) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css"/>

    <style>
    /* 1. Tombol 'Lanjut' dan 'Paham' (Warna Emerald / Hijau Khas TataKas) */
    .driver-popover .driver-popover-next-btn,
    .driver-popover .driver-popover-done-btn {
        background-color: #10b981 !important; /* Emerald 500 */
        color: #ffffff !important;
        border: none !important;
        text-shadow: none !important;
        font-weight: 600 !important;
        font-size: 12px !important;
        padding: 6px 14px !important;
        border-radius: 8px !important;
        transition: background-color 0.2s ease !important;
    }

    .driver-popover .driver-popover-next-btn:hover,
    .driver-popover .driver-popover-done-btn:hover {
        background-color: #059669 !important; /* Emerald 600 saat kursor hover */
    }

    /* 2. Tombol 'Kembali' (Warna Slate Abu-abu Halus) */
    .driver-popover .driver-popover-prev-btn {
        background-color: #f1f5f9 !important; /* Slate 100 */
        color: #475569 !important;            /* Slate 600 */
        border: 1px solid #cbd5e1 !important; /* Slate 300 */
        font-weight: 600 !important;
        font-size: 12px !important;
        padding: 6px 14px !important;
        border-radius: 8px !important;
        transition: all 0.2s ease !important;
    }

    .driver-popover .driver-popover-prev-btn:hover {
        background-color: #e2e8f0 !important;
        color: #1e293b !important;
    }

    /* 3. Popover Card & Judul agar lebih membulat dan modern */
    .driver-popover {
        border-radius: 16px !important;
        padding: 16px !important;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15) !important;
    }

    .driver-popover-title {
        font-weight: 700 !important;
        color: #1e293b !important;
        font-size: 15px !important;
    }

    .driver-popover-description {
        color: #64748b !important;
        font-size: 13px !important;
        line-height: 1.5 !important;
    }
</style>
      
   
</head>
<body class="bg-slate-50 text-slate-900 antialiased" x-data="{ sidebarOpen: true }">
    <div class="flex h-screen overflow-hidden">
        {{-- Sidebar --}}
        @include('layouts.partials.sidebar')

        {{-- Content Area --}}
        <div class="flex-1 flex flex-col min-w-0 transition-all duration-300 ease-in-out h-screen overflow-hidden">
            
            {{-- Header / Topbar --}}
            @include('layouts.partials.topbar')

            {{-- Main Scrollable Content --}}
            <main class="flex-1 overflow-y-auto bg-slate-50/50">
                <div class="p-6 md:p-8 pb-24">
                    <!-- Bungkus konten utama dalam card transparan halus -->
                    <div class="animate-fade-in">
                        @yield('content')
                    </div>
                </div>
            </main>

            <footer class="h-10 bg-white border-t border-slate-200 flex items-center justify-between px-6 text-xs text-slate-500 z-30 select-none">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 inline-block animate-pulse"></span>
                    <span>TataKas.com</span>
                </div>
                <div class="hidden md:flex items-center gap-4 text-slate-400">
                    <span>Kasir: <strong class="text-slate-700">{{ Auth::user()->name }}</strong></span>
                    <span>•</span>
                    <span>Modul: <strong class="text-indigo-600 font-medium">TataKas v.1.0</strong></span>
                </div>
                <div>@2026 Powered by <strong class="text-slate-700">Zezdev</strong>Style</div>
            </footer>
        </div>
    </div>

    
    <script>
    const menus = ['kasir', 'layanan', 'master', 'inventory', 'laporan', 'system', 'akunting', 'transaksi'];

    function toggleMenu(name){
        menus.forEach(function(item){
            const menu = document.getElementById('menu-'+item);
            const icon = document.getElementById('icon-'+item);
            
            if (menu && icon) { 
                if (item === name) {
                    if (menu.classList.contains('open')) {
                        menu.classList.remove('open');
                        icon.classList.remove('rotate');
                        localStorage.removeItem('activeMenu');
                    } else {
                        menu.classList.add('open');
                        icon.classList.add('rotate');
                        localStorage.setItem('activeMenu', item);
                    }
                } else {
                    // Otomatis menutup menu lain yang tidak diklik
                    menu.classList.remove('open');
                    icon.classList.remove('rotate');
                }
            }
        });
    }

    // PEMBASMI ERROR RELOAD: Deteksi gabungan URL Aktif + LocalStorage
    document.addEventListener('DOMContentLoaded', function(){
        let active = localStorage.getItem('activeMenu');
        let openedByUrl = false;

        // Langkah 1: Cek berdasarkan URL aktif saat ini (Pendekatan POS Minimarket)
        const menuButtons = document.querySelectorAll('button[data-url-active="true"]');
        if (menuButtons.length > 0) {
            menuButtons.forEach(button => {
                const menuName = button.getAttribute('data-menu-name');
                if (menuName) {
                    document.getElementById('menu-' + menuName)?.classList.add('open');
                    document.getElementById('icon-' + menuName)?.classList.add('rotate');
                    localStorage.setItem('activeMenu', menuName); // Perbarui storage agar sinkron
                    openedByUrl = true;
                }
            });
        }

        // Langkah 2: Jika URL tidak spesifik (misal di halaman luar), gunakan cadangan LocalStorage
        if (!openedByUrl && active) {
            document.getElementById('menu-' + active)?.classList.add('open');
            document.getElementById('icon-' + active)?.classList.add('rotate');
        }
    });
    </script>

    <!-- Registrasi Service Worker PWA -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then((reg) => console.log('PWA Service Worker Aktif:', reg.scope))
                    .catch((err) => console.error('PWA Gagal:', err));
            });
        }
    </script>

    <!-- Driver.js Script (Global) -->
    <script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
    <!-- Slot Khusus Script Halaman Anak -->
    @stack('scripts')

    <!-- Runner Tour Global -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Cek apakah halaman ini mendefinisikan langkah tour
        if (typeof window.driver === 'undefined' || !window.pageTourSteps || !window.pageTourSteps.length) {
            return;
        }

        // 1. Inisialisasi Driver.js Global
        const driverGlobal = window.driver.js.driver({
            showProgress: true,
            allowClose: true,
            overlayColor: 'rgba(0, 0, 0, 0.75)',
            nextBtnText: 'Lanjut &rarr;',
            prevBtnText: '&larr; Kembali',
            doneBtnText: 'Paham',
            steps: window.pageTourSteps
        });

        window.jalankanTourHalaman = () => {
            driverGlobal.drive();
        };

        // 2. Jalankan otomatis jika user belum pernah melihat tour halaman ini
        const storageKey = window.pageTourKey || ('tatakas_tour_' + window.location.pathname.replace(/\//g, '_'));
        if (!localStorage.getItem(storageKey)) {
            setTimeout(() => {
                window.jalankanTourHalaman();
                localStorage.setItem(storageKey, 'true');
            }, 600);
        }

        // 3. Pasang Animasi CSS Tombol Sekali Saja
        if (!document.getElementById('pulse-tour-style')) {
            const style = document.createElement('style');
            style.id = 'pulse-tour-style';
            style.innerHTML = `
                @keyframes pulseOrange {
                    0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(249, 115, 22, 0.6); }
                    70% { transform: scale(1.06); box-shadow: 0 0 0 12px rgba(249, 115, 22, 0); }
                    100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(249, 115, 22, 0); }
                }
            `;
            document.head.appendChild(style);
        }

        // 4. Buat Tombol Bantuan "?" Oranye Melayang
        const btnHelp = document.createElement('button');
        btnHelp.innerHTML = '?';
        btnHelp.title = 'Panduan Halaman';
        Object.assign(btnHelp.style, {
            position: 'fixed',
            bottom: '30px',
            right: '24px',
            width: '42px',
            height: '42px',
            backgroundColor: '#f97316',
            color: '#ffffff',
            border: 'none',
            borderRadius: '50%',
            cursor: 'pointer',
            fontSize: '18px',
            fontWeight: 'bold',
            zIndex: '9999',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            boxShadow: '0 4px 14px rgba(249, 115, 22, 0.45)',
            transition: 'all 0.25s ease-in-out',
            animation: 'pulseOrange 2s infinite'
        });

        btnHelp.onmouseenter = () => {
            btnHelp.style.backgroundColor = '#ea580c';
            btnHelp.style.transform = 'scale(1.12)';
        };
        btnHelp.onmouseleave = () => {
            btnHelp.style.backgroundColor = '#f97316';
            btnHelp.style.transform = 'scale(1)';
        };

        btnHelp.onclick = window.jalankanTourHalaman;
        document.body.appendChild(btnHelp);
    });
    </script>
</body>
</html>