<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\JejakPerubahan;
use App\Models\Pengguna;
use App\Models\Shift;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PenjualanController extends Controller
{
    public function index()
    {
        $shiftAktif = Shift::where('terkunci', 0)->whereNull('waktu_tutup')->latest('waktu_buka')->first();
        $barangs = Barang::where('aktif', 1)->where('stok', '>', 0)->orderBy('nama')->get();
        $kunciIdempoten = 'IDEMP-' . date('YmdHis') . '-' . Str::upper(Str::random(6));

        return view('pos.index', compact('shiftAktif', 'barangs', 'kunciIdempoten'));
    }

    public function store(Request $request)
    {
        $shiftAktif = Shift::where('terkunci', 0)->whereNull('waktu_tutup')->latest('waktu_buka')->first();
        if (!$shiftAktif) {
            return back()->with('error', 'Shift belum dibuka! Buka shift kasir terlebih dahulu.');
        }

        if ($request->kunci_idempoten) {
            $sudahAda = Transaksi::where('kunci_idempoten', $request->kunci_idempoten)->first();
            if ($sudahAda) {
                return redirect()->route('pos.struk', $sudahAda->id)
                    ->with('peringatan', 'Transaksi dengan kunci idempoten ini sudah tercatat sebelumnya (duplikasi dicegah).');
            }
        }

        $items = json_decode($request->items_json, true);
        if (!$items || count($items) === 0) {
            return back()->with('error', 'Keranjang belanja masih kosong!');
        }

        $request->validate([
            'metode_bayar' => 'required|in:tunai,qris,transfer',
            'nominal_bayar' => 'required|numeric|min:0',
            'diskon_tambahan' => 'nullable|numeric|min:0',
        ]);

        $subtotal = 0;
        foreach ($items as $item) {
            $barang = Barang::where('kode', $item['kode'])->where('aktif', 1)->first();
            if (!$barang) {
                return back()->with('error', 'Barang tidak ditemukan atau sudah dinonaktifkan.');
            }
            if ($item['qty'] > $barang->stok) {
                return back()->with('error', "Stok {$barang->nama} tidak mencukupi (tersisa: {$barang->stok}).");
            }
            $subtotal += $barang->harga_jual * $item['qty'];
        }

        $diskonOtomatis = $subtotal > 100000 ? round($subtotal * 0.05) : 0;
        $diskonTambahan = (float) ($request->diskon_tambahan ?? 0);

        if ($diskonTambahan > 0) {
            $pemilik = Pengguna::where('peran', 'pemilik')->where('aktif', 1)->first();
            $passInput = $request->password_pemilik ?? '';
            $validOtorisasi = false;

            if ($pemilik && $passInput !== '') {
                $stored = $pemilik->password_hash;
                if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$')) {
                    $validOtorisasi = Hash::check($passInput, $stored);
                } elseif (strlen($stored) === 64) {
                    $validOtorisasi = hash_equals(strtolower($stored), hash('sha256', $passInput));
                } else {
                    $validOtorisasi = ($passInput === $stored);
                }
            }

            if (!$validOtorisasi) {
                return back()->withInput()->with('error', 'Otorisasi gagal! Diskon tambahan wajib mengisi Password Pemilik yang valid.');
            }
        }

        $totalDiskon = $diskonOtomatis + $diskonTambahan;
        $totalAkhir = max(0, $subtotal - $totalDiskon);
        $nominalBayar = $request->metode_bayar === 'tunai' ? (float)$request->nominal_bayar : $totalAkhir;

        if ($request->metode_bayar === 'tunai' && $nominalBayar < $totalAkhir) {
            return back()->withInput()->with('error', 'Nominal pembayaran tunai kurang dari total belanja!');
        }

        $kembalian = max(0, $nominalBayar - $totalAkhir);
        $noTransaksi = 'TRX-' . date('Ymd') . '-' . str_pad(Transaksi::count() + 1, 4, '0', STR_PAD_LEFT);
        $kunciIdempoten = $request->kunci_idempoten ?: ('IDEMP-' . Str::uuid());

        $transaksi = DB::transaction(function () use (
            $noTransaksi, $kunciIdempoten, $shiftAktif, $subtotal, $totalDiskon,
            $totalAkhir, $request, $nominalBayar, $kembalian, $items
        ) {
            $trx = Transaksi::create([
                'no_transaksi' => $noTransaksi,
                'kunci_idempoten' => $kunciIdempoten,
                'shift_id' => $shiftAktif->id,
                'waktu' => now(),
                'subtotal' => $subtotal,
                'diskon' => $totalDiskon,
                'total' => $totalAkhir,
                'metode_bayar' => $request->metode_bayar,
                'nominal_bayar' => $nominalBayar,
                'kembalian' => $kembalian,
            ]);

            foreach ($items as $item) {
                $barang = Barang::find($item['kode']);
                DetailTransaksi::create([
                    'transaksi_id' => $trx->id,
                    'kode_barang' => $barang->kode,
                    'jumlah' => $item['qty'],
                    'harga_satuan' => $barang->harga_jual,
                    'harga_beli' => $barang->harga_beli,
                ]);
                $barang->decrement('stok', $item['qty']);
            }

            JejakPerubahan::catat('transaksi', 'PENJUALAN_LUNAS', null, $trx->toArray(), "Transaksi {$noTransaksi} total Rp{$totalAkhir}");

            return $trx;
        });

        return redirect()->route('pos.struk', $transaksi->id)->with('sukses', 'Transaksi berhasil & struk siap dicetak!');
    }

    public function struk($id)
    {
        $transaksi = Transaksi::with(['shift.kasir', 'details.barang'])->findOrFail($id);
        return view('pos.struk', compact('transaksi'));
    }

   public function riwayat(Request $request)
    {
        $query = Transaksi::with(['shift.kasir', 'details.barang'])->latest('waktu');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('no_transaksi', 'like', "%{$q}%")
                    ->orWhereHas('details.barang', fn ($b) => $b->where('nama', 'like', "%{$q}%"));
            });
        }

        if ($request->filled('dari')) {
            $query->whereDate('waktu', '>=', $request->dari);
        }

        if ($request->filled('sampai')) {
            $query->whereDate('waktu', '<=', $request->sampai);
        }

        if ($request->filled('metode_bayar')) {
            $query->where('metode_bayar', $request->metode_bayar);
        }

        $transaksis = $query->get();
        $totalNominal = $transaksis->sum('total');

        // Ambil daftar transaksi yang sudah ditandai manual oleh Pemilik
        $manualDuplikatMap = DB::table('penanda_duplikat')
            ->pluck('alasan', 'transaksi_id')
            ->toArray();

        // Deteksi otomatis pasangan transaksi diduga duplikat (kasir sama, rincian & total sama, selisih <= 5 menit)
        $autoDuplikatIds = [];
        for ($i = 0; $i < $transaksis->count(); $i++) {
            for ($j = $i + 1; $j < $transaksis->count(); $j++) {
                $a = $transaksis[$i];
                $b = $transaksis[$j];

                $kasirA = $a->shift->kasir_id ?? $a->shift_id;
                $kasirB = $b->shift->kasir_id ?? $b->shift_id;
                $rincianA = $a->details->map(fn ($d) => "{$d->kode_barang}:{$d->jumlah}")->sort()->implode('|');
                $rincianB = $b->details->map(fn ($d) => "{$d->kode_barang}:{$d->jumlah}")->sort()->implode('|');
                $selisihDetik = abs(Carbon::parse($a->waktu)->diffInSeconds(Carbon::parse($b->waktu)));

                if (
                    $kasirA === $kasirB &&
                    (float)$a->total === (float)$b->total &&
                    $rincianA === $rincianB &&
                    $selisihDetik <= 300
                ) {
                    $autoDuplikatIds[] = $a->id;
                    $autoDuplikatIds[] = $b->id;
                }
            }
        }
        $autoDuplikatIds = array_unique($autoDuplikatIds);

        return view('pos.riwayat', compact('transaksis', 'totalNominal', 'autoDuplikatIds', 'manualDuplikatMap'));
    }

    public function tandaiDuplikat(Request $request, $id)
    {
        $trx = Transaksi::findOrFail($id);

        if ($request->aksi === 'batal') {
            DB::table('penanda_duplikat')->where('transaksi_id', $trx->id)->delete();

            JejakPerubahan::catat(
                'transaksi',
                'CABUT_DUPLIKAT',
                'diduga_duplikat',
                'normal',
                "Status diduga duplikat pada {$trx->no_transaksi} dicabut oleh Pemilik"
            );

            return back()->with('sukses', "Tanda diduga duplikat pada {$trx->no_transaksi} berhasil dicabut.");
        }

        $request->validate([
            'alasan' => 'required|string|min:3|max:255',
        ], [
            'alasan.required' => 'Alasan penandaan diduga duplikat wajib diisi! Penandaan ditolak jika alasan kosong.',
            'alasan.min' => 'Alasan penandaan minimal 3 karakter.',
        ]);

        DB::table('penanda_duplikat')->updateOrInsert(
            ['transaksi_id' => $trx->id],
            [
                'alasan' => $request->alasan,
                'ditandai_oleh' => auth()->id(),
                'waktu_ditandai' => now(),
            ]
        );

        JejakPerubahan::catat(
            'transaksi',
            'TANDAI_DUPLIKAT',
            'normal',
            'diduga_duplikat',
            "Transaksi {$trx->no_transaksi} ditandai Diduga Duplikat. Alasan: {$request->alasan}"
        );

        return back()->with('peringatan', "Transaksi {$trx->no_transaksi} ditandai sebagai DIDUGA DUPLIKAT dan dicatat pada jejak perubahan.");
    }

    public function syncIndex()
    {
        $antrean = session('antrean_sync', []);
        $riwayatIdempoten = Transaksi::latest('id')->take(10)->get();
        return view('pos.sync', compact('antrean', 'riwayatIdempoten'));
    }

    public function simulasiPending()
    {
        $shiftAktif = Shift::where('terkunci', 0)->whereNull('waktu_tutup')->latest('waktu_buka')->first();
        $barang = Barang::where('aktif', 1)->where('stok', '>', 2)->first();

        if (!$shiftAktif || !$barang) {
            return back()->with('error', 'Pastikan shift aktif terbuka dan stok barang tersedia.');
        }

        $antrean = session('antrean_sync', []);
        $kunci = 'IDEMP-' . date('YmdHis') . '-' . Str::upper(Str::random(5));

        $antrean[$kunci] = [
            'kunci_idempoten' => $kunci,
            'shift_id' => $shiftAktif->id,
            'kode_barang' => $barang->kode,
            'nama_barang' => $barang->nama,
            'qty' => 1,
            'harga' => (float)$barang->harga_jual,
            'waktu' => now()->toDateTimeString(),
            'status' => 'pending_sync',
        ];

        session(['antrean_sync' => $antrean]);

        return back()->with('peringatan', "Simulasi transaksi tertunda dibuat dengan Kunci Idempoten: {$kunci}");
    }

    public function kirimUlang($kunci)
    {
        $antrean = session('antrean_sync', []);
        if (!isset($antrean[$kunci])) {
            return back()->with('error', 'Data antrean tidak ditemukan.');
        }

        $existing = Transaksi::where('kunci_idempoten', $kunci)->first();
        if ($existing) {
            unset($antrean[$kunci]);
            session(['antrean_sync' => $antrean]);
            return back()->with('peringatan', "Transaksi {$existing->no_transaksi} sudah pernah tersimpan! Duplikasi dicegah oleh kunci_idempoten.");
        }

        $data = $antrean[$kunci];
        $barang = Barang::findOrFail($data['kode_barang']);
        $noTransaksi = 'TRX-' . date('Ymd') . '-' . str_pad(Transaksi::count() + 1, 4, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($noTransaksi, $kunci, $data, $barang) {
            $trx = Transaksi::create([
                'no_transaksi' => $noTransaksi,
                'kunci_idempoten' => $kunci,
                'shift_id' => $data['shift_id'],
                'waktu' => $data['waktu'],
                'subtotal' => $data['harga'],
                'diskon' => 0,
                'total' => $data['harga'],
                'metode_bayar' => 'tunai',
                'nominal_bayar' => $data['harga'],
                'kembalian' => 0,
            ]);

            DetailTransaksi::create([
                'transaksi_id' => $trx->id,
                'kode_barang' => $barang->kode,
                'jumlah' => $data['qty'],
                'harga_satuan' => $barang->harga_jual,
                'harga_beli' => $barang->harga_beli,
            ]);

            $barang->decrement('stok', $data['qty']);
            JejakPerubahan::catat('transaksi', 'KIRIM_ULANG_SYNC', null, $trx->toArray(), "Sinkronisasi ulang kunci {$kunci}");
        });

        $antrean[$kunci]['status'] = 'terkirim';
        session(['antrean_sync' => $antrean]);

        return back()->with('sukses', "Berhasil dikirim ulang sebagai {$noTransaksi}! Coba klik sekali lagi untuk menguji proteksi anti-duplikasi.");
    }

    // Endpoint REST API JSON untuk sinkronisasi offline dari POS desktop/mobile
    public function apiSync(Request $request)
    {
        $validated = $request->validate([
            'kunci_idempoten' => 'required|string|max:100',
            'shift_id' => 'required|integer|exists:shift,id',
            'waktu' => 'nullable|date',
            'diskon' => 'nullable|numeric|min:0',
            'metode_bayar' => 'required|in:tunai,qris,transfer',
            'nominal_bayar' => 'required|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.kode_barang' => 'required|exists:barang,kode',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);

        $existing = Transaksi::where('kunci_idempoten', $validated['kunci_idempoten'])->first();
        if ($existing) {
            return response()->json([
                'status' => 'duplicate_ignored',
                'message' => 'Transaksi sudah pernah disinkronkan sebelumnya.',
                'no_transaksi' => $existing->no_transaksi,
                'id' => $existing->id,
            ], 200);
        }

        $trx = DB::transaction(function () use ($validated) {
            $subtotal = 0;
            foreach ($validated['items'] as $item) {
                $barang = Barang::findOrFail($item['kode_barang']);
                $subtotal += $barang->harga_jual * $item['jumlah'];
            }

            $diskon = (float)($validated['diskon'] ?? 0);
            $total = max(0, $subtotal - $diskon);
            $nominalBayar = (float)$validated['nominal_bayar'];
            $kembalian = max(0, $nominalBayar - $total);
            $noTransaksi = 'TRX-' . date('Ymd') . '-' . str_pad(Transaksi::count() + 1, 4, '0', STR_PAD_LEFT);

            $created = Transaksi::create([
                'no_transaksi' => $noTransaksi,
                'kunci_idempoten' => $validated['kunci_idempoten'],
                'shift_id' => $validated['shift_id'],
                'waktu' => $validated['waktu'] ?? now(),
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total' => $total,
                'metode_bayar' => $validated['metode_bayar'],
                'nominal_bayar' => $nominalBayar,
                'kembalian' => $kembalian,
            ]);

            foreach ($validated['items'] as $item) {
                $barang = Barang::findOrFail($item['kode_barang']);
                DetailTransaksi::create([
                    'transaksi_id' => $created->id,
                    'kode_barang' => $barang->kode,
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $barang->harga_jual,
                    'harga_beli' => $barang->harga_beli,
                ]);
                $barang->decrement('stok', $item['jumlah']);
            }

            return $created;
        });

        return response()->json([
            'status' => 'synced',
            'no_transaksi' => $trx->no_transaksi,
            'id' => $trx->id,
        ], 201);
    }
}