<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductImportController extends Controller
{
    public function index()
    {
        return view('products.import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls'
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu!',
            'file.mimes'    => 'Format file harus berupa .xlsx atau .xls!'
        ]);

        $spreadsheet = IOFactory::load($request->file('file'));
        $rows = $spreadsheet->getActiveSheet()->toArray();

        // Hapus header baris 1
        array_shift($rows);

        $berhasil = 0;
        $gagal = [];
        $branchId = Auth::user()->branch_id ?? 1;

        DB::beginTransaction();

        try {
            foreach ($rows as $index => $row) {
                $baris = $index + 2;

                // Skip baris jika kosong
                if (empty(array_filter($row))) {
                    continue;
                }

                /*
                ============================================================
                FORMAT EXCEL (produk-cahaya-busur.xlsx)
                0 = barcode
                1 = nama
                2 = merk
                3 = type(barang/jasa)
                4 = satuan
                5 = harga beli(harga modal utk jasa)
                6 = harga jual
                7 = harga jual bisa diubah petugas (ya/tidak)
                8 = stock
                9 = catatan
                ============================================================
                */

                $nama = trim($row[1] ?? '');

                // Skip jika baris catatan pembantu di bawah tabel Excel
                if (empty($nama) || strtolower($nama) === 'catatan' || preg_match('/^\d+\./', $nama)) {
                    continue;
                }

                $barcode        = trim($row[0] ?? '');
                $brand          = trim($row[2] ?? '');
                $typeRaw        = strtolower(trim($row[3] ?? 'barang'));
                $type           = in_array($typeRaw, ['barang', 'jasa']) ? $typeRaw : 'barang';
                $satuan         = trim($row[4] ?? '') ?: 'pcs';

                // Bersihkan karakter koma/titik pada angka
                $hargaBeliStr   = str_replace([',', '.'], '', (string)($row[5] ?? 0));
                $hargaBeli      = is_numeric($hargaBeliStr) ? (int)$hargaBeliStr : 0;

                $hargaJualStr   = str_replace([',', '.'], '', (string)($row[6] ?? 0));
                $hargaJual      = is_numeric($hargaJualStr) ? (int)$hargaJualStr : 0;

                $customPriceRaw = strtolower(trim($row[7] ?? 't'));
                $isCustomPrice  = in_array($customPriceRaw, ['y', 'ya', '1', 'true']) ? 1 : 0;

                $stockStr       = str_replace([',', '.'], '', (string)($row[8] ?? 0));
                $stock          = is_numeric($stockStr) ? (int)$stockStr : 0;

                $catatan        = trim($row[9] ?? '');

                // VALIDASI DATA MINIMAL
                if ($nama == '') {
                    $gagal[] = "Baris {$baris}: Nama barang/jasa kosong.";
                    continue;
                }

                // Cek duplikasi Barcode (jika barcode diisi)
                if ($barcode != '' && Product::where('barcode', $barcode)->exists()) {
                    $gagal[] = "Baris {$baris}: Barcode <b>{$barcode}</b> sudah ada di database.";
                    continue;
                }

                // Generate SKU otomatis unik
                $sku = $barcode != '' ? $barcode : (($type === 'jasa' ? 'JS' : 'BRG') . '-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4)));

                // INSERT KE TABEL products
                $product = Product::create([
                    'barcode'         => $barcode ?: null,
                    'sku'             => $sku,
                    'name'            => $nama,
                    'brand'           => $brand ?: null,
                    'type'            => $type,
                    'satuan'          => $satuan,
                    'purchase_price'  => $hargaBeli,
                    'price'           => $hargaJual,
                    'is_custom_price' => $isCustomPrice,
                    'stock'           => $stock,
                    'min_stock'       => 5,
                    'is_active'       => 1,
                    'catatan'         => $catatan ?: null,
                ]);

                // INSERT KE TABEL product_stocks (Stok Cabang Aktif)
                ProductStock::create([
                    'product_id' => $product->id,
                    'branch_id'  => $branchId,
                    'stock'      => $stock,
                    'min_stock'  => 5,
                ]);

                $berhasil++;
            }

            DB::commit();

            return back()->with([
                'success' => "{$berhasil} produk berhasil diimport!",
                'import_result' => [
                    'berhasil' => $berhasil,
                    'gagal'    => $gagal
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses data: ' . $e->getMessage());
        }
    }
}