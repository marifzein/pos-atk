<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuitansi Pelunasan - {{ $transaction->no_nota }}</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            color: #000;
            background-color: #fff;
            margin: 0;
            padding: 20px 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            min-height: 100vh;
        }

        .receipt-container {
            width: 78mm;
            max-width: 100%;
            padding: 10px;
            margin: 0 auto;
            box-sizing: border-box;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }

        .header-title {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 2px;
            text-transform: uppercase;
        }

        .branch-title {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 2px;
            text-transform: uppercase;
        }

        .branch-info {
            font-size: 10px;
            line-height: 1.2;
            margin-bottom: 6px;
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
            line-height: 1.3;
        }

        .btn-print {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 8px 18px;
            font-family: sans-serif;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            border-radius: 6px;
            margin-top: 15px;
        }

        .btn-print:hover {
            background-color: #e2e8f0;
        }

        @media print {
            body {
                padding: 0;
                display: block;
            }
            .receipt-container {
                width: 100%;
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="receipt-container">
        <!-- HEADER IDENTITAS CABANG -->
        <div class="text-center">
            <div class="header-title">CAHAYA BUSUR GROUP</div>
            <div class="branch-title">{{ $transaction->branch->nama_cabang ?? $transaction->branch->name ?? 'TEUKU UMAR' }}</div>
            <div class="branch-info">
                {{ $transaction->branch->alamat ?? 'Jl. Teuku Umar No. 67, Kadipaten - Bojonegoro' }}<br>
                Telp: {{ $transaction->branch->telepon ?? '087627125' }}
            </div>
        </div>

        <div class="divider"></div>

        <!-- INFO TRANSAKSI & PELANGGAN -->
        <div>
            <div class="row">
                <span>Nota Ref :</span>
                <span class="font-bold">{{ $transaction->no_nota }}</span>
            </div>
            @if($transaction->order)
            <div class="row">
                <span>Ref SP   :</span>
                <span>{{ $transaction->order->no_pesanan }}</span>
            </div>
            @endif
            <div class="row">
                <span>Tgl Lunas:</span>
                <span>{{ now()->format('d-m-Y H:i') }}</span>
            </div>
            <div class="row">
                <span>Pelanggan:</span>
                <span>{{ $transaction->customer->nama ?? $transaction->customer_name_manual ?? 'Umum' }}</span>
            </div>
            <div class="row">
                <span>Kasir    :</span>
                <span>{{ auth()->user()->name }}</span>
            </div>
        </div>

        <div class="divider"></div>

        <!-- RINCIAN PEMBAYARAN KASBON -->
        <div>
            <div class="row">
                <span>TOTAL ORDER</span>
                <span class="font-bold">{{ number_format($transaction->grand_total, 0, ',', '.') }}</span>
            </div>
            <div class="row">
                <span>Uang Muka / Sudah Bayar</span>
                <span>-{{ number_format(($transaction->grand_total - ($payment->nominal ?? 0)), 0, ',', '.') }}</span>
            </div>
            <div class="row font-bold">
                <span>Sisa Pelunasan Kasbon</span>
                <span>{{ number_format($payment->nominal ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="divider"></div>

        <div>
            <div class="row">
                <span>Bayar Pelunasan ({{ strtoupper($payment->metode_pembayaran ?? 'CASH') }})</span>
                <span class="font-bold">{{ number_format($payment->nominal ?? 0, 0, ',', '.') }}</span>
            </div>
            <div class="row">
                <span>Kembalian</span>
                <span>0</span>
            </div>
        </div>

        <div class="divider"></div>

        <!-- STATUS AKHIR -->
        <div class="text-center font-bold" style="margin-top: 6px;">
            Status: LUNAS (SELESAI)
        </div>
        <div class="text-center" style="font-size: 10px; margin-top: 4px;">
            Barang yang sudah dibeli tidak dapat ditukar kembali
        </div>

        <!-- TOMBOL CETAK -->
        <div class="text-center no-print">
            <button class="btn-print" onclick="window.print()">Cetak Struk</button>
        </div>
    </div>

</body>
</html>