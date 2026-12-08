<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\JejakPerubahan;
use App\Models\Retur;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturController extends Controller
{
    public function index()
    {
        $returs = Retur::with(['transaksi', 'barang'])->latest('id')->get();
        $transaksis = Transaksi::latest('waktu')->take(25)->get();
        $barangs = Barang::orderBy('nama')->get();

        return view('retur.index', compact('returs', 'transaksis', 'barangs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'no_transaksi' => 'required|string',
            'kode_barang' => 'required|exists:barang,kode',
            'jumlah' => 'required|integer|min:1',
            'tindakan' => 'required|in:uang_kembali,tukar_barang',
            'layak_jual' => 'required|in:0,1',
            'alasan' => 'required|string|max:255',
        ]);

        $transaksi = Transaksi::where('no_transaksi', $request->no_transaksi)->first();
        if (!$transaksi) {
            return back()->with('error', 'Nomor transaksi / struk tidak ditemukan!');
        }

        if (Carbon::parse($transaksi->waktu)->diffInDays(now()) > 7) {
            return back()->with('error', 'Batas waktu retur maksimal 7 hari telah terlewati!');
        }

        $detail = DetailTransaksi::where('transaksi_id', $transaksi->id)
            ->where('kode_barang', $request->kode_barang)
            ->first();

        if (!$detail || (int)$request->jumlah > (int)$detail->jumlah) {
            return back()->with('error', 'Barang tidak ada di struk tersebut atau jumlah retur melebihi jumlah beli!');
        }

        $noRetur = 'RTR-' . date('Ymd') . '-' . str_pad(Retur::count() + 1, 4, '0', STR_PAD_LEFT);

        $retur = Retur::create([
            'no_retur' => $noRetur,
            'transaksi_id' => $transaksi->id,
            'kode_barang' => $request->kode_barang,
            'jumlah' => $request->jumlah,
            'alasan' => $request->alasan,
            'tindakan' => $request->tindakan,
            'layak_jual' => (int)$request->layak_jual,
            'status' => 'menunggu',
        ]);

        JejakPerubahan::catat('retur', 'AJUKAN_RETUR', null, $retur->toArray(), "Pengajuan retur {$noRetur} menunggu persetujuan Pemilik");

        return back()->with('peringatan', "Pengajuan retur {$noRetur} berhasil dicatat (Menunggu persetujuan Pemilik).");
    }

    public function verifikasi(Request $request, $id)
    {
        $retur = Retur::with('barang')->findOrFail($id);

        DB::transaction(function () use ($request, $retur) {
            if ($request->aksi === 'setujui') {
                if ((int)$retur->layak_jual === 1 && $retur->barang) {
                    $retur->barang->increment('stok', (int)$retur->jumlah);
                }
                $retur->update([
                    'status' => 'disetujui',
                    'disetujui_oleh' => auth()->id(),
                ]);
                JejakPerubahan::catat('retur', 'SETUJUI_RETUR', 'menunggu', 'disetujui', "Pemilik menyetujui retur {$retur->no_retur}");
            } else {
                $retur->update([
                    'status' => 'ditolak',
                    'disetujui_oleh' => auth()->id(),
                ]);
                JejakPerubahan::catat('retur', 'TOLAK_RETUR', 'menunggu', 'ditolak', "Pemilik menolak retur {$retur->no_retur}");
            }
        });

        return back()->with('sukses', 'Status persetujuan retur berhasil disimpan.');
    }
}