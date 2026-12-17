@extends('layouts.app')

@section('title', 'Import Produk dari Excel')

@section('content')
<div class="max-w-4xl mx-auto p-4 md:p-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Import Produk dari Excel</h1>
            <p class="text-sm text-slate-500 mt-1">Unggah file master produk Excel (.xlsx) untuk ditambahkan ke katalog & stok cabang.</p>
        </div>
        <a href="{{ route('products.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-xs transition">
            <i class="ri-arrow-left-line"></i> Kembali ke Produk
        </a>
    </div>

    @if(session('error'))
        <div class="p-4 mb-5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-sm">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
        <!-- Informasi Format Kolom Excel -->
        <div class="p-4 bg-indigo-50/60 border border-indigo-100 rounded-xl text-xs text-indigo-950 space-y-2">
            <span class="font-bold flex items-center gap-1.5 text-indigo-800 uppercase tracking-wide">
                <i class="ri-information-line text-sm"></i> Petunjuk Kolom File Excel:
            </span>
            <ul class="list-disc list-inside space-y-1 text-slate-600 pl-1">
                <li>Kolom <strong>A:</strong> barcode <em>(boleh kosong)</em></li>
                <li>Kolom <strong>B:</strong> nama produk <em>(wajib diisi)</em></li>
                <li>Kolom <strong>C:</strong> merk <em>(boleh kosong)</em></li>
                <li>Kolom <strong>D:</strong> type (<code>barang</code> atau <code>jasa</code>)</li>
                <li>Kolom <strong>E:</strong> satuan (contoh: <code>pcs</code>, <code>hal</code>, <code>rim</code>)</li>
                <li>Kolom <strong>F & G:</strong> harga beli & harga jual</li>
                <li>Kolom <strong>H:</strong> harga bisa diubah kasir? (<code>y</code> = ya, <code>t</code> = tidak)</li>
                <li>Kolom <strong>I:</strong> stock awal cabang</li>
                <li>Kolom <strong>J:</strong> catatan <em>(boleh kosong)</em></li>
            </ul>
        </div>

        @if(session('success'))
            <div class="p-4 mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm font-semibold">
                <i class="ri-checkbox-circle-line text-lg align-middle"></i> {{ session('success') }}
            </div>
        @endif

        @if(session('import_result') && count(session('import_result')['gagal']) > 0)
            <div class="p-4 mb-5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs space-y-1">
                <strong class="font-bold text-sm block mb-1">Daftar Baris yang Gagal Diimpor:</strong>
                @foreach(session('import_result')['gagal'] as $pesanGagal)
                    <div>{!! $pesanGagal !!}</div>
                @endforeach
            </div>
        @endif

        <!-- Form Upload -->
        <form action="{{ route('products.import.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Pilih File Excel (.xlsx / .xls / .csv)
                </label>
                <input 
                    type="file" 
                    name="file" 
                    accept=".xlsx,.xls,.csv" 
                    required
                    class="block w-full text-sm text-slate-500
                        file:mr-4 file:py-2.5 file:px-4
                        file:rounded-xl file:border-0
                        file:text-xs file:font-bold
                        file:bg-indigo-50 file:text-indigo-700
                        hover:file:bg-indigo-100
                        border border-slate-300 rounded-xl cursor-pointer p-2"
                >
                @error('file_excel')
                    <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t">
                <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-md text-sm transition flex items-center gap-2">
                    <i class="ri-upload-cloud-2-line text-lg"></i>
                    <span>Mulai Import Data</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection