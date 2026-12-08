<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\JejakPerubahan;
use App\Models\Penerimaan;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $dari = $request->dari ?? now()->startOfMonth()->toDateString();
        $sampai = $request->sampai ?? now()->toDateString();

        $transaksis = Transaksi::with('shift.kasir')
            ->whereBetween('waktu', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
            ->latest('waktu')
            ->get();

        $trxIds = $transaksis->pluck('id');
        $totalOmzet = $transaksis->sum('total');
        $totalDiskon = $transaksis->sum('diskon');

        $totalHpp = DetailTransaksi::whereIn('transaksi_id', $trxIds)
            ->sum(DB::raw('harga_beli * jumlah'));

        $labaKotor = $totalOmzet - $totalHpp;
        $marginPersen = $totalOmzet > 0 ? round(($labaKotor / $totalOmzet) * 100, 1) : 0;

        $produkTerlaris = DetailTransaksi::with('barang')
            ->whereIn('transaksi_id', $trxIds)
            ->select(
                'kode_barang',
                DB::raw('SUM(jumlah) as total_qty'),
                DB::raw('SUM(harga_satuan * jumlah) as total_penjualan'),
                DB::raw('SUM((harga_satuan - harga_beli) * jumlah) as total_laba')
            )
            ->groupBy('kode_barang')
            ->orderByDesc('total_qty')
            ->take(10)
            ->get();

        $utangPemasok = Penerimaan::with('pemasok')
            ->where('status_bayar', 'utang')
            ->orderBy('jatuh_tempo')
            ->get();

        $stokKritis = Barang::whereColumn('stok', '<=', 'stok_minimum')->get();
        $jejakPerubahan = JejakPerubahan::with('pengguna')->latest('waktu')->take(40)->get();
        $rekapShift = Shift::with('kasir')->latest('waktu_buka')->take(15)->get();

        return view('laporan.index', compact(
            'dari', 'sampai', 'transaksis', 'totalOmzet', 'totalHpp',
            'labaKotor', 'marginPersen', 'totalDiskon', 'produkTerlaris',
            'utangPemasok', 'stokKritis', 'jejakPerubahan', 'rekapShift'
        ));
    }

    public function exportCsv(Request $request)
    {
        $dari = $request->dari ?? now()->startOfMonth()->toDateString();
        $sampai = $request->sampai ?? now()->toDateString();

        $transaksis = Transaksi::with(['shift.kasir', 'details'])
            ->whereBetween('waktu', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
            ->orderBy('waktu')
            ->get();

        $filename = "laporan-sinar-mart-{$dari}-sd-{$sampai}.csv";

        return response()->streamDownload(function () use ($transaksis) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No Transaksi', 'Waktu', 'Kasir', 'Metode Bayar', 'Subtotal', 'Diskon', 'Total Omzet', 'Total HPP', 'Laba Kotor']);

            foreach ($transaksis as $t) {
                $hpp = $t->details->sum(fn ($d) => $d->harga_beli * $d->jumlah);
                $laba = $t->total - $hpp;
                fputcsv($out, [
                    $t->no_transaksi,
                    $t->waktu,
                    $t->shift->kasir->nama ?? '-',
                    strtoupper($t->metode_bayar),
                    $t->subtotal,
                    $t->diskon,
                    $t->total,
                    $hpp,
                    $laba,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}