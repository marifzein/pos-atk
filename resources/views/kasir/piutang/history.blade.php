@extends('layouts.app')

@section('title', 'Riwayat Pelunasan Kasbon')

@section('content')
<div class="max-w-7xl mx-auto p-4 md:p-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Riwayat Pelunasan Kasbon</h1>
            <p class="text-sm text-slate-500 mt-1">Daftar transaksi setoran pelunasan piutang nota yang telah diterima kasir.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('kasir.piutang.index') }}" class="px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold rounded-xl text-xs transition border border-indigo-200 inline-flex items-center gap-1.5">
                <i class="ri-hand-coin-line text-sm"></i> Daftar Kasbon Aktif
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 mb-6">
        <form method="GET" action="{{ route('kasir.piutang.history') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <!-- Cari No Nota -->
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Cari No. Nota</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i class="ri-search-line"></i>
                    </span>
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="NP-TU-..." 
                        class="pl-9 pr-4 py-2 border border-slate-300 rounded-xl bg-white text-sm outline-none focus:border-indigo-500 transition w-full"
                    >
                </div>
            </div>

            <!-- Filter Cabang -->
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Cabang</label>
                <select 
                    name="branch_id" 
                    class="px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm outline-none focus:border-indigo-500 transition w-full text-slate-700"
                >
                    <option value="">Semua Cabang</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string)$selectedBranchId === (string)$b->id ? 'selected' : '' }}>
                            {{ $b->nama_cabang ?? $b->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Tanggal Dari -->
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Dari Tanggal</label>
                <input 
                    type="date" 
                    name="date_from" 
                    value="{{ request('date_from') }}" 
                    class="px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm outline-none focus:border-indigo-500 transition w-full"
                >
            </div>

            <!-- Tanggal Sampai -->
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
                <input 
                    type="date" 
                    name="date_to" 
                    value="{{ request('date_to') }}" 
                    class="px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm outline-none focus:border-indigo-500 transition w-full"
                >
            </div>

            <!-- Tombol Filter -->
            <div class="md:col-span-2">
                <button type="submit" class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-semibold transition flex items-center justify-center gap-1.5 shadow-xs cursor-pointer">
                    <i class="ri-filter-3-line"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Data -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-slate-50/80 text-slate-600 text-sm font-semibold border-b border-slate-200">
                <tr>
                    <th class="p-4">No Nota / Referensi</th>
                    <th class="p-4">Waktu Setor</th>
                    <th class="p-4">Kasir Penerima</th>
                    <th class="p-4">Metode Bayar</th>
                    <th class="p-4 text-right">Nominal Masuk</th>
                    <th class="p-4 text-center w-32">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($payments as $pay)
                <tr class="hover:bg-slate-50/70 transition">
                    <!-- No Nota & Keterangan -->
                    <td class="p-4">
                        <div class="font-bold text-slate-900 font-mono text-base">{{ $pay->no_bukti_bayar }}</div>
                        <div class="text-xs text-slate-400 mt-0.5">{{ $pay->catatan ?? 'Pelunasan Kasbon' }}</div>
                    </td>

                    <!-- Waktu Setor -->
                    <td class="p-4 text-slate-700">
                        <div class="font-medium text-slate-800">{{ $pay->created_at->isoFormat('D MMMM Y') }}</div>
                        <div class="text-xs text-slate-400 font-mono mt-0.5">{{ $pay->created_at->format('H:i') }} WIB</div>
                    </td>

                    <!-- Kasir -->
                    <td class="p-4">
                        <span class="font-semibold text-slate-800">{{ $pay->cashier->name ?? 'Kasir' }}</span>
                        <div class="text-xs text-slate-400">Shift #{{ $pay->shift_id ?? '-' }}</div>
                    </td>

                    <!-- Metode -->
                    <td class="p-4">
                        <span class="inline-block px-3 py-1 bg-slate-100 text-slate-700 font-bold rounded-lg text-xs uppercase font-mono">
                            {{ $pay->metode_pembayaran }}
                        </span>
                    </td>

                    <!-- Nominal Masuk -->
                    <td class="p-4 text-right font-mono font-bold text-emerald-600 text-base">
                        Rp {{ number_format($pay->nominal, 0, ',', '.') }}
                    </td>

                    <!-- Tombol Cetak Ulang -->
                    <td class="p-4 text-center">
                        <a href="{{ route('kasir.piutang.print-payment', $pay->id) }}" 
                           target="_blank" 
                           class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer">
                            <i class="ri-printer-line text-sm"></i> Cetak
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="p-10 text-center text-slate-400 italic text-sm">
                        Belum ada riwayat pelunasan kasbon yang tercatat.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        
        @if($payments->hasPages())
        <div class="p-4 border-t border-slate-200">
            {{ $payments->links() }}
        </div>
        @endif
    </div>
</div>
@endsection