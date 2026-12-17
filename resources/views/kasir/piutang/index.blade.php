@extends('layouts.app')

@section('title', 'Daftar Piutang / Kasbon NP')

@section('content')
<div class="max-w-7xl mx-auto p-4 md:p-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Pelunasan Kasbon (Piutang NP)</h1>
            <p class="text-sm text-slate-500 mt-1">Daftar Nota Penjualan yang barangnya sudah diserahkan namun masih ada sisa pembayaran.</p>
        </div>
        <form method="GET" action="{{ route('kasir.piutang.index') }}" class="flex items-center gap-2">
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i class="ri-search-line"></i>
                </span>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}" 
                    placeholder="Cari No Nota / Pelanggan..." 
                    class="pl-9 pr-4 py-2 border border-slate-300 rounded-xl bg-white text-sm outline-none focus:border-indigo-500 transition w-64"
                >
            </div>
            <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-semibold shadow-xs transition">
                Cari
            </button>
        </form>
    </div>

    @if(session('info'))
        <div class="mb-5 p-4 bg-sky-50 border border-sky-200 text-sky-800 rounded-xl text-sm font-semibold">
            {{ session('info') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-slate-50/80 text-slate-600 text-sm font-semibold border-b border-slate-200">
                <tr>
                    <th class="p-4">No Nota</th>
                    <th class="p-4">Tanggal</th>
                    <th class="p-4">Pelanggan</th>
                    <th class="p-4 text-right">Grand Total</th>
                    <th class="p-4 text-right">Sudah Bayar</th>
                    <th class="p-4 text-right">Sisa Kasbon</th>
                    <th class="p-4 text-center w-32">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($piutangs as $p)
                <tr class="hover:bg-slate-50/70 transition">
                    <!-- No Nota & Cabang -->
                    <td class="p-4">
                        <div class="font-bold text-slate-900 font-mono text-base">{{ $p->no_nota }}</div>
                        <div class="text-xs text-slate-400 font-sans mt-0.5">{{ $p->branch->nama_cabang ?? $p->branch->name ?? 'Teuku Umar' }}</div>
                    </td>

                    <!-- Tanggal -->
                    <td class="p-4 text-slate-700">
                        <div class="font-medium text-slate-800">{{ $p->created_at->isoFormat('D MMMM Y') }}</div>
                        <div class="text-xs text-slate-400 font-mono mt-0.5">{{ $p->created_at->format('H:i') }} WIB</div>
                    </td>

                    <!-- Pelanggan Badge -->
                    <td class="p-4">
                        @if($p->customer)
                            <span class="inline-block px-3 py-1 bg-indigo-50 text-indigo-700 font-semibold rounded-full text-xs">
                                {{ $p->customer->nama }}
                            </span>
                        @else
                            <span class="text-slate-400 italic text-sm">Umum (Non-Member)</span>
                        @endif
                    </td>

                    <!-- Grand Total -->
                    <td class="p-4 text-right font-mono font-bold text-slate-900 text-base">
                        Rp {{ number_format($p->grand_total, 0, ',', '.') }}
                    </td>

                    <!-- Sudah Bayar -->
                    <td class="p-4 text-right font-mono font-bold text-emerald-600 text-sm">
                        Rp {{ number_format($p->cash + $p->card, 0, ',', '.') }}
                    </td>

                    <!-- Sisa Kasbon -->
                    <td class="p-4 text-right font-mono font-bold text-rose-600 text-base">
                        Rp {{ number_format($p->hutang, 0, ',', '.') }}
                    </td>

                    <!-- Tombol Aksi -->
                    <td class="p-4 text-center">
                        <a href="{{ route('kasir.piutang.show', $p->id) }}" 
                           class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer">
                            <i class="ri-money-dollar-circle-line text-sm"></i> Lunasi
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="p-10 text-center text-slate-400 italic text-sm">
                        Tidak ada Nota Penjualan yang memiliki sisa kasbon / piutang saat ini.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        
        @if($piutangs->hasPages())
        <div class="p-4 border-t border-slate-200">
            {{ $piutangs->links() }}
        </div>
        @endif
    </div>
</div>
@endsection