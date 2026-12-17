<?php

namespace App\Http\Controllers\Acc; 

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\ChartOfAccount;
use App\Models\Branch;
use App\Models\AccountingPeriod;

class ManualJournalController extends Controller
{
    public function getTemplates()
    {
        return [
            'BELI_ASET_PERALATAN' => [
                'label' => 'Pembelian Peralatan Toko / Komputer / Printer',
                'description' => 'Mencatat pembelian PC, printer, laptop, atau mesin operasional toko',
                'payment_source' => true,
                'entries' => [
                    ['code' => '10700', 'side' => 'DEBIT', 'memo' => 'Pembelian aset peralatan & mesin toko'],
                    ['type' => 'payment_source', 'side' => 'KREDIT', 'memo' => 'Pengeluaran dana pembelian peralatan'],
                ]
            ],
            'BELI_ASET_KENDARAAN' => [
                'label' => 'Pembelian Kendaraan Operasional Toko',
                'description' => 'Mencatat pembelian kendaraan operasional (motor/mobil)',
                'payment_source' => true,
                'entries' => [
                    ['code' => '10800', 'side' => 'DEBIT', 'memo' => 'Pembelian aset kendaraan operasional'],
                    ['type' => 'payment_source', 'side' => 'KREDIT', 'memo' => 'Pengeluaran dana pembelian kendaraan'],
                ]
            ],
            'BAYAR_PPH_TOKO' => [
                'label' => 'Penyetoran Pajak Penghasilan (PPh Final UMKM)',
                'description' => 'Mencatat pembayaran pajak omzet bulanan ke kas negara',
                'payment_source' => true,
                'entries' => [
                    ['code' => '60710', 'side' => 'DEBIT', 'memo' => 'Beban pajak penghasilan periode berjalan'],
                    ['type' => 'payment_source', 'side' => 'KREDIT', 'memo' => 'Pembayaran pajak PPh toko'],
                ]
            ],
            'BAYAR_PPN_TOKO' => [
                'label' => 'Penyetoran Utang Pajak PPN',
                'description' => 'Mencatat pelunasan utang PPN ke kantor pajak',
                'payment_source' => true,
                'entries' => [
                    ['code' => '20300', 'side' => 'DEBIT', 'memo' => 'Pelunasan kewajiban utang PPN toko'],
                    ['type' => 'payment_source', 'side' => 'KREDIT', 'memo' => 'Penyetoran kas/bank untuk PPN'],
                ]
            ],
            'SETOR_KAS_BANK' => [
                'label' => 'Setor Kas Kasir ke Rekening Bank',
                'description' => 'Memindahkan uang tunai laci kasir ke rekening bank toko',
                'payment_source' => true,
                'entries' => [
                    ['type' => 'payment_source', 'side' => 'DEBIT', 'memo' => 'Penerimaan setoran kas laci kasir'],
                    ['code' => '10100', 'side' => 'KREDIT', 'memo' => 'Penyetoran uang kas laci kasir'],
                ]
            ],
            'SETOR_KAS_BRANKAS' => [
                'label' => 'Setor Kas Kasir ke Kas Brankas Toko',
                'description' => 'Memindahkan uang fisik kasir ke brankas/kas induk toko',
                'payment_source' => false,
                'entries' => [
                    ['code' => '10110', 'side' => 'DEBIT', 'memo' => 'Penerimaan kas laci ke brankas toko'],
                    ['code' => '10100', 'side' => 'KREDIT', 'memo' => 'Penyetoran kas laci kasir ke brankas'],
                ]
            ],
            'TARIK_BANK_BRANKAS' => [
                'label' => 'Tarik Tunai Bank untuk Kas Toko (Brankas)',
                'description' => 'Mengambil dana dari rekening bank untuk modal kas brankas toko',
                'payment_source' => true,
                'entries' => [
                    ['code' => '10110', 'side' => 'DEBIT', 'memo' => 'Kas masuk brankas hasil penarikan tunai bank'],
                    ['type' => 'payment_source', 'side' => 'KREDIT', 'memo' => 'Penarikan tunai rekening bank toko'],
                ]
            ],
            'MODAL_MASUK' => [
                'label' => 'Suntikan / Tambahan Modal Pemilik',
                'description' => 'Penyetoran dana modal segar dari pemilik ke kas/bank toko',
                'payment_source' => true,
                'entries' => [
                    ['type' => 'payment_source', 'side' => 'DEBIT', 'memo' => 'Penerimaan dana setoran modal pemilik'],
                    ['code' => '30100', 'side' => 'KREDIT', 'memo' => 'Setoran penambahan modal pemilik'],
                ]
            ],
            'PRIVE_PEMILIK' => [
                'label' => 'Prive / Penarikan Pribadi Pemilik',
                'description' => 'Pengambilan kas/bank oleh pemilik untuk keperluan pribadi di luar gaji',
                'payment_source' => true,
                'entries' => [
                    ['code' => '30300', 'side' => 'DEBIT', 'memo' => 'Penarikan dana pribadi (Prive) pemilik'],
                    ['type' => 'payment_source', 'side' => 'KREDIT', 'memo' => 'Pengeluaran kas/bank untuk prive pemilik'],
                ]
            ],
            'BIAYA_ADM_BANK' => [
                'label' => 'Biaya Administrasi Bank Bulanan',
                'description' => 'Pemotongan biaya admin rutin bulanan dari rekening bank toko',
                'payment_source' => true,
                'entries' => [
                    ['code' => '60900', 'side' => 'DEBIT', 'memo' => 'Beban administrasi bulanan rekening bank'],
                    ['type' => 'payment_source', 'side' => 'KREDIT', 'memo' => 'Pemotongan saldo rekening bank'],
                ]
            ],
            'PENDAPATAN_BUNGA_BANK' => [
                'label' => 'Pendapatan Bunga Bank Bulanan',
                'description' => 'Penerimaan bagi hasil / bunga dari bank yang masuk ke rekening',
                'payment_source' => true,
                'entries' => [
                    ['type' => 'payment_source', 'side' => 'DEBIT', 'memo' => 'Penerimaan pendapatan bunga bank'],
                    ['code' => '40500', 'side' => 'KREDIT', 'memo' => 'Pengakuan pendapatan bunga rekening bank'],
                ]
            ],
        ];
    }

