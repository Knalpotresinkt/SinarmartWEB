@extends('layouts.app')
@section('title', 'Riwayat Transaksi & Status Duplikat - Sinar Mart')

@section('content')
@php
    $autoDuplikatIds = $autoDuplikatIds ?? [];
    $manualDuplikatMap = $manualDuplikatMap ?? [];
    $totalNominal = $totalNominal ?? $transaksis->sum('total');
    $jumlahTerdeteksi = $transaksis->filter(fn($t) => array_key_exists($t->id, $manualDuplikatMap) || in_array($t->id, $autoDuplikatIds))->count();
@endphp

<div class="space-y-6">
    @if($jumlahTerdeteksi > 0)
    <div class="saweria-card p-5 bg-[#FBBF24] text-zinc-900 flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="px-3 py-1 rounded-full bg-[#FB7185] text-zinc-900 border-2 border-zinc-900 text-xs font-extrabold uppercase">
                ⚠️ Peringatan Transaksi Diduga Duplikat
            </span>
            <h2 class="text-lg font-extrabold mt-2">
                Ditemukan {{ $jumlahTerdeteksi }} transaksi berstatus / terindikasi Diduga Duplikat!
            </h2>
            <p class="text-xs font-semibold mt-0.5">
                Sistem mendeteksi transaksi dengan rincian item, nominal total, dan kasir yang sama dalam rentang waktu berdekatan (±1–5 menit).
            </p>
        </div>
    </div>
    @endif

    <!-- Header & Filter Pencarian -->
    <div class="saweria-card p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h1 class="text-xl font-extrabold">Riwayat Transaksi & Struk</h1>
                <p class="text-xs text-zinc-500">Cari nomor struk, filter tanggal, cek status duplikat, dan cetak ulang bukti pembayaran (Transaksi LUNAS tidak dapat diubah/dihapus).</p>
            </div>
            <div class="px-4 py-2 rounded-xl bg-[#34D399] text-zinc-900 border-2 border-zinc-900 font-mono-code text-xs font-extrabold">
                {{ $transaksis->count() }} Struk • Rp{{ number_format($totalNominal, 0, ',', '.') }}
            </div>
        </div>

        <form method="GET" action="{{ route('pos.riwayat') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end text-xs">
            <div class="md:col-span-4">
                <label class="font-bold block mb-1">Cari No. Struk / Barang</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="TRX-... atau nama barang" class="saweria-input w-full">
            </div>
            <div class="md:col-span-2">
                <label class="font-bold block mb-1">Dari Tanggal</label>
                <input type="date" name="dari" value="{{ request('dari') }}" class="saweria-input w-full">
            </div>
            <div class="md:col-span-2">
                <label class="font-bold block mb-1">Sampai Tanggal</label>
                <input type="date" name="sampai" value="{{ request('sampai') }}" class="saweria-input w-full">
            </div>
            <div class="md:col-span-2">
                <label class="font-bold block mb-1">Metode Bayar</label>
                <select name="metode_bayar" class="saweria-input w-full">
                    <option value="">Semua Metode</option>
                    <option value="tunai" {{ request('metode_bayar') === 'tunai' ? 'selected' : '' }}>Tunai</option>
                    <option value="qris" {{ request('metode_bayar') === 'qris' ? 'selected' : '' }}>QRIS</option>
                    <option value="transfer" {{ request('metode_bayar') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                </select>
            </div>
            <div class="md:col-span-2 flex gap-2">
                <button type="submit" class="saweria-btn flex-1 py-2.5 bg-[#FBBF24] text-zinc-900">Filter</button>
                <a href="{{ route('pos.riwayat') }}" class="saweria-btn px-3 py-2.5 bg-white text-center">Reset</a>
            </div>
        </form>
    </div>

    <!-- Tabel Riwayat Transaksi -->
    <div class="saweria-card p-6 overflow-x-auto">
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="border-b-2 border-zinc-900 bg-[#FAF7F2]">
                    <th class="p-3">No. Transaksi</th>
                    <th class="p-3">Waktu & Kasir</th>
                    <th class="p-3">Detail Item</th>
                    <th class="p-3">Metode & Total</th>
                    <th class="p-3">Status Transaksi</th>
                    <th class="p-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksis as $trx)
                @php
                    $isManualDup = array_key_exists($trx->id, $manualDuplikatMap);
                    $alasanDup = $manualDuplikatMap[$trx->id] ?? '';
                    $isAutoDup = in_array($trx->id, $autoDuplikatIds);
                @endphp
                <tr class="border-b border-zinc-200 {{ ($isManualDup || $isAutoDup) ? 'bg-[#FBBF24]/20' : '' }}">
                    <td class="p-3 font-mono-code font-extrabold text-xs">
                        {{ $trx->no_transaksi }}
                    </td>
                    <td class="p-3 text-xs">
                        <p class="font-mono-code font-bold">{{ $trx->waktu }}</p>
                        <p class="text-zinc-500">Kasir: {{ $trx->shift->kasir->nama ?? 'Rina' }}</p>
                    </td>
                    <td class="p-3 text-xs space-y-0.5">
                        @foreach($trx->details as $d)
                            <p>• <b>{{ $d->barang->nama ?? $d->kode_barang }}</b> ({{ $d->jumlah }}x @ Rp{{ number_format($d->harga_satuan, 0, ',', '.') }})</p>
                        @endforeach
                    </td>
                    <td class="p-3 text-xs">
                        <span class="px-2.5 py-0.5 rounded-full font-extrabold uppercase border border-zinc-900 bg-[#38BDF8] text-zinc-900 inline-block mb-1">
                            {{ $trx->metode_bayar }}
                        </span>
                        <p class="font-mono-code font-extrabold text-sm text-emerald-700">Rp{{ number_format($trx->total, 0, ',', '.') }}</p>
                        @if((float)$trx->diskon > 0)
                            <p class="text-zinc-500">Diskon: Rp{{ number_format($trx->diskon, 0, ',', '.') }}</p>
                        @endif
                    </td>
                    <td class="p-3 space-y-1.5">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold border border-zinc-900 bg-[#34D399] text-zinc-900 inline-block">
                            LUNAS
                        </span>

                        @if($isManualDup)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold border border-zinc-900 bg-[#FB7185] text-zinc-900 block w-fit">
                                ⚠️ DIDUGA DUPLIKAT
                            </span>
                            <p class="text-xs font-bold text-red-600">Alasan: {{ $alasanDup }}</p>
                        @elseif($isAutoDup)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold border border-zinc-900 bg-[#FBBF24] text-zinc-900 block w-fit">
                                ⚠️ INDIKASI DUPLIKAT (SELISIH ±1 MENIT)
                            </span>
                        @endif
                    </td>
                    <td class="p-3 space-y-1.5">
                        <a href="{{ route('pos.struk', $trx->id) }}" class="saweria-btn px-3 py-1.5 bg-[#FBBF24] text-zinc-900 text-xs inline-block">
                            Lihat Struk
                        </a>

                        @if(auth()->user()->peran === 'pemilik')
                            <button type="button"
                                onclick="bukaModalDuplikat({{ $trx->id }}, '{{ $trx->no_transaksi }}', {{ $isManualDup ? 'true' : 'false' }}, '{{ addslashes($alasanDup) }}')"
                                class="saweria-btn px-3 py-1.5 {{ $isManualDup ? 'bg-[#FB7185]' : 'bg-[#38BDF8]' }} text-zinc-900 text-xs block">
                                {{ $isManualDup ? 'Kelola Duplikat' : 'Tandai Duplikat' }}
                            </button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="p-6 text-center text-zinc-500">Belum ada data transaksi ditemukan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Alasan Penandaan Duplikat (Untuk Screenshot B53) -->
@if(auth()->user()->peran === 'pemilik')
<div id="modalDuplikat" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
    <div class="saweria-card max-w-md w-full p-6 space-y-4">
        <div class="flex items-center justify-between border-b-2 border-zinc-900 pb-3">
            <h3 class="text-lg font-extrabold">Penandaan Transaksi Diduga Duplikat</h3>
            <button type="button" onclick="tutupModalDuplikat()" class="font-extrabold text-lg">×</button>
        </div>

        <form id="formDuplikat" method="POST" class="space-y-4 text-sm">
            @csrf
            <div class="p-3 rounded-xl border-2 border-zinc-900 bg-[#FAF7F2]">
                <span class="text-xs text-zinc-500 block">Nomor Transaksi:</span>
                <span id="labelNomorTrx" class="font-mono-code font-extrabold text-base"></span>
            </div>

            <div>
                <label class="font-bold block mb-1">Alasan Penandaan <span class="text-red-600">*</span></label>
                <textarea name="alasan" id="inputAlasanDuplikat" rows="3"
                    placeholder="Contoh: Double input kasir dengan rincian dan nominal sama dalam selisih ±1 menit"
                    class="saweria-input w-full"></textarea>
                <p class="text-xs text-zinc-500 mt-1">Wajib diisi. Sistem akan menolak apabila alasan dikosongkan.</p>
            </div>

            <div class="flex flex-wrap gap-2 pt-2">
                <button type="submit" name="aksi" value="tandai" class="saweria-btn flex-1 py-2.5 bg-[#FB7185] text-zinc-900">
                    Simpan Tanda Diduga Duplikat
                </button>
                <button type="submit" name="aksi" value="batal" id="btnBatalDuplikat" class="saweria-btn px-3 py-2.5 bg-white text-xs hidden">
                    Cabut Tanda
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function bukaModalDuplikat(id, nomor, sudahDitandai, alasanLama) {
        const form = document.getElementById('formDuplikat');
        form.action = '/riwayat-transaksi/' + id + '/duplikat';
        document.getElementById('labelNomorTrx').textContent = nomor;
        document.getElementById('inputAlasanDuplikat').value = alasanLama;

        const btnBatal = document.getElementById('btnBatalDuplikat');
        if (sudahDitandai) {
            btnBatal.classList.remove('hidden');
        } else {
            btnBatal.classList.add('hidden');
        }

        document.getElementById('modalDuplikat').classList.remove('hidden');
    }

    function tutupModalDuplikat() {
        document.getElementById('modalDuplikat').classList.add('hidden');
    }
</script>
@endif
@endsection