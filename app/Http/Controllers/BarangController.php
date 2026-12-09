<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\JejakPerubahan;
use Illuminate\Http\Request;

class BarangController extends Controller
{
    public function index()
    {
        $barangs = Barang::orderBy('nama')->get();
        return view('barang.index', compact('barangs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode' => 'required|string|max:20|unique:barang,kode',
            'nama' => 'required|string|max:100',
            'kategori' => 'required|string|max:50',
            'satuan' => 'required|string|max:30',
            'harga_beli' => 'required|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0',
            'stok_minimum' => 'required|integer|min:0',
        ], [
            'kode.unique' => 'Kode barcode sudah terdaftar! Gunakan kode barcode yang unik.'
        ]);

        $otorisasiKhusus = auth()->user()->peran === 'pemilik' && $request->boolean('otorisasi_khusus');
        if ((float)$request->harga_jual < (float)$request->harga_beli && !$otorisasiKhusus) {
            return back()->withInput()->with(
                'error',
                'Ditolak! Harga jual (Rp' . number_format($request->harga_jual, 0, ',', '.') . ') lebih rendah dari harga beli (Rp' . number_format($request->harga_beli, 0, ',', '.') . ') tanpa otorisasi khusus.'
            );
        }

        $barang = Barang::create([
            'kode' => $request->kode,
            'nama' => $request->nama,
            'kategori' => $request->kategori,
            'satuan' => $request->satuan,
            'harga_beli' => $request->harga_beli,
            'harga_jual' => $request->harga_jual,
            'stok' => $request->stok,
            'stok_minimum' => $request->stok_minimum,
            'aktif' => 1,
        ]);

        JejakPerubahan::catat('barang', 'TAMBAH_BARANG', null, $barang->toArray(), "Tambah barang {$barang->nama}");

        return back()->with('sukses', 'Barang baru berhasil ditambahkan.');
    }

    public function update(Request $request, $kode)
    {
        $barang = Barang::findOrFail($kode);
        $request->validate([
            'nama' => 'required|string|max:100',
            'kategori' => 'required|string|max:50',
            'satuan' => 'required|string|max:30',
            'harga_beli' => 'required|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0',
            'stok_minimum' => 'required|integer|min:0',
        ]);

        $otorisasiKhusus = auth()->user()->peran === 'pemilik' && $request->boolean('otorisasi_khusus');
        if ((float)$request->harga_jual < (float)$request->harga_beli && !$otorisasiKhusus) {
            return back()->withInput()->with(
                'error',
                'Ditolak! Harga jual (Rp' . number_format($request->harga_jual, 0, ',', '.') . ') lebih rendah dari harga beli (Rp' . number_format($request->harga_beli, 0, ',', '.') . ') tanpa otorisasi khusus.'
            );
        }

        $lama = $barang->only(['nama', 'kategori', 'satuan', 'harga_beli', 'harga_jual', 'stok_minimum']);

        $barang->update([
            'nama' => $request->nama,
            'kategori' => $request->kategori,
            'satuan' => $request->satuan,
            'harga_beli' => $request->harga_beli,
            'harga_jual' => $request->harga_jual,
            'stok_minimum' => $request->stok_minimum,
        ]);

        $baru = $barang->only(['nama', 'kategori', 'satuan', 'harga_beli', 'harga_jual', 'stok_minimum']);
        JejakPerubahan::catat('barang', 'UPDATE_BARANG', $lama, $baru, "Edit master barang {$barang->kode} - {$barang->nama}");

        return back()->with('sukses', "Data barang {$barang->nama} berhasil diperbarui.");
    }

    public function updateHarga(Request $request, $kode)
    {
        $barang = Barang::findOrFail($kode);
        $request->validate([
            'harga_jual' => 'required|numeric|min:0',
            'stok_minimum' => 'required|integer|min:0',
        ]);

        $otorisasiKhusus = auth()->user()->peran === 'pemilik' && $request->boolean('otorisasi_khusus');
        if ((float)$request->harga_jual < (float)$barang->harga_beli && !$otorisasiKhusus) {
            return back()->withInput()->with(
                'error',
                'Ditolak! Harga jual (Rp' . number_format($request->harga_jual, 0, ',', '.') . ') lebih rendah dari harga beli (Rp' . number_format($barang->harga_beli, 0, ',', '.') . ') tanpa otorisasi khusus.'
            );
        }

        $lama = [
            'harga_beli' => $barang->harga_beli,
            'harga_jual' => $barang->harga_jual,
            'stok_minimum' => $barang->stok_minimum,
        ];

        $barang->update([
            'harga_jual' => $request->harga_jual,
            'stok_minimum' => $request->stok_minimum,
        ]);

        $baru = [
            'harga_beli' => $barang->harga_beli,
            'harga_jual' => $barang->harga_jual,
            'stok_minimum' => $barang->stok_minimum,
        ];

        JejakPerubahan::catat('barang', 'UPDATE_HARGA', $lama, $baru, "Pembaruan cepat harga jual {$barang->nama}");

        return back()->with('sukses', "Harga jual {$barang->nama} berhasil diperbarui.");
    }

    public function opname(Request $request, $kode)
    {
        $barang = Barang::findOrFail($kode);
        $request->validate([
            'stok_fisik' => 'required|integer|min:0',
            'alasan' => 'required|string|max:255',
        ]);

        $stokLama = (int)$barang->stok;
        $stokBaru = (int)$request->stok_fisik;
        $selisih = $stokBaru - $stokLama;

        $barang->update(['stok' => $stokBaru]);

        JejakPerubahan::catat(
            'barang',
            'STOCK_OPNAME',
            "stok={$stokLama}",
            "stok={$stokBaru} (selisih: " . ($selisih >= 0 ? "+{$selisih}" : $selisih) . ")",
            "Stock Opname {$barang->nama}: {$request->alasan}"
        );

        return back()->with('sukses', "Stock opname {$barang->nama} dicatat (Stok: {$stokLama} -> {$stokBaru}).");
    }

    public function toggleStatus($kode)
    {
        $barang = Barang::findOrFail($kode);
        $statusLama = (int)$barang->aktif;
        $statusBaru = $statusLama === 1 ? 0 : 1;

        $barang->update(['aktif' => $statusBaru]);

        JejakPerubahan::catat(
            'barang',
            'UBAH_STATUS',
            "aktif={$statusLama}",
            "aktif={$statusBaru}",
            "Ubah status barang {$barang->nama}"
        );

        return back()->with('sukses', 'Status aktif barang berhasil diubah.');
    }

    public function labelRak(Request $request)
    {
        $query = Barang::where('aktif', 1)->orderBy('kategori')->orderBy('nama');
        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }
        $barangs = $query->get();
        $kategoris = Barang::where('aktif', 1)->distinct()->pluck('kategori');

        return view('barang.label', compact('barangs', 'kategoris'));
    }
}