    public function index(Request $request)
    {
        $branchId = $request->get('branch_id', auth()->user()->branch_id ?? 1);
        
        $journals = Journal::with(['entries.account', 'creator', 'branch'])
            ->where('branch_id', $branchId)
            ->where('source_type', 'MANUAL')
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15);

        $branches = Branch::all();

        return view('accounting.journals.index', compact('journals', 'branches', 'branchId'));
    }

    public function create()
    {
        $templates = $this->getTemplates();
        $branches = Branch::all();
        
        // Sumber dana kas/bank
        $paymentAccounts = ChartOfAccount::whereIn('account_code', ['10110', '10200', '10210', '10220', '10230', '10240'])
            ->where('is_active', 1)
            ->get();

        $allCoas = ChartOfAccount::where('is_active', 1)->get()->keyBy('account_code');

        return view('accounting.journals.create', compact('templates', 'branches', 'paymentAccounts', 'allCoas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'transaction_date' => 'required|date',
            'template_key' => 'required|string',
            'amount' => 'required|numeric|min:1',
            'payment_account_code' => 'nullable|string',
            'notes' => 'nullable|string|max:500',
        ]);

        $templates = $this->getTemplates();
        if (!isset($templates[$request->template_key])) {
            return back()->with('error', 'Template transaksi tidak valid.')->withInput();
        }

        $template = $templates[$request->template_key];
        $txDate = \Carbon\Carbon::parse($request->transaction_date);

        // 1. Cek apakah periode akuntansi sudah di-closing
        $isClosed = AccountingPeriod::where('branch_id', $request->branch_id)
            ->where('period_year', $txDate->year)
            ->where('period_month', $txDate->month)
            ->where('status', 'CLOSED')
            ->exists();

        if ($isClosed) {
            return back()->with('error', 'Transaksi DITOLAK: Periode ' . $txDate->format('F Y') . ' untuk cabang ini sudah ditutup buku.')->withInput();
        }

        DB::beginTransaction();
        try {
            // 2. Generate Nomor Voucher Jurnal Unik (JRN-MAN-YYMMDD-XXXX)
            $prefix = 'JRN-MAN-' . $txDate->format('ymd') . '-';
            $lastJournal = Journal::where('voucher_no', 'like', $prefix . '%')->orderBy('id', 'desc')->first();
            $nextSeq = $lastJournal ? ((int)substr($lastJournal->voucher_no, -4) + 1) : 1;
            $voucherNo = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);

            // 3. Simpan Header Jurnal
            $journal = Journal::create([
                'branch_id' => $request->branch_id,
                'voucher_no' => $voucherNo,
                'transaction_date' => $request->transaction_date,
                'source_type' => 'MANUAL',
                'reference_no' => null,
                'notes' => $request->notes ?? $template['label'],
                'created_by' => auth()->id(),
            ]);

            // 4. Siapkan & Simpan Detail Entri
            $amount = (float)$request->amount;
            $allCoas = ChartOfAccount::where('is_active', 1)->get()->keyBy('account_code');

            foreach ($template['entries'] as $entryDef) {
                $accountCode = ($entryDef['type'] ?? '') === 'payment_source' 
                    ? $request->payment_account_code 
                    : $entryDef['code'];

                $coa = $allCoas[$accountCode] ?? null;
                if (!$coa) {
                    throw new \Exception("Akun perkiraan dengan kode {$accountCode} tidak ditemukan.");
                }

                $debit = ($entryDef['side'] === 'DEBIT') ? $amount : 0;
                $credit = ($entryDef['side'] === 'KREDIT') ? $amount : 0;

                JournalEntry::create([
                    'journal_id' => $journal->id,
                    'account_id' => $coa->id,
                    'debit' => $debit,
                    'credit' => $credit,
                    'memo' => $entryDef['memo'] . ($request->notes ? ' - ' . $request->notes : ''),
                ]);
            }

            DB::commit();
            return redirect()->route('akunting.journal.index', ['branch_id' => $request->branch_id])
                ->with('success', "Jurnal {$voucherNo} berhasil disimpan dan otomatis balance!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan jurnal: ' . $e->getMessage())->withInput();
        }
    }
}