@extends('layouts.app')

@section('title', 'Daftar Piutang / Kasbon NP')

@section('content')
<div class="max-w-7xl mx-auto p-4 md:p-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Pelunasan Kasbon (Piutang NP)</h1>
            <p class="text-sm text-slate-500 mt-1">Daftar Nota Penjualan yang barangnya sudah diserahkan namun masih ada sisa pembayaran.</p>
        </div>
        <form method="GET" action="{{ route('kasir.piutang.index') }}" class="flex gap-2">
            <input 
                type="text" 
                name="search" 
                value="{{ request('search') }}" 
                placeholder="🔍 Cari No Nota / Pelanggan..." 
                class="text-xs px-3.5 py-2 border border-slate-300 rounded-xl bg-white outline-none focus:border-indigo-500"
            >
            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-semibold shadow-xs">
                Cari
            </button>
        </form>
    </div>

    @if(session('info'))
        <div class="mb-4 p-3.5 bg-sky-50 border border-sky-200 text-sky-800 rounded-xl text-xs font-semibold">
            {{ session('info') }}
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200">
                <tr>
                    <th class="p-3.5">No Nota</th>
                    <th class="p-3.5">Tanggal</th>
                    <th class="p-3.5">Pelanggan</th>
                    <th class="p-3.5 text-right">Grand Total</th>
                    <th class="p-3.5 text-right">Sudah Bayar</th>
                    <th class="p-3.5 text-right">Sisa Kasbon</th>
                    <th class="p-3.5 text-center w-28">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($piutangs as $p)
                <tr class="hover:bg-slate-50/70 transition">
                    <td class="p-3.5 font-mono font-bold text-indigo-900">{{ $p->no_nota }}</td>
                    <td class="p-3.5 text-slate-600">{{ $p->created_at->format('d/m/Y H:i') }}</td>
                    <td class="p-3.5 font-semibold text-slate-800">{{ $p->customer->nama ?? 'Umum' }}</td>
                    <td class="p-3.5 text-right font-mono font-bold">Rp {{ number_format($p->grand_total, 0, ',', '.') }}</td>
                    <td class="p-3.5 text-right font-mono text-emerald-600">Rp {{ number_format($p->cash + $p->card, 0, ',', '.') }}</td>
                    <td class="p-3.5 text-right font-mono font-bold text-rose-600">Rp {{ number_format($p->hutang, 0, ',', '.') }}</td>
                    <td class="p-3.5 text-center">
                        <a href="{{ route('kasir.piutang.show', $p->id) }}" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-bold shadow-xs transition inline-flex items-center gap-1">
                            <i class="ri-money-dollar-circle-line"></i> Lunasi
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="p-8 text-center text-slate-400 italic">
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