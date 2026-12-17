<?php

namespace App\Services;

use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\ChartOfAccount;
use App\Models\AccountingPeriod;
use App\Helpers\DocumentNumber;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class AutoJournalService
{
    /**
     * Cache akun COA agar tidak query berulang kali dalam 1 request
     */
    protected array $coaMap = [];

    public function __construct()
    {
        $this->coaMap = ChartOfAccount::where('is_active', 1)
            ->pluck('id', 'account_code')
            ->toArray();
    }

    protected function getAccountId(string $code): int
    {
        if (!isset($this->coaMap[$code])) {
            $coa = ChartOfAccount::where('account_code', $code)->first();
            if (!$coa) {
                throw new Exception("Akun COA dengan kode [{$code}] belum terdaftar di Chart of Accounts.");
            }
            $this->coaMap[$code] = $coa->id;
        }
        return $this->coaMap[$code];
    }

    /**
     * Validasi status closing periode
     */
    protected function validatePeriodOpen(int $branchId, Carbon $date): void
    {
        $isClosed = AccountingPeriod::where('branch_id', $branchId)
            ->where('period_year', $date->year)
            ->where('period_month', $date->month)
            ->where('status', 'CLOSED')
            ->exists();

        if ($isClosed) {
            throw new Exception("Transaksi ditolak: Periode akuntansi bulan {$date->format('m/Y')} untuk cabang ini sudah ditutup.");
        }
    }

    /**
     * 1. JURNAL OTOMATIS: Pengeluaran Kas Operasional Toko (Laci Kasir)
     * Contoh: Beli galon, bensin, token listrik dari laci kasir
     * 
     * DEBIT  : Akun Beban Terkait (60xxx)
     * KREDIT : 10100 Kas Tunai Laci Kasir
     */
    public function recordCashExpense($expense): ?Journal
    {
        $amount = (float) $expense->nominal;
        if ($amount <= 0) return null;

        $txDate = Carbon::parse($expense->created_at ?? now());
        $branchId = (int) ($expense->branch_id ?? 1);

        $this->validatePeriodOpen($branchId, $txDate);

        // Nomor voucher jurnal cabang: JRN-TU-yymmdd-xxxx
        $voucherNo = DocumentNumber::generate_custom('journals', 'voucher_no', 'JRN', $branchId);

        // 1. Mapping Kategori Kasir ke Akun COA yang tepat
        $accountCode = match ($expense->kategori) {
            'tarik_owner'     => '30300', // Prive Pemilik (Equity)
            'barang_supplier' => '20100', // Pelunasan Utang Dagang Supplier (Liability)
            'teknisi_subkon'  => '50100', // Subkontraktor Percetakan (HPP)
            'operasional'     => '60300', // Beban Perlengkapan & Toko (Expense)
            default           => '60900', // Beban Operasional Lain-Lain
        };

        // Keterangan deskriptif
        $keteranganDetail = trim(($expense->penerima ? "[{$expense->penerima}] " : '') . ($expense->catatan ?? ''));
        $journalNotes = 'Kas Keluar Kasir: ' . ($keteranganDetail ?: ucfirst(str_replace('_', ' ', $expense->kategori)));

        // 2. Simpan Header Jurnal
        $journal = Journal::create([
            'branch_id'        => $branchId,
            'voucher_no'       => $voucherNo,
            'transaction_date' => $txDate->toDateString(),
            'source_type'      => 'CASH_EXPENSE',
            'reference_no'     => $expense->no_bukti, // Menyimpan nomor KK asli
            'notes'            => $journalNotes,
            'created_by'       => $expense->user_id ?? auth()->id() ?? 1,
        ]);

        // 3. DEBIT: Akun Tujuan (Prive / Utang / HPP / Beban)
        JournalEntry::create([
            'journal_id' => $journal->id,
            'account_id' => $this->getAccountId($accountCode),
            'debit'      => $amount,
            'credit'     => 0,
            'memo'       => $journalNotes,
        ]);

        // 4. KREDIT: Kas Tunai Laci Kasir (10100)
        JournalEntry::create([
            'journal_id' => $journal->id,
            'account_id' => $this->getAccountId('10100'),
            'debit'      => 0,
            'credit'     => $amount,
            'memo'       => 'Potong kas fisik laci kasir (' . $expense->no_bukti . ')',
        ]);

        return $journal;
    }

    /**
     * 2. JURNAL OTOMATIS: Penyesuaian Stok (Stock Adjustment / Opname)
     * 
     * Jika Selisih Kurang (Barang Hilang / Rusak):
     * DEBIT  : 60500 Beban Kehilangan / Selisih Persediaan
     * KREDIT : 10400 Persediaan Barang Dagang
     * 
     * Jika Selisih Lebih:
     * DEBIT  : 10400 Persediaan Barang Dagang
     * KREDIT : 40500 Pendapatan Lain-Lain
     */
    public function recordStockAdjustment($adjustment, array $items): ?Journal
    {
        $totalLoss = 0;
        $totalGain = 0;

        foreach ($items as $item) {
            $diffQty = (float) $item['difference_qty']; // Bisa minus atau plus
            $costPrice = (float) $item['cost_price'];
            $value = abs($diffQty) * $costPrice;

            if ($diffQty < 0) {
                $totalLoss += $value;
            } elseif ($diffQty > 0) {
                $totalGain += $value;
            }
        }

        if ($totalLoss <= 0 && $totalGain <= 0) {
            return null;
        }

        $txDate = Carbon::parse($adjustment->date ?? now());
        $branchId = (int) $adjustment->branch_id;

        $this->validatePeriodOpen($branchId, $txDate);

        $voucherNo = DocumentNumber::generate_custom('journals', 'voucher_no', 'JRN', $branchId);

        $journal = Journal::create([
            'branch_id'        => $branchId,
            'voucher_no'       => $voucherNo,
            'transaction_date' => $txDate->toDateString(),
            'source_type'      => 'STOCK_ADJUSTMENT',
            'reference_no'     => $adjustment->adjustment_number ?? ('ADJ-' . $adjustment->id),
            'notes'            => 'Penyesuaian Stok Barang: ' . ($adjustment->notes ?? 'Stok Opname'),
            'created_by'       => $adjustment->created_by ?? auth()->id() ?? 1,
        ]);

        // Catat Jurnal untuk Barang Kurang (Loss)
        if ($totalLoss > 0) {
            JournalEntry::create([
                'journal_id' => $journal->id,
                'account_id' => $this->getAccountId('60500'), // Beban Selisih Stok
                'debit'      => $totalLoss,
                'credit'     => 0,
                'memo'       => 'Beban selisih stok fisik berkurang',
            ]);

            JournalEntry::create([
                'journal_id' => $journal->id,
                'account_id' => $this->getAccountId('10400'), // Persediaan Barang
                'debit'      => 0,
                'credit'     => $totalLoss,
                'memo'       => 'Koreksi penurunan aset persediaan barang',
            ]);
        }

        // Catat Jurnal untuk Barang Lebih (Gain)
        if ($totalGain > 0) {
            JournalEntry::create([
                'journal_id' => $journal->id,
                'account_id' => $this->getAccountId('10400'), // Persediaan Barang
                'debit'      => $totalGain,
                'credit'     => 0,
                'memo'       => 'Koreksi kenaikan aset persediaan barang',
            ]);

            JournalEntry::create([
                'journal_id' => $journal->id,
                'account_id' => $this->getAccountId('40500'), // Pendapatan Lain-lain
                'debit'      => 0,
                'credit'     => $totalGain,
                'memo'       => 'Penyesuaian surplus persediaan barang opname',
            ]);
        }

        return $journal;
    }

    // -----------------------------------------------------------
    /**
     * 3. JURNAL OTOMATIS: Uang Muka / DP Pesanan Percetakan (Order SP)
     * Terjadi saat customer memberi DP di OrderKasirController
     */
    // -----------------------------------------------------------
    public function recordOrderDp($payment): ?Journal
    {
        $amount = (float) $payment->nominal;
        if ($amount <= 0) return null;

        $txDate = Carbon::parse($payment->created_at ?? now());
        $branchId = (int) ($payment->branch_id ?? 1);

        $this->validatePeriodOpen($branchId, $txDate);

        $voucherNo = DocumentNumber::generate_custom('journals', 'voucher_no', 'JRN', $branchId);

        // Akun Kas / Bank
        $cashOrBankCode = ($payment->metode_pembayaran === 'cash') ? '10100' : '10200';

        $journal = Journal::create([
            'branch_id'        => $branchId,
            'voucher_no'       => $voucherNo,
            'transaction_date' => $txDate->toDateString(),
            'source_type'      => 'POS_DP',
            'reference_no'     => $payment->no_bukti_bayar,
            'notes'            => 'Penerimaan DP Pesanan: ' . ($payment->catatan ?? $payment->no_bukti_bayar),
            'created_by'       => $payment->cashier_id ?? auth()->id() ?? 1,
        ]);

        // DEBIT: Kas Laci Kasir (10100) atau Bank (10200)
        JournalEntry::create([
            'journal_id' => $journal->id,
            'account_id' => $this->getAccountId($cashOrBankCode),
            'debit'      => $amount,
            'credit'     => 0,
            'memo'       => 'Penerimaan uang DP pesanan (' . $payment->no_bukti_bayar . ')',
        ]);

        // KREDIT: Uang Muka Penjualan / Titipan DP (20400)
        // Jika akun 20400 belum ada, gunakan 40200
        $dpAccountCode = isset($this->coaMap['20400']) ? '20400' : '40200';
        JournalEntry::create([
            'journal_id' => $journal->id,
            'account_id' => $this->getAccountId($dpAccountCode),
            'debit'      => 0,
            'credit'     => $amount,
            'memo'       => 'Uang muka pesanan SP: ' . $payment->no_bukti_bayar,
        ]);

        return $journal;
    }

    // -----------------------------------------------------------
    /**
     * 4. JURNAL OTOMATIS: Transaksi Penjualan Kasir (Nota Penjualan / NP)
     * Menangani penjualan langsung kasir & penyerahan/pelunasan barang SP
     */
    // -----------------------------------------------------------
    public function recordPosSale($transaction): ?Journal
    {
        $branchId = (int) ($transaction->branch_id ?? 1);
        $txDate   = Carbon::parse($transaction->created_at ?? now());

        $this->validatePeriodOpen($branchId, $txDate);

        // Load detail item dan relasi order jika belum ada
        if (!$transaction->relationLoaded('details')) {
            $transaction->load('details.product');
        }

        $voucherNo = DocumentNumber::generate_custom('journals', 'voucher_no', 'JRN', $branchId);

        $customerName = $transaction->customer->nama ?? 'Umum';
        $journal = Journal::create([
            'branch_id'        => $branchId,
            'voucher_no'       => $voucherNo,
            'transaction_date' => $txDate->toDateString(),
            'source_type'      => 'POS_SALE',
            'reference_no'     => $transaction->no_nota,
            'notes'            => "Penjualan Kasir: {$transaction->no_nota} ({$customerName})",
            'created_by'       => $transaction->cashier_id ?? auth()->id() ?? 1,
        ]);

        // -----------------------------------------------------------
        // A. KLASIFIKASI PENDAPATAN & MODAL (HPP) PER ITEM
        // -----------------------------------------------------------
        $omzetBarang = 0;
        $omzetJasa   = 0;
        $totalHppAtk = 0;

        foreach ($transaction->details as $item) {
            $product = $item->product ?? \App\Models\Product::find($item->product_id);
            $subtotal = (float) $item->subtotal;
            $qty = (float) $item->qty;
            $hargaBeli = (float) ($item->harga_beli ?? $product?->purchase_price ?? 0);

            $isBarang = $product && strtolower($product->type ?? '') === 'barang';

            if ($isBarang) {
                $omzetBarang += $subtotal;
                $totalHppAtk += ($qty * $hargaBeli);
            } else {
                // Jasa cetak, laminasi, fotokopi, banner
                $omzetJasa += $subtotal;
            }
        }

        // -----------------------------------------------------------
        // B. SISI DEBIT: PENERIMAAN UANG & PIUTANG
        // -----------------------------------------------------------
        // 1. Kas Bersih (Uang Tunai masuk - Kembalian)
        $cashReceived = (float) $transaction->cash;
        $kembalian    = (float) $transaction->kembalian;
        $netCash      = max(0, $cashReceived - $kembalian);

        if ($netCash > 0) {
            JournalEntry::create([
                'journal_id' => $journal->id,
                'account_id' => $this->getAccountId('10100'), // Kas Laci
                'debit'      => $netCash,
                'credit'     => 0,
                'memo'       => 'Penerimaan tunai nota: ' . $transaction->no_nota,
            ]);
        }

        // 2. Non-Tunai (EDC / QRIS / Transfer)
        $nonCash = (float) $transaction->card;
        if ($nonCash > 0) {
            JournalEntry::create([
                'journal_id' => $journal->id,
                'account_id' => $this->getAccountId('10200'), // Bank BCA
                'debit'      => $nonCash,
                'credit'     => 0,
                'memo'       => 'Penerimaan non-tunai (EDC/QRIS): ' . $transaction->no_nota,
            ]);
        }

        // 3. Piutang / Kasbon Konsumen (Jika ada sisa hutang)
        $hutang = (float) ($transaction->hutang ?? 0);
        if ($hutang > 0) {
            JournalEntry::create([
                'journal_id' => $journal->id,
                'account_id' => $this->getAccountId('10300'), // Piutang Dagang
                'debit'      => $hutang,
                'credit'     => 0,
                'memo'       => 'Piutang penjualan nota: ' . $transaction->no_nota,
            ]);
        }

        // 4. Jika transaksi berasal dari pelunasan SP yang sebelumnya sudah ada DP / Lunas di Muka
        if ($transaction->order_id) {
            $totalPrepaid = (float) DB::table('order_payments')
                ->where('order_id', $transaction->order_id)
                ->where('no_bukti_bayar', '!=', $transaction->no_nota) // Pembayaran sebelum NP ini terbit
                ->sum('nominal');

            if ($totalPrepaid > 0 && isset($this->coaMap['20400'])) {
                // Balik/Tutup saldo Uang Muka Penjualan
                JournalEntry::create([
                    'journal_id' => $journal->id,
                    'account_id' => $this->getAccountId('20400'), // Uang Muka Penjualan
                    'debit'      => $totalPrepaid,
                    'credit'     => 0,
                    'memo'       => 'Pemotongan uang muka pesanan SP: ' . ($transaction->order?->no_pesanan ?? ''),
                ]);
            }
        }
        
        // 5. Diskon Penjualan (Jika ada)
        $diskon = (float) ($transaction->diskon ?? 0);
        if ($diskon > 0 && isset($this->coaMap['40300'])) {
            JournalEntry::create([
                'journal_id' => $journal->id,
                'account_id' => $this->getAccountId('40300'), // Potongan Penjualan
                'debit'      => $diskon,
                'credit'     => 0,
                'memo'       => 'Diskon penjualan kasir',
            ]);
        }

        // -----------------------------------------------------------
        // C. SISI KREDIT: PENGAKUAN PENDAPATAN
        // -----------------------------------------------------------
        if ($omzetBarang > 0) {
            JournalEntry::create([
                'journal_id' => $journal->id,
                'account_id' => $this->getAccountId('40100'), // Pendapatan Penjualan ATK
                'debit'      => 0,
                'credit'     => $omzetBarang,
                'memo'       => 'Penjualan Barang Dagang ATK',
            ]);
        }

        if ($omzetJasa > 0) {
            JournalEntry::create([
                'journal_id' => $journal->id,
                'account_id' => $this->getAccountId('40120'), // Pendapatan Jasa Percetakan & Fotokopi
                'debit'      => 0,
                'credit'     => $omzetJasa,
                'memo'       => 'Penjualan Jasa Percetakan / Desain',
            ]);
        }

        // -----------------------------------------------------------
        // D. JURNAL HPP & PERSEDIAAN (Hanya untuk Barang Dagang ATK)
        // -----------------------------------------------------------
        if ($totalHppAtk > 0) {
            // DEBIT: Beban HPP ATK
            JournalEntry::create([
                'journal_id' => $journal->id,
                'account_id' => $this->getAccountId('50100'), // HPP Barang Dagang
                'debit'      => $totalHppAtk,
                'credit'     => 0,
                'memo'       => 'Harga Pokok Penjualan ATK (' . $transaction->no_nota . ')',
            ]);

            // KREDIT: Persediaan Barang Dagang
            JournalEntry::create([
                'journal_id' => $journal->id,
                'account_id' => $this->getAccountId('10400'), // Persediaan Barang Dagang
                'debit'      => 0,
                'credit'     => $totalHppAtk,
                'memo'       => 'Pengurangan nilai persediaan ATK terjual',
            ]);
        }

        return $journal;
    }

    /**
     * 5. JURNAL OTOMATIS: Pelunasan Kasbon / Piutang Penjualan (Receivable Payment)
     * Terjadi saat customer melunasi sisa kasbon nota NP di kasir
     */
    public function recordReceivablePayment($payment): ?Journal
    {
        $amount = (float) $payment->nominal;
        if ($amount <= 0) return null;

        $txDate   = Carbon::parse($payment->created_at ?? now());
        $branchId = (int) ($payment->branch_id ?? 1);

        $this->validatePeriodOpen($branchId, $txDate);

        $voucherNo = DocumentNumber::generate_custom('journals', 'voucher_no', 'JRN', $branchId);

        // Kas Tunai Laci (10100) atau Bank BCA (10200)
        $cashOrBankCode = ($payment->metode_pembayaran === 'cash') ? '10100' : '10200';
        $noNota = $payment->no_bukti_bayar;

        $journal = Journal::create([
            'branch_id'        => $branchId,
            'voucher_no'       => $voucherNo,
            'transaction_date' => $txDate->toDateString(),
            'source_type'      => 'RECEIVABLE_PAYMENT',
            'reference_no'     => $noNota,
            'notes'            => 'Pelunasan Kasbon Nota: ' . $noNota,
            'created_by'       => $payment->cashier_id ?? auth()->id() ?? 1,
        ]);

        // DEBIT: Kas Laci Kasir (10100) atau Bank (10200) -> Uang Fisik/Rekening Bertambah
        JournalEntry::create([
            'journal_id' => $journal->id,
            'account_id' => $this->getAccountId($cashOrBankCode),
            'debit'      => $amount,
            'credit'     => 0,
            'memo'       => 'Penerimaan pelunasan kasbon nota ' . $noNota,
        ]);

        // KREDIT: Piutang Dagang Konsumen (10300) -> Hak Piutang Berkurang / Lunas
        JournalEntry::create([
            'journal_id' => $journal->id,
            'account_id' => $this->getAccountId('10300'),
            'debit'      => 0,
            'credit'     => $amount,
            'memo'       => 'Pelunasan piutang pelanggan nota ' . $noNota,
        ]);

        return $journal;
    }
}