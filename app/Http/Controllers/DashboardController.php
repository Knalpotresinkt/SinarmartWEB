<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\Penerimaan;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Alihkan otomatis ke Portal Pemasok jika akun ber-peran pemasok
        if ($user->peran === 'pemasok') {
            return redirect()->route('pemasok.portal');
        }

        $stokMenipis = Barang::whereColumn('stok', '<=', 'stok_minimum')
            ->where('aktif', 1)
            ->get();

        $penerimaanPending = Penerimaan::with('pemasok')
            ->where('status_verifikasi', 'menunggu')
            ->get();

        $returPending = Retur::with(['transaksi', 'barang'])
            ->where('status', 'menunggu')
            ->get();

        $utangJatuhTempo = Penerimaan::with('pemasok')
            ->where('status_bayar', 'utang')
            ->whereNotNull('jatuh_tempo')
            ->whereDate('jatuh_tempo', '<=', now()->addDays(3)->toDateString())
            ->orderBy('jatuh_tempo')
            ->get();

        $shiftAktif = Shift::where('terkunci', 0)
            ->whereNull('waktu_tutup')
            ->latest('waktu_buka')
            ->first();

        $trxHariIniIds = Transaksi::whereDate('waktu', today())->pluck('id');
        $omzetHariIni = Transaksi::whereIn('id', $trxHariIniIds)->sum('total');
        $diskonHariIni = Transaksi::whereIn('id', $trxHariIniIds)->sum('diskon');
        $transaksiHariIni = $trxHariIniIds->count();

        $labaKotorHariIni = DetailTransaksi::whereIn('transaksi_id', $trxHariIniIds)
            ->sum(DB::raw('(harga_satuan - harga_beli) * jumlah')) - $diskonHariIni;

        $pendingSyncCount = count(session('antrean_sync', []));

        return view('dashboard', compact(
            'user', 'stokMenipis', 'penerimaanPending',
            'returPending', 'utangJatuhTempo', 'shiftAktif',
            'omzetHariIni', 'labaKotorHariIni',
            'transaksiHariIni', 'pendingSyncCount'
        ));
    }
}