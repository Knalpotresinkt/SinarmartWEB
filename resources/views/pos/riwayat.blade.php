@extends('layouts.app')
@section('title', 'Riwayat Transaksi - Sinar Mart')

@section('content')
<div class="space-y-6">
    <div class="saweria-card p-6">
        <div class="flex flex-wrap justify-between items-center gap-4 mb-4">
            <div>
                <h1 class="text-2xl font-extrabold">Riwayat Transaksi & Struk</h1>
                <p class="text-sm text-zinc-600">Cari nomor struk, filter tanggal, dan cetak ulang bukti pembayaran.</p>
            </div>
            <div class="px-4 py-2 rounded-xl bg-[#34D399] border-2 border-zinc-900 font-mono-code text-sm font-extrabold">
                {{ $transaksis->count() }} Struk • Rp{{ number_format($totalNominal, 0, ',', '.') }}
            </div>
        </div>

        <form method="GET" action="{{ route('pos.riwayat') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-sm">
            <div>
                <label class="font-bold text-xs block mb-1">Cari No. Struk / Barang</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="TRX-... atau nama barang" class="saweria-input w-full">
            </div>
            <div>
                <label class="font-bold text-xs block mb-1">Dari Tanggal</label>
                <input type="date" name="dari" value="{{ request('dari') }}" class="saweria-input w-full">
            </div>
            <div>
                <label class="font-bold text-xs block mb-1">Sampai Tanggal</label>
                <input type="date" name="sampai" value="{{ request('sampai') }}" class="saweria-input w-full">
            </div>
            <div>
                <label class="font-bold text-xs block mb-1">Metode Bayar</label>
                <select name="metode_bayar" class="saweria-input w-full">
                    <option value="">Semua Metode</option>
                    <option value="tunai" {{ request('metode_bayar') === 'tunai' ? 'selected' : '' }}>Tunai</option>
                    <option value="qris" {{ request('metode_bayar') === 'qris' ? 'selected' : '' }}>QRIS</option>
                    <option value="transfer" {{ request('metode_bayar') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="saweria-btn flex-1 py-2.5 bg-[#FBBF24]">Filter</button>
                <a href="{{ route('pos.riwayat') }}" class="saweria-btn px-3 py-2.5 bg-white">Reset</a>
            </div>
        </form>
    </div>

    <div class="saweria-card p-6 overflow-x-auto">
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="border-b-2 border-zinc-900 bg-[#FAF7F2]">
                    <th class="p-3">No. Transaksi</th>
                    <th class="p-3">Waktu & Kasir</th>
                    <th class="p-3">Detail Item</th>
                    <th class="p-3">Metode</th>
                    <th class="p-3">Total Bayar</th>
                    <th class="p-3 text-center">Struk</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksis as $trx)
                <tr class="border-b border-zinc-200 hover:bg-[#FAF7F2]/60">
                    <td class="p-3 font-mono-code font-extrabold text-xs">{{ $trx->no_transaksi }}</td>
                    <td class="p-3 text-xs">
                        <span class="font-mono-code font-bold block">{{ $trx->waktu }}</span>
                        <span class="text-zinc-600">Kasir: {{ $trx->shift->kasir->nama ?? '-' }}</span>
                    </td>
                    <td class="p-3 text-xs">
                        <ul class="space-y-0.5">
                            @foreach($trx->details as $d)
                                <li>• <b>{{ $d->barang->nama ?? $d->kode_barang }}</b> ({{ $d->jumlah }}x @ Rp{{ number_format($d->harga_satuan, 0, ',', '.') }})</li>
                            @endforeach
                        </ul>
                    </td>
                    <td class="p-3">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold uppercase border border-zinc-900 bg-[#38BDF8]">
                            {{ $trx->metode_bayar }}
                        </span>
                    </td>
                    <td class="p-3 font-mono-code text-xs">
                        <span class="font-extrabold text-sm text-emerald-700 block">Rp{{ number_format($trx->total, 0, ',', '.') }}</span>
                        @if($trx->diskon > 0)
                            <span class="text-zinc-500">Diskon: Rp{{ number_format($trx->diskon, 0, ',', '.') }}</span>
                        @endif
                    </td>
                    <td class="p-3 text-center">
                        <a href="{{ route('pos.struk', $trx->id) }}" class="saweria-btn inline-block px-3.5 py-1.5 bg-[#FBBF24] text-xs">
                            Lihat Struk
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="p-6 text-center text-zinc-500 font-semibold">Belum ada transaksi yang sesuai filter.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection