<?php

namespace App\Http\Controllers;

use App\Models\JejakPerubahan;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function index()
    {
        $shiftAktif = Shift::where('terkunci', 0)->whereNull('waktu_tutup')->latest('waktu_buka')->first();
        $riwayatShift = Shift::with('kasir')->latest('waktu_buka')->take(15)->get();

        $ringkasanAktif = null;
        if ($shiftAktif) {
            $tunai = Transaksi::where('shift_id', $shiftAktif->id)->where('metode_bayar', 'tunai')->sum('total');
            $trxIds = Transaksi::where('shift_id', $shiftAktif->id)->pluck('id');
            $returTunai = Retur::whereIn('transaksi_id', $trxIds)
                ->where('status', 'disetujui')
                ->where('tindakan', 'uang_kembali')
                ->with('barang')
                ->get()
                ->sum(fn ($r) => ($r->barang->harga_jual ?? 0) * $r->jumlah);

            $ringkasanAktif = [
                'tunai' => $tunai,
                'retur_tunai' => $returTunai,
                'kas_sistem' => (float)$shiftAktif->modal_awal + (float)$tunai - (float)$returTunai,
            ];
        }

        return view('shift.index', compact('shiftAktif', 'riwayatShift', 'ringkasanAktif'));
    }

    public function buka(Request $request)
    {
        $request->validate(['modal_awal' => 'required|numeric|min:0']);

        $adaTerbuka = Shift::where('terkunci', 0)->whereNull('waktu_tutup')->exists();
        if ($adaTerbuka) {
            return back()->with('error', 'Ditolak! Masih ada shift yang berstatus TERBUKA. Tutup shift aktif dulu.');
        }

        $shift = Shift::create([
            'kasir_id' => auth()->id(),
            'waktu_buka' => now(),
            'modal_awal' => $request->modal_awal,
            'terkunci' => 0,
        ]);

        JejakPerubahan::catat('shift', 'BUKA_SHIFT', null, $shift->toArray(), "Buka shift modal Rp" . number_format($request->modal_awal, 0, ',', '.'));

        return redirect()->route('pos.index')->with('sukses', 'Shift kasir berhasil dibuka!');
    }

    public function tutup(Request $request, $id)
    {
        $shift = Shift::findOrFail($id);
        $request->validate(['uang_fisik' => 'required|numeric|min:0']);

        $tunai = Transaksi::where('shift_id', $shift->id)->where('metode_bayar', 'tunai')->sum('total');
        $trxIds = Transaksi::where('shift_id', $shift->id)->pluck('id');
        $returTunai = Retur::whereIn('transaksi_id', $trxIds)
            ->where('status', 'disetujui')
            ->where('tindakan', 'uang_kembali')
            ->with('barang')
            ->get()
            ->sum(fn ($r) => ($r->barang->harga_jual ?? 0) * $r->jumlah);

        $kasSistem = (float)$shift->modal_awal + (float)$tunai - (float)$returTunai;
        $uangFisik = (float)$request->uang_fisik;
        $selisih = $uangFisik - $kasSistem;

        if ($selisih != 0 && empty($request->catatan_klarifikasi)) {
            return back()->with('error', 'Terdapat selisih kas! Wajib mengisi catatan klarifikasi sebelum mengunci shift.');
        }

        $shift->update([
            'waktu_tutup' => now(),
            'uang_fisik' => $uangFisik,
            'selisih' => $selisih,
            'terkunci' => 1,
            'catatan_klarifikasi' => $request->catatan_klarifikasi,
        ]);

        JejakPerubahan::catat('shift', 'TUTUP_SHIFT', 'terkunci=0', 'terkunci=1', "Tutup shift. Selisih kas: Rp{$selisih}");

        return back()->with('sukses', 'Shift berhasil ditutup dan dikunci.');
    }
}