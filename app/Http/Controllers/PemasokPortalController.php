<?php

namespace App\Http\Controllers;

use App\Models\Penerimaan;
use App\Models\PesananRestok;

class PemasokPortalController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $pesanans = PesananRestok::with('barang')
            ->where('pemasok_id', $user->pemasok_id)
            ->latest('id')
            ->get();

        $penerimaans = Penerimaan::with(['pemasok', 'details.barang'])
            ->where('pemasok_id', $user->pemasok_id)
            ->latest('id')
            ->get();

        $totalFaktur = $penerimaans->count();
        $totalMenunggu = $penerimaans->where('status_verifikasi', 'menunggu')->count();
        $totalUtang = $penerimaans->where('status_bayar', 'utang')->count();
        $totalLunas = $penerimaans->where('status_bayar', 'tunai')->count();

        return view('pemasok.portal', compact(
            'user', 'pesanans', 'penerimaans', 'totalFaktur',
            'totalMenunggu', 'totalUtang', 'totalLunas'
        ));
    }
}