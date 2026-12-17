@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Riwayat Jurnal Manual</h1>
            <p class="text-sm text-gray-500">Daftar transaksi non-kasir, perbankan, modal, aset, dan pajak.</p>
        </div>
        <div>
            <a href="{{ route('akunting.journal.create') }}" 
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold shadow-sm transition">
                <i class="ri-add-line mr-1.5 text-base"></i> Entri Transaksi Baru
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="mb-4 p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
        <i class="ri-checkbox-circle-fill text-lg"></i> {{ session('success') }}
    </div>
    @endif

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-700">
                <thead class="bg-gray-50 border-b border-gray-200 text-gray-500 uppercase font-semibold">
                    <tr>
                        <th class="p-3">Tanggal / No Voucher</th>
                        <th class="p-3">Keterangan / Notes</th>
                        <th class="p-3">Rincian Akun (Debet vs Kredit)</th>
                        <th class="p-3 text-right">Total Nominal</th>
                        <th class="p-3">Dibuat Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($journals as $j)
                    <tr class="hover:bg-gray-50/50">
                        <td class="p-3 font-mono">
                            <div class="font-bold text-gray-900">{{ $j->voucher_no }}</div>
                            <div class="text-[11px] text-gray-400 font-sans">{{ $j->transaction_date->format('d/m/Y') }}</div>
                        </td>
                        <td class="p-3 max-w-xs">
                            <span class="font-medium text-gray-800">{{ $j->notes }}</span>
                        </td>
                        <td class="p-3">
                            <div class="space-y-1">
                                @foreach($j->entries as $e)
                                <div class="flex items-center gap-2">
                                    <span class="w-12 text-[10px] font-bold px-1.5 py-0.5 rounded text-center {{ $e->debit > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                        {{ $e->debit > 0 ? 'DEBIT' : 'KREDIT' }}
                                    </span>
                                    <span class="font-mono text-gray-600">{{ $e->account->account_code }}</span>
                                    <span class="text-gray-800">{{ $e->account->account_name }}</span>
                                </div>
                                @endforeach
                            </div>
                        </td>
                        <td class="p-3 text-right font-mono font-bold text-gray-900">
                            Rp {{ number_format($j->total_debit, 0, ',', '.') }}
                        </td>
                        <td class="p-3 text-gray-500">
                            {{ $j->creator->name ?? 'Admin' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="p-8 text-center text-gray-400 italic">Belum ada transaksi jurnal manual.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-100">
            {{ $journals->links() }}
        </div>
    </div>
</div>
@endsection