<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in - TataKas</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css"> --}}
    <link href="{{ asset('css/remixicon/remixicon.css') }}" rel="stylesheet" />
    
    <!-- PWA Meta Assets -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#ffffff">
    {{-- <meta name="apple-mobile-web-app-capable" content="yes"> --}}
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="TataKas">
    <link rel="apple-touch-icon" href="{{ asset('images/icons/icon-192x192.png') }}">
    <!-- PWA Meta Assets -->

    <!-- Driver.js Assets (CSS & JS via CDN) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css"/>
    <script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
    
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
<body class="bg-[#F7F2EB] min-h-screen flex items-center justify-center p-4 font-sans">

    <!-- Container Utama: Diturunkan lebar max-nya dari max-w-5xl ke max-w-4xl -->
    <div  class="w-full max-w-4xl bg-white rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-12 min-h-[500px]">
        
        <!-- Sisi Kiri: Mengambil 7 Kolom (L Lebih Luas) -->
       
        <div id="awalun" class="relative md:col-span-7 flex flex-col items-center justify-center p-8 text-white overflow-hidden ">
            
            
            <!-- Background Image dengan bg-contain (gambar utuh 100% tanpa terpotong) -->
            <div class="absolute inset-0 bg-no-repeat bg-center bg-cover" 
                style="background-image: url('{{ asset('images/ftcopy2.webp') }}'); background-position: center center;">
            </div>

            <!-- Overlay Tosca Transparan -->
            {{-- <div class="absolute inset-0 bg-emerald-700/80 mix-blend-multiply"></div> --}}

            <!-- Konten Sisi Kiri -->
            <div class="relative z-10 flex flex-col items-start">
                <!-- Logo -->
                
                <div class="flex items-center justify-center gap-3">
                        <img src="{{ asset('images/tatakas.png') }}" alt="TATAKAS Logo" class="h-6  object-contain">                    
                </div>
                
                
                <p class="font-light text-emerald-100 mb-10">Toko tertata, usaha makin lancar</p>

                <p class=" text-slate-200  font-light">Mengelola POS, Stock, dan Akuntansi secara praktis, akurat dan terintegrasi.!</p>
                
            </div>
        </div>

        <!-- Sisi Kanan-->
        <div class="md:col-span-5 p-6 md:p-8 flex flex-col justify-between bg-white relative" >
            
            <!-- Header Kanan -->
            <div class="text-right" >
                <a href="#" class="text-[11px] text-slate-400 hover:text-emerald-600 transition">Create a new Account</a>
            </div>

            <!-- Form Container -->
            <div class="my-auto w-full max-w-[280px] mx-auto">
                <h2 class="text-2xl font-bold text-slate-800 text-center mb-6">Log in</h2>

                {{-- ALERT PESAN ERROR LOGIN JIKA SALAH PASSWORD / USERNAME TIDAK DITEMUKAN --}}
                @if ($errors->any())
                    <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 text-xs flex items-start gap-2 shadow-sm">
                        <i class="ri-error-warning-line text-sm mt-0.5 flex-shrink-0"></i>
                        <div>
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif
                
                <form method="POST" action="{{ route('login') }}" class="space-y-3.5">
                    @csrf
                    
                    <!-- Input Username -->
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                            <i class="ri-user-3-line text-base"></i>
                        </span>
                        <input type="text" name="name" autocomplete="username" value="{{ old('name') }}" required autofocus placeholder="Username" 
                            class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:outline-none focus:border-emerald-500 focus:bg-white transition">
                    </div>

                    <!-- Input Password -->
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                            <i class="ri-lock-2-line text-base"></i>
                        </span>
                        <input id="password-input" type="password" name="password" autocomplete="current-password" required placeholder="Password" 
                            class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:outline-none focus:border-emerald-500 focus:bg-white transition">
                    </div>

                    <!-- Checkbox Show Password & Forgot Password -->
                    <div class="flex items-center justify-between text-[11px] text-slate-500 pt-0.5">
                        <label class="flex items-center cursor-pointer select-none">
                            <input type="checkbox" id="toggle-password" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 mr-1.5 w-3.5 h-3.5">
                            Show my Password
                        </label>
                        <a href="#" class="hover:underline text-slate-400">Forgot Password ?</a>
                    </div>

                    <!-- Tombol Login -->
                    <div class="pt-2">
                        <button type="submit" class="w-full bg-emerald-500 hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-lg shadow-md shadow-emerald-500/20 text-xs transition active:scale-[0.99]">
                            Log in
                        </button>
                    </div>
                </form>

                <!-- Separator -->
                <div class="relative my-6 text-center">
                    <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200"></div></div>
                    <span class="relative bg-white px-2.5 text-[10px] text-slate-400 uppercase tracking-wider">Or with</span>
                </div>

                <!-- Social Login Buttons -->
                <div class="flex justify-center space-x-3">
                    <button type="button" class="w-8 h-8 rounded-full bg-red-600 text-white flex items-center justify-center text-sm shadow hover:opacity-90 transition">
                        <i class="ri-google-fill"></i>
                    </button>
                    <button type="button" class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-sm shadow hover:opacity-90 transition">
                        <i class="ri-facebook-fill"></i>
                    </button>
                    <button type="button" class="w-8 h-8 rounded-full bg-sky-400 text-white flex items-center justify-center text-sm shadow hover:opacity-90 transition">
                        <i class="ri-twitter-fill"></i>
                    </button>
                </div>
            </div>

            <div class="text-center text-[10px] text-slate-300 mt-4">
                &copy; {{ date('Y') }} TataKas. All rights reserved.
            </div>
        </div>

    </div>

    <!-- Script Toggle Show Password -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const passwordInput = document.getElementById('password-input');
            const togglePassword = document.getElementById('toggle-password');

            togglePassword.addEventListener('change', function () {
                passwordInput.type = this.checked ? 'text' : 'password';
            });



            // 2. Inisialisasi Driver.js
            if (typeof window.driver !== 'undefined') {
                const driverObj = window.driver.js.driver({
                    showProgress: true,
                    allowClose: true,
                    overlayColor: 'rgba(0, 0, 0, 0.75)',
                    nextBtnText: 'Lanjut &rarr;',
                    prevBtnText: '&larr; Kembali',
                    doneBtnText: 'Selesai',
                    steps: [
                        { 
                            element: '#awalun',
                            popover: { 
                                title: 'Selamat Datang di TataKas! ', 
                                description: 'Ini adalah halaman log in aplikasi TataKas. Mari kami pandu sebentar untuk mengenal bagian-bagian utamanya.', 
                                side: "center", 
                                align: 'start' 
                            } 
                        },
                        { 
                            element: 'img[alt="TATAKAS Logo"]',
                            popover: { 
                                title: 'Aplikasi TataKas POS', 
                                description: 'TataKas membantu mengelola sistem Kasir (POS), stok barang, hingga akuntansi tokomu secara terintegrasi.', 
                                side: "bottom", 
                                align: 'start' 
                            } 
                        },
                        { 
                            element: 'input[name="name"]',
                            popover: { 
                                title: 'Input Username', 
                                description: 'Masukkan nama pengguna akun tokomu yang sudah didaftarkan di sini.', 
                                side: "top", 
                                align: 'start' 
                            } 
                        },
                        { 
                            element: '#password-input',
                            popover: { 
                                title: 'Input Password', 
                                description: 'Masukkan kata sandi akunmu. Kamu bisa menggunakan centang di bawahnya untuk melihat teks password jika ragu.', 
                                side: "top", 
                                align: 'start' 
                            } 
                        },
                        { 
                            element: 'button[type="submit"]',
                            popover: { 
                                title: 'Tombol Masuk', 
                                description: 'Setelah semua data terisi dengan benar, klik tombol ini untuk langsung masuk ke sistem dashboard TataKas.', 
                                side: "bottom", 
                                align: 'start' 
                            } 
                        }
                    ]
                });

                window.jalankanTour = () => {
                    driverObj.drive();
                };

                // Jalankan otomatis sekali untuk user baru
                const hasSeenTour = localStorage.getItem('tatakas_login_tour_seen');
                if (!hasSeenTour) {
                    setTimeout(() => {
                        window.jalankanTour();
                        localStorage.setItem('tatakas_login_tour_seen', 'true');
                    }, 600);
                }

                // Pasang Style Keyframe Animasi Berdenyut Oranye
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

                // Tombol Bantuan "?" Melayang Oranye & Animasi Denyut
                const btn = document.createElement('button');
                btn.innerHTML = '?';
                btn.title = 'Panduan Login';
                Object.assign(btn.style, {
                    position: 'fixed',
                    bottom: '24px',
                    right: '24px',
                    width: '42px',
                    height: '42px',
                    backgroundColor: '#f97316', // Warna Orange khas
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

                btn.onmouseenter = () => {
                    btn.style.backgroundColor = '#ea580c';
                    btn.style.transform = 'scale(1.12)';
                };
                btn.onmouseleave = () => {
                    btn.style.backgroundColor = '#f97316';
                    btn.style.transform = 'scale(1)';
                };

                btn.onclick = window.jalankanTour;
                document.body.appendChild(btn);
            }

            
        });
    </script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then((reg) => console.log('PWA Login Active:', reg.scope))
                    .catch((err) => console.error('PWA Login Failed:', err));
            });
        }
    </script>

</body>
</html>