@extends('layouts.app')
@section('title', 'Struk Transaksi - Sinar Mart')

@section('content')
<div class="max-w-md mx-auto space-y-4">
    <div class="saweria-card p-6 bg-white font-mono-code text-xs">
        <div class="text-center border-b-2 border-dashed border-zinc-900 pb-3 mb-3">
            <h1 class="text-lg font-extrabold font-sans">TOKO SINAR MART</h1>
            <p class="mt-1 font-bold">{{ $transaksi->no_transaksi }}</p>
            <p>{{ $transaksi->waktu }} • Kasir: {{ $transaksi->shift->kasir->nama ?? '-' }}</p>
        </div>

        <div class="space-y-1.5 border-b-2 border-dashed border-zinc-900 pb-3 mb-3">
            @foreach($transaksi->details as $d)
            <div class="flex justify-between">
                <span>{{ $d->barang->nama ?? $d->kode_barang }} ({{ $d->jumlah }}x)</span>
                <span>Rp{{ number_format($d->harga_satuan * $d->jumlah, 0, ',', '.') }}</span>
            </div>
            @endforeach
        </div>

        <div class="space-y-1">
            <div class="flex justify-between"><span>Subtotal</span><span>Rp{{ number_format($transaksi->subtotal, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span>Total Diskon</span><span>-Rp{{ number_format($transaksi->diskon, 0, ',', '.') }}</span></div>
            <div class="flex justify-between font-extrabold text-sm pt-1 border-t border-zinc-900">
                <span>TOTAL</span><span>Rp{{ number_format($transaksi->total, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between"><span>Bayar ({{ strtoupper($transaksi->metode_bayar) }})</span><span>Rp{{ number_format($transaksi->nominal_bayar, 0, ',', '.') }}</span></div>
            <div class="flex justify-between font-bold"><span>Kembalian</span><span>Rp{{ number_format($transaksi->kembalian, 0, ',', '.') }}</span></div>
        </div>

        <p class="text-center mt-5 pt-3 border-t-2 border-dashed border-zinc-900">Terima kasih telah berbelanja di Sinar Mart!<br>Retur maksimal 7 hari dengan struk ini.</p>
    </div>

    <div class="no-print flex gap-3">
        <button onclick="window.print()" class="saweria-btn flex-1 py-2.5 bg-[#FBBF24]">Cetak Struk</button>
        <a href="{{ route('pos.riwayat') }}" class="saweria-btn flex-1 py-2.5 bg-[#38BDF8] text-center">Riwayat</a>
        @if(auth()->user()->peran === 'kasir')
            <a href="{{ route('pos.index') }}" class="saweria-btn flex-1 py-2.5 bg-[#34D399] text-center">Transaksi Baru</a>
        @endif
    </div>
</div>
@endsection