@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6" 
     x-data="journalFormApp({{ json_encode($templates) }}, {{ json_encode($allCoas) }})">

    <!-- Header & Breadcrumb -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-900 tracking-tight">Entri Jurnal Non-Kasir & Penyesuaian</h1>
            <p class="text-sm text-gray-500">Pencatatan aset, mutasi perbankan, modal, dan pajak dengan template otomatis.</p>
        </div>
        <div>
            <a href="{{ route('akunting.journal.index') }}" 
               class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition">
                <i class="ri-arrow-left-line mr-1.5"></i> Kembali ke Riwayat
            </a>
        </div>
    </div>

    @if(session('error'))
    <div class="mb-5 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm flex items-center gap-2">
        <i class="ri-error-warning-fill text-lg"></i> {{ session('error') }}
    </div>
    @endif

    <form action="{{ route('akunting.journal.store') }}" method="POST">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- SISI KIRI: Form Input Sederhana (5 Kolom) -->
            <div class="lg:col-span-5 bg-white p-6 rounded-2xl border border-gray-200 shadow-sm space-y-4">
                <h3 class="text-sm font-semibold text-gray-800 uppercase tracking-wider pb-2 border-b border-gray-100 flex items-center gap-2">
                    <i class="ri-edit-2-line text-emerald-600"></i> Data Transaksi
                </h3>

                <!-- Cabang -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Cabang Operasional</label>
                    <select name="branch_id" class="w-full text-sm rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ (auth()->user()->branch_id ?? 1) == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Tanggal -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Transaksi</label>
                    <input type="date" name="transaction_date" value="{{ date('Y-m-d') }}" 
                           class="w-full text-sm rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500">
                </div>

                <!-- Template -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Pilih Jenis Transaksi</label>
                    <select name="template_key" x-model="selectedKey" @change="updatePreview()" 
                            class="w-full text-sm rounded-lg border-emerald-500 font-medium focus:ring-emerald-500 text-gray-900 bg-emerald-50/20">
                        <option value="">-- Pilih Jenis Transaksi --</option>
                        <template x-for="(tpl, key) in templates" :key="key">
                            <option :value="key" x-text="tpl.label"></option>
                        </template>
                    </select>
                </div>

                <!-- Akun Kas / Rekening Bank -->
                <div x-show="currentTemplate?.payment_source" x-transition>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Pilih Sumber / Tujuan Rekening Toko</label>
                    <select name="payment_account_code" x-model="paymentAccountCode" @change="updatePreview()" 
                            class="w-full text-sm rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach($paymentAccounts as $acc)
                            <option value="{{ $acc->account_code }}">{{ $acc->account_code }} - {{ $acc->account_name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Nominal -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nominal (Rp)</label>
                    <div class="relative rounded-lg shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-500 text-sm font-bold">Rp</div>
                        <input type="number" step="any" min="1" name="amount" x-model.number="amount" @input="updatePreview()" placeholder="0" 
                               class="w-full pl-10 pr-3 py-2 text-base font-bold text-gray-900 rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>
                </div>

                <!-- Keterangan Tambahan -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Keterangan / Catatan Tambahan</label>
                    <textarea name="notes" rows="2" placeholder="Contoh: Pembelian Printer Epson L3210 untuk kasir 1" 
                              class="w-full text-sm rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                </div>

                <div class="pt-2">
                    <button type="submit" :disabled="!selectedKey || amount <= 0" 
                            class="w-full py-2.5 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-semibold text-sm shadow-sm transition">
                        <i class="ri-save-3-line mr-1"></i> Simpan Transaksi Jurnal
                    </button>
                </div>
            </div>

            <!-- SISI KANAN: Preview Konstruksi Akuntansi Readonly (7 Kolom) -->
            <div class="lg:col-span-7 bg-slate-50 p-6 rounded-2xl border border-dashed border-slate-300 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
                            <i class="ri-book-read-line text-blue-600"></i> Preview Konstruksi Jurnal
                        </h3>
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-medium bg-emerald-100 text-emerald-800">
                            Auto Balanced
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mb-4" x-text="currentTemplate?.description || 'Silakan pilih jenis transaksi di sebelah kiri untuk melihat pembentukan jurnal otomatisnya.'"></p>

                    <!-- Preview Table -->
                    <div class="overflow-x-auto bg-white rounded-xl border border-slate-200 shadow-xs">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-100/75 text-slate-600 font-semibold uppercase border-b border-slate-200">
                                <tr>
                                    <th class="py-3 px-3 w-20">Posisi</th>
                                    <th class="py-3 px-3">Rekening Akun (COA)</th>
                                    <th class="py-3 px-3 text-right">Debet (Rp)</th>
                                    <th class="py-3 px-3 text-right">Kredit (Rp)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(row, idx) in previewRows" :key="idx">
                                    <tr :class="row.side === 'DEBIT' ? 'bg-emerald-50/20' : 'bg-blue-50/20'">
                                        <td class="py-3 px-3 font-bold" 
                                            :class="row.side === 'DEBIT' ? 'text-emerald-700' : 'text-blue-700'" 
                                            x-text="row.side"></td>
                                        <td class="py-3 px-3">
                                            <span class="font-mono font-bold text-slate-900" x-text="row.code"></span> - 
                                            <span class="text-slate-800 font-medium" x-text="row.name"></span>
                                            <div class="text-[11px] text-slate-400 italic" x-text="row.memo"></div>
                                        </td>
                                        <td class="py-3 px-3 text-right font-mono font-bold text-slate-900" x-text="row.debitFormatted"></td>
                                        <td class="py-3 px-3 text-right font-mono font-bold text-slate-900" x-text="row.creditFormatted"></td>
                                    </tr>
                                </template>
                                <tr x-show="previewRows.length === 0">
                                    <td colspan="4" class="py-8 text-center text-slate-400 italic">
                                        Pilih template transaksi dan masukkan nominal untuk melihat pratinjau jurnal.
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-slate-100 font-bold border-t border-slate-200" x-show="previewRows.length > 0">
                                <tr>
                                    <td colspan="2" class="py-2.5 px-3 text-right text-slate-600 uppercase text-[11px]">Total Balance:</td>
                                    <td class="py-2.5 px-3 text-right font-mono text-emerald-700" x-text="formatCurrency(amount)"></td>
                                    <td class="py-2.5 px-3 text-right font-mono text-emerald-700" x-text="formatCurrency(amount)"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-slate-200 flex items-center gap-2 text-xs text-slate-500">
                    <i class="ri-shield-check-fill text-emerald-600 text-sm"></i>
                    Semua transaksi otomatis terikat ke saldo akun Buku Besar & Neraca (Auto-balanced Debit-Kredit).
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function journalFormApp(templates, coas) {
    return {
        templates: templates,
        coas: coas,
        selectedKey: '',
        paymentAccountCode: '10200', // Default BCA
        amount: 0,
        currentTemplate: null,
        previewRows: [],

        formatCurrency(val) {
            if (!val || val <= 0) return '0';
            return new Intl.NumberFormat('id-ID').format(val);
        },

        updatePreview() {
            if (!this.selectedKey || !this.templates[this.selectedKey]) {
                this.currentTemplate = null;
                this.previewRows = [];
                return;
            }

            this.currentTemplate = this.templates[this.selectedKey];
            this.previewRows = this.currentTemplate.entries.map(entry => {
                let code = (entry.type === 'payment_source') ? this.paymentAccountCode : entry.code;
                let coa = this.coas[code] || { account_name: 'Akun Tidak Ditemukan' };

                return {
                    side: entry.side,
                    code: code,
                    name: coa.account_name,
                    memo: entry.memo,
                    debitFormatted: entry.side === 'DEBIT' ? this.formatCurrency(this.amount) : '0',
                    creditFormatted: entry.side === 'KREDIT' ? this.formatCurrency(this.amount) : '0',
                };
            });
        }
    }
}
</script>
@endsection