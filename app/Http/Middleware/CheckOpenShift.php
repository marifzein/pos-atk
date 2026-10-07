<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Shift;
use Carbon\Carbon;

class CheckOpenShift
{
    public function handle_lawas(Request $request, Closure $next)
    {
        // 1. Cek apakah ada user yang sedang login (apapun role-nya)
        if (Auth::check()) {
            
            // 2. Cek apakah user yang sedang login ini punya shift yang statusnya masih 'open'
            $activeShift = Shift::where('user_id', Auth::id())
                                ->where('status', 'open')
                                ->exists();

            // 3. Kalau TIDAK ADA shift yang open, dan dia TIDAK sedang di halaman aktivasi shift
            if (!$activeShift && !$request->is('pos/open-shift*')) {
                // Tendang ke halaman input modal awal
                return redirect()->route('kasir.open-shift');
            }
        }

        return $next($request);
    }

    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();

            // 1. Ambil data shift yang masih 'open' milik kasir yang sedang login
            $openShift = Shift::where('user_id', $user->id)
                ->where('status', 'open')
                ->latest('opened_at')
                ->first();

            // 2. KASUS LUPA CLOSING: Shift masih 'open' tapi sudah berganti hari (kemarin atau sebelumnya)
            if ($openShift && Carbon::parse($openShift->opened_at)->toDateString() < Carbon::today()->toDateString()) {
                // Izinkan HANYA rute closing shift dan rute logout agar tidak redirect loop
                if (!$request->is('kasir/close-shift*') && !$request->is('logout') && !$request->is('logout*')) {
                    return redirect()->route('kasir.close-shift')->with(
                        'error',
                        'Anda memiliki shift tertinggal tanggal ' . 
                        Carbon::parse($openShift->opened_at)->translatedFormat('d F Y') . 
                        '. Silakan lakukan closing shift kemarin terlebih dahulu sebelum memulai transaksi hari ini.'
                    );
                }
            }

            // 3. KASUS BIASA: Tidak ada shift aktif sama sekali hari ini
            if (!$openShift) {
                // Izinkan jika sedang di halaman buka shift atau logout
                if (!$request->is('kasir/open-shift*') && !$request->is('pos/open-shift*') && !$request->is('logout') && !$request->is('logout*')) {
                    return redirect()->route('kasir.open-shift');
                }
            }
        }

        return $next($request);
    }
}   