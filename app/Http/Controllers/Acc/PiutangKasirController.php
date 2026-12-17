<?php

namespace App\Http\Controllers\Acc;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\OrderPayment;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\AutoJournalService;

class PiutangKasirController extends Controller
{
    /**
     * Tampilkan Daftar Nota yang Masih Memiliki Hutang / Kasbon
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $branchId = $user->branch_id ?? 1;

        $query = Transaction::with(['customer', 'cashier', 'branch'])
            ->where('branch_id', $branchId)
            ->where('hutang', '>', 0)
            ->where('status', '!=', 'BATAL');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('no_nota', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($c) use ($search) {
                      $c->where('nama', 'like', "%{$search}%");
                  });
            });
        }

        $piutangs = $query->latest()->paginate(10)->withQueryString();

        return view('kasir.piutang.index', compact('piutangs'));
    }

    /**
     * Halaman / Form Pelunasan Kasbon Nota Tertentu
     */
    public function show($id)
    {
        $user = Auth::user();
        $transaction = Transaction::with(['details', 'customer', 'cashier', 'branch', 'order'])
            ->where('branch_id', $user->branch_id)
            ->findOrFail($id);

        if ($transaction->hutang <= 0) {
            return redirect()->route('kasir.piutang.index')->with('info', 'Nota Penjualan ini sudah lunas.');
        }

        return view('kasir.piutang.show', compact('transaction'));
    }

    /**
     * Simpan Pelunasan Kasbon Nota
     */
    public function store(Request $request, $id)
    {
        $request->validate([
            'nominal_bayar'     => 'required|numeric|min:1',
            'metode_pembayaran' => 'required|in:cash,card,qris,transfer',
        ]);

        $user = Auth::user();
        $branchId = $user->branch_id;

        // Cek shift kasir aktif
        $activeShift = Shift::where('user_id', $user->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        if (!$activeShift) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum membuka shift kasir atau shift sudah ditutup!'
            ], 403);
        }

        DB::beginTransaction();
        try {
            $transaction = Transaction::where('branch_id', $branchId)
                ->lockForUpdate()
                ->findOrFail($id);

            $sisaHutang = (float) $transaction->hutang;
            $nominalBayar = (float) $request->nominal_bayar;

            if ($nominalBayar < $sisaHutang) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nominal bayar kurang dari sisa kasbon (Rp ' . number_format($sisaHutang, 0, ',', '.') . ')'
                ], 422);
            }

            // 1. Simpan Uang Kas Masuk ke order_payments menggunakan no_nota
            $orderPayment = OrderPayment::create([
                'branch_id'         => $branchId,
                'order_id'          => $transaction->order_id, // Terhubung ke SP asal jika ada
                'cashier_id'        => $user->id,
                'shift_id'          => $activeShift->id,
                'no_bukti_bayar'    => $transaction->no_nota,
                'payment_type'      => 'PELUNASAN',
                'metode_pembayaran' => $request->metode_pembayaran,
                'nominal'           => $sisaHutang,
                'bank_name'         => $request->bank_name,
                'ref_no'            => $request->ref_no,
                'catatan'           => 'Pelunasan Kasbon Nota: ' . $transaction->no_nota,
            ]);

            // 2. Update status tabel transactions
            $cashTambahan = ($request->metode_pembayaran === 'cash') ? $sisaHutang : 0;
            $cardTambahan = in_array($request->metode_pembayaran, ['card', 'qris', 'transfer']) ? $sisaHutang : 0;

            $transaction->update([
                'cash'      => (float) $transaction->cash + $cashTambahan,
                'card'      => (float) $transaction->card + $cardTambahan,
                'hutang'    => 0,
                'status'    => 'LUNAS',
            ]);

            // 🔥 AUTO JURNAL PELUNASAN KASBON / PIUTANG
            app(AutoJournalService::class)->recordReceivablePayment($orderPayment);

            DB::commit();

            return response()->json([
                'success'        => true,
                'message'        => 'Kasbon berhasil dilunasi!',
                'transaction_id' => $transaction->id,
                'no_nota'        => $transaction->no_nota,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cetak Bukti / Struk Tanda Terima Pelunasan Kasbon
     */
    public function printReceipt($id)
    {
        $transaction = Transaction::with(['customer', 'cashier', 'branch', 'order'])->findOrFail($id);
        
        $payment = OrderPayment::where('no_bukti_bayar', $transaction->no_nota)
            ->where('payment_type', 'PELUNASAN')
            ->latest()
            ->first();

        return view('kasir.piutang.print', compact('transaction', 'payment'));
    }

    /**
     * Tampilkan Daftar Riwayat Pelunasan Kasbon yang Pernah Dilakukan
     */
    public function history(Request $request)
    {
        $user = Auth::user();
        
        // Ambil semua cabang aktif untuk opsi dropdown filter
        $branches = \App\Models\Branch::where('is_active', 1)->get();
        $selectedBranchId = $request->get('branch_id');

        $query = OrderPayment::with(['cashier', 'branch', 'order'])
            ->where('payment_type', 'PELUNASAN')
            ->where('no_bukti_bayar', 'like', 'NP-%');

        // Filter Cabang
        if ($selectedBranchId) {
            $query->where('branch_id', $selectedBranchId);
        } elseif ($user && strtolower($user->role) === 'kasir') {
            // Jika role kasir biasa, batasi hanya cabangnya sendiri
            $query->where('branch_id', $user->branch_id);
        }

        // Filter pencarian No Nota / Bukti Bayar
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('no_bukti_bayar', 'like', "%{$search}%");
        }

        // Filter rentang tanggal
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $payments = $query->latest()->paginate(10)->withQueryString();

        return view('kasir.piutang.history', compact('payments', 'branches', 'selectedBranchId'));
    }

    /**
     * Cetak Ulang Berdasarkan ID Pembayaran (OrderPayment)
     */
    public function printReceiptByPayment($paymentId)
    {
        $payment = OrderPayment::with(['cashier', 'branch'])->findOrFail($paymentId);
        
        // Ambil transaksi terkait dari no_bukti_bayar
        $transaction = Transaction::with(['customer', 'cashier', 'branch', 'order'])
            ->where('no_nota', $payment->no_bukti_bayar)
            ->firstOrFail();

        return view('kasir.piutang.print', compact('transaction', 'payment'));
    }
}