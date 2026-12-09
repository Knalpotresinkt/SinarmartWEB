<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailPenerimaan;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\PesananRestok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengadaanController extends Controller
{
    public function index()
    {
        $stokMenipis = Barang::whereColumn('stok', '<=', 'stok_minimum')->where('aktif', 1)->get();
        $barangs = Barang::where('aktif', 1)->orderBy('nama')->get();
        $pemasoks = Pemasok::orderBy('nama')->get();
        $pesanans = PesananRestok::with(['pemasok', 'barang'])->latest('id')->get();
        $penerimaans = Penerimaan::with(['pemasok', 'details.barang'])->latest('id')->get();

        return view('pengadaan.index', compact('stokMenipis', 'barangs', 'pemasoks', 'pesanans', 'penerimaans'));
    }

    public function storePemasok(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:100',
            'kontak' => 'required|string|max:50',
        ]);

        $pemasok = Pemasok::create($request->only('nama', 'kontak'));
        JejakPerubahan::catat('pemasok', 'TAMBAH_PEMASOK', null, $pemasok->toArray(), "Tambah pemasok {$pemasok->nama}");

        return back()->with('sukses', 'Pemasok baru berhasil ditambahkan.');
    }

    public function storePesanan(Request $request)
    {
        $request->validate([
            'pemasok_id' => 'required|exists:pemasok,id',
            'kode_barang' => 'required|exists:barang,kode',
            'jumlah_pesan' => 'required|integer|min:1',
            'catatan' => 'nullable|string|max:255',
        ]);

        $noPesanan = 'PO-' . date('Ymd') . '-' . str_pad(PesananRestok::count() + 1, 4, '0', STR_PAD_LEFT);
        $barang = Barang::findOrFail($request->kode_barang);

        $pesanan = PesananRestok::create([
            'no_pesanan' => $noPesanan,
            'pemasok_id' => $request->pemasok_id,
            'kode_barang' => $barang->kode,
            'jumlah_pesan' => (int)$request->jumlah_pesan,
            'tanggal' => now()->toDateString(),
            'status' => 'Menunggu Penerimaan',
            'catatan' => $request->catatan,
            'dibuat_oleh' => auth()->id(),
        ]);

        JejakPerubahan::catat('pesanan_restok', 'BUAT_PESANAN_RESTOK', null, $pesanan->toArray(), "Pesanan restok {$noPesanan} ({$barang->nama} x{$request->jumlah_pesan})");

        return back()->with('sukses', "Pesanan restok {$noPesanan} berhasil dibuat dengan status Menunggu Penerimaan.");
    }

    public function storePenerimaan(Request $request)
    {
        $request->validate([
            'no_faktur' => 'required|string|max:50',
            'pemasok_id' => 'required|exists:pemasok,id',
            'status_bayar' => 'required|in:tunai,utang',
            'jatuh_tempo' => 'required_if:status_bayar,utang|nullable|date',
            'items' => 'required|array|min:1',
            'items.*.kode_barang' => 'required|exists:barang,kode',
            'items.*.jumlah_faktur' => 'required|integer|min:1',
            'items.*.jumlah_baik' => 'required|integer|min:0',
            'items.*.jumlah_rusak' => 'required|integer|min:0',
            'items.*.catatan' => 'nullable|string|max:255',
        ]);

        $adaMasalah = false;
        foreach ($request->items as $item) {
            if ((int)$item['jumlah_rusak'] > 0 || (int)$item['jumlah_baik'] !== (int)$item['jumlah_faktur']) {
                $adaMasalah = true;
                break;
            }
        }

        DB::transaction(function () use ($request, $adaMasalah) {
            $penerimaan = Penerimaan::create([
                'no_faktur' => $request->no_faktur,
                'pemasok_id' => $request->pemasok_id,
                'tanggal' => now()->toDateString(),
                'status_verifikasi' => $adaMasalah ? 'menunggu' : 'disetujui',
                'status_bayar' => $request->status_bayar,
                'jatuh_tempo' => $request->status_bayar === 'utang' ? $request->jatuh_tempo : null,
                'dibuat_oleh' => auth()->id(),
                'diverifikasi_oleh' => $adaMasalah ? null : auth()->id(),
            ]);

            foreach ($request->items as $item) {
                $barang = Barang::findOrFail($item['kode_barang']);
                DetailPenerimaan::create([
                    'penerimaan_id' => $penerimaan->id,
                    'kode_barang' => $barang->kode,
                    'jumlah_faktur' => (int)$item['jumlah_faktur'],
                    'jumlah_baik' => (int)$item['jumlah_baik'],
                    'jumlah_rusak' => (int)$item['jumlah_rusak'],
                    'catatan' => $item['catatan'] ?? null,
                ]);

                // Tandai pesanan restok yang cocok menjadi Diterima
                PesananRestok::where('pemasok_id', $request->pemasok_id)
                    ->where('kode_barang', $barang->kode)
                    ->where('status', 'Menunggu Penerimaan')
                    ->update(['status' => 'Diterima']);

                if (!$adaMasalah) {
                    $barang->increment('stok', (int)$item['jumlah_baik']);
                }
            }

            $jumlahItem = count($request->items);
            if (!$adaMasalah) {
                JejakPerubahan::catat('penerimaan', 'TERIMA_SESUAI', null, $penerimaan->toArray(), "Faktur {$request->no_faktur} ({$jumlahItem} jenis barang) sesuai & stok bertambah");
            } else {
                JejakPerubahan::catat('penerimaan', 'TERIMA_MENUNGGU_VERIFIKASI', null, $penerimaan->toArray(), "Faktur {$request->no_faktur} ({$jumlahItem} jenis barang) ada selisih/rusak, menunggu Pemilik");
            }
        });

        return back()->with(
            $adaMasalah ? 'peringatan' : 'sukses',
            $adaMasalah
                ? 'Penerimaan dicatat berstatus MENUNGGU verifikasi Pemilik karena terdapat item rusak/selisih.'
                : 'Semua item faktur sesuai dan stok barang otomatis bertambah!'
        );
    }

    public function verifikasi(Request $request, $id)
    {
        $penerimaan = Penerimaan::with('details.barang')->findOrFail($id);

        DB::transaction(function () use ($request, $penerimaan) {
            if ($request->aksi === 'setujui') {
                foreach ($penerimaan->details as $d) {
                    if ($d->barang) {
                        $d->barang->increment('stok', (int)$d->jumlah_baik);
                    }
                }
                $penerimaan->update([
                    'status_verifikasi' => 'disetujui',
                    'diverifikasi_oleh' => auth()->id(),
                ]);
                JejakPerubahan::catat('penerimaan', 'VERIFIKASI_DISETUJUI', 'menunggu', 'disetujui', "Pemilik menyetujui faktur {$penerimaan->no_faktur}");
            } else {
                $penerimaan->update([
                    'status_verifikasi' => 'ditolak',
                    'diverifikasi_oleh' => auth()->id(),
                ]);
                JejakPerubahan::catat('penerimaan', 'VERIFIKASI_DITOLAK', 'menunggu', 'ditolak', "Pemilik menolak faktur {$penerimaan->no_faktur}");
            }
        });

        return back()->with('sukses', 'Status verifikasi penerimaan berhasil diperbarui.');
    }

    public function lunasi($id)
    {
        $penerimaan = Penerimaan::findOrFail($id);
        $penerimaan->update(['status_bayar' => 'tunai']);
        JejakPerubahan::catat('penerimaan', 'LUNASI_UTANG', 'utang', 'tunai', "Pelunasan utang faktur {$penerimaan->no_faktur}");

        return back()->with('sukses', 'Status pembayaran utang pemasok telah dilunasi.');
    }
}