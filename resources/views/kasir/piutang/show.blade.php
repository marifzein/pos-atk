@extends('layouts.app')

@section('title', 'Pelunasan Kasbon - ' . $transaction->no_nota)

@section('content')
<div class="max-w-4xl mx-auto p-4 md:p-6" x-data="pelunasanKasbon()">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Pelunasan Kasbon Nota</h1>
            <p class="text-sm text-slate-500 mt-1">Terima setoran pelunasan hutang nota pelanggan.</p>
        </div>
        <a href="{{ route('kasir.piutang.index') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-xs transition">
            <i class="ri-arrow-left-line"></i> Kembali
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
        <!-- Rincian Nota -->
        <div class="md:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <div class="border-b pb-3">
                <span class="text-xs text-slate-400 font-medium">Nomor Nota Penjualan</span>
                <h3 class="text-xl font-black font-mono text-indigo-950">{{ $transaction->no_nota }}</h3>
                <div class="text-xs text-slate-500 mt-1">
                    Tanggal: {{ $transaction->created_at->format('d M Y H:i') }} • Kasir Asal: {{ $transaction->cashier->name ?? 'Kasir' }}
                </div>
            </div>

            <div class="text-xs space-y-2">
                <div class="flex justify-between text-slate-600">
                    <span>Pelanggan:</span>
                    <strong class="text-slate-800">{{ $transaction->customer->nama ?? 'Umum' }}</strong>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Total Pembelian:</span>
                    <span class="font-mono font-bold text-slate-800">Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Sudah Dibayar Sebelumnya:</span>
                    <span class="font-mono font-bold text-emerald-600">Rp {{ number_format($transaction->cash + $transaction->card, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Rincian Barang -->
            <div class="border rounded-xl overflow-hidden mt-3">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-600 font-bold border-b">
                        <tr>
                            <th class="p-2.5 text-left">Item</th>
                            <th class="p-2.5 text-center">Qty</th>
                            <th class="p-2.5 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($transaction->details as $d)
                        <tr>
                            <td class="p-2.5 font-medium text-slate-800">{{ $d->nama_barang }}</td>
                            <td class="p-2.5 text-center font-mono">{{ $d->qty }}</td>
                            <td class="p-2.5 text-right font-mono font-bold">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Panel Form Bayar -->
        <div class="md:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 border-b pb-2">Form Pelunasan</h3>

            <!-- Box Sisa Kasbon -->
            <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl flex justify-between items-center">
                <span class="text-xs font-bold text-rose-800 uppercase">Sisa Kasbon</span>
                <span class="text-xl font-black font-mono text-rose-600">Rp {{ number_format($transaction->hutang, 0, ',', '.') }}</span>
            </div>

            <!-- Metode Bayar -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1.5 uppercase">Metode Pembayaran</label>
                <div class="grid grid-cols-4 gap-1 text-xs">
                    <button type="button" @click="metode = 'cash'" :class="metode === 'cash' ? 'bg-indigo-600 text-white font-bold' : 'bg-slate-100 text-slate-700'" class="py-2 rounded-lg border transition">Cash</button>
                    <button type="button" @click="metode = 'qris'" :class="metode === 'qris' ? 'bg-indigo-600 text-white font-bold' : 'bg-slate-100 text-slate-700'" class="py-2 rounded-lg border transition">QRIS</button>
                    <button type="button" @click="metode = 'card'" :class="metode === 'card' ? 'bg-indigo-600 text-white font-bold' : 'bg-slate-100 text-slate-700'" class="py-2 rounded-lg border transition">Card</button>
                    <button type="button" @click="metode = 'transfer'" :class="metode === 'transfer' ? 'bg-indigo-600 text-white font-bold' : 'bg-slate-100 text-slate-700'" class="py-2 rounded-lg border transition">Transfer</button>
                </div>
            </div>

            <!-- Nominal Bayar -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1 uppercase">Nominal Diterima (Rp)</label>
                <input 
                    type="number" 
                    x-model.number="nominalBayar" 
                    @input="recalculate()"
                    class="w-full p-2.5 font-mono text-lg font-bold text-right rounded-xl border border-slate-300 outline-none focus:border-indigo-500"
                >
                <button type="button" @click="nominalBayar = sisaHutang; recalculate()" class="w-full mt-1.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-xs">
                    Uang Pas
                </button>
            </div>

            <!-- Kembalian -->
            <div class="flex justify-between items-center text-sm font-bold border-t pt-2">
                <span class="text-slate-600">Kembalian:</span>
                <span class="font-mono text-emerald-600 text-base" x-text="'Rp ' + formatRupiah(kembalian)"></span>
            </div>

            <button 
                type="button" 
                @click="submitPelunasan()" 
                class="w-full py-3.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-md text-sm transition flex items-center justify-center gap-2 cursor-pointer mt-2"
            >
                <i class="ri-check-double-line text-lg"></i>
                <span>Simpan Pelunasan & Cetak Kuitansi</span>
            </button>
        </div>
    </div>
</div>

<script>
function pelunasanKasbon() {
    return {
        sisaHutang: {{ (float) $transaction->hutang }},
        nominalBayar: {{ (float) $transaction->hutang }},
        kembalian: 0,
        metode: 'cash',

        init() {
            this.recalculate();
        },

        recalculate() {
            this.kembalian = Math.max(0, Number(this.nominalBayar || 0) - this.sisaHutang);
        },

        formatRupiah(val) {
            return Number(val || 0).toLocaleString('id-ID');
        },

        async submitPelunasan() {
            if (this.nominalBayar < this.sisaHutang) {
                Swal.fire('Kurang Bayar', 'Nominal bayar tidak boleh kurang dari sisa kasbon!', 'warning');
                return;
            }

            const confirm = await Swal.fire({
                title: 'Konfirmasi Pelunasan?',
                text: 'Hutang nota akan dinyatakan lunas dan dicatat ke shift kasir aktif.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Lunasi',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#4f46e5'
            });

            if (!confirm.isConfirmed) return;

            try {
                let res = await fetch("{{ route('kasir.piutang.store', $transaction->id) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        nominal_bayar: this.nominalBayar,
                        metode_pembayaran: this.metode
                    })
                });

                let data = await res.json();
                if (data.success) {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: data.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    setTimeout(() => {
                        window.open("{{ url('/kasir/piutang') }}/" + data.transaction_id + "/print", '_blank');
                        window.location.href = "{{ route('kasir.piutang.index') }}";
                    }, 1200);
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            } catch (err) {
                Swal.fire('Error', 'Terjadi kesalahan sistem.', 'error');
            }
        }
    }
}
</script>
@endsection