@extends('layouts.app')
@section('title', 'Cetak Label Harga Rak - Sinar Mart')

@section('content')
<div class="space-y-5">
    <div class="no-print saweria-card p-5 flex flex-wrap justify-between items-center gap-3">
        <div>
            <h1 class="text-xl font-extrabold">Cetak Label Harga Rak</h1>
            <p class="text-xs text-zinc-600">Siap ditempel pada rak etalase toko.</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <form method="GET" class="flex gap-2">
                <select name="kategori" class="saweria-input text-xs">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat }}" {{ request('kategori') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                    @endforeach
                </select>
                <button type="submit" class="saweria-btn px-3 py-2 bg-[#38BDF8] text-zinc-900 text-xs">Filter</button>
            </form>
            <button onclick="window.print()" class="saweria-btn px-4 py-2 bg-[#FBBF24] text-zinc-900 text-xs">Print Label</button>
            <a href="{{ route('barang.index') }}" class="saweria-btn px-4 py-2 bg-white text-xs">Kembali</a>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
        @foreach($barangs as $b)
        <div class="border-2 border-zinc-900 rounded-xl p-3 bg-white text-zinc-900 flex flex-col justify-between">
            <div>
                <div class="flex justify-between items-center text-[10px] font-extrabold uppercase border-b border-zinc-900 pb-1">
                    <span>SINAR MART</span>
                    <span class="font-mono-code">{{ $b->kode }}</span>
                </div>
                <p class="font-extrabold text-sm mt-1.5 leading-snug">{{ $b->nama }}</p>
                <p class="text-[11px] text-zinc-600">Per {{ $b->satuan }}</p>
            </div>
            <div class="mt-3 pt-1.5 border-t-2 border-dashed border-zinc-900 flex justify-between items-baseline">
                <span class="text-xs font-extrabold">Rp</span>
                <span class="font-mono-code text-xl font-extrabold">{{ number_format($b->harga_jual, 0, ',', '.') }}</span>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection