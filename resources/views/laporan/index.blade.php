@extends('layouts.app')
@section('title', 'Laporan Laba & Audit - Sinar Mart')

@section('content')
<div class="space-y-6">
    <div class="saweria-card p-6 flex flex-wrap justify-between items-end gap-4">
        <div>
            <h1 class="text-2xl font-extrabold">Laporan Penjualan, Laba Kotor & Audit</h1>
            <p class="text-sm text-zinc-600">Dihitung otomatis dari <span class="font-mono-code">harga_satuan</span> dan <span class="font-mono-code">harga_beli</span> pada setiap transaksi.</p>
        </div>
        <div class="flex flex-wrap items-end gap-2 text-sm">
            <form method="GET" class="flex flex-wrap items-end gap-2">
                <div>
                    <label class="font-bold text-xs block">Dari</label>
                    <input type="date" name="dari" value="{{ $dari }}" class="saweria-input">
                </div>
                <div>
                    <label class="font-bold text-xs block">Sampai</label>
                    <input type="date" name="sampai" value="{{ $sampai }}" class="saweria-input">
                </div>
                <button type="submit" class="saweria-btn px-4 py-2.5 bg-[#FBBF24] text-zinc-900">Filter</button>
            </form>
            <a href="{{ route('laporan.csv', ['dari' => $dari, 'sampai' => $sampai]) }}" class="saweria-btn px-4 py-2.5 bg-[#34D399] text-zinc-900">Export CSV</a>
            <button onclick="window.print()" class="no-print saweria-btn px-4 py-2.5 bg-white">Cetak</button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="saweria-card p-5 bg-[#34D399] text-zinc-900">
            <p class="text-xs font-extrabold uppercase">Total Omzet</p>
            <p class="text-2xl font-extrabold font-mono-code mt-1">Rp{{ number_format($totalOmzet, 0, ',', '.') }}</p>
            <p class="text-xs font-bold mt-1">{{ $transaksis->count() }} transaksi lunas</p>
        </div>
        <div class="saweria-card p-5 bg-[#A78BFA] text-zinc-900">
            <p class="text-xs font-extrabold uppercase">Laba Kotor (Margin {{ $marginPersen }}%)</p>
            <p class="text-2xl font-extrabold font-mono-code mt-1">Rp{{ number_format($labaKotor, 0, ',', '.') }}</p>
            <p class="text-xs font-bold mt-1">HPP Modal: Rp{{ number_format($totalHpp, 0, ',', '.') }}</p>
        </div>
        <div class="saweria-card p-5 bg-[#38BDF8] text-zinc-900">
            <p class="text-xs font-extrabold uppercase">Total Diskon Diberikan</p>
            <p class="text-2xl font-extrabold font-mono-code mt-1">Rp{{ number_format($totalDiskon, 0, ',', '.') }}</p>
            <p class="text-xs font-bold mt-1">Otomatis + Otorisasi Pemilik</p>
        </div>
        <div class="saweria-card p-5 bg-[#FB7185] text-zinc-900">
            <p class="text-xs font-extrabold uppercase">Faktur Utang Pemasok</p>
            <p class="text-2xl font-extrabold font-mono-code mt-1">{{ $utangPemasok->count() }} Faktur</p>
            <p class="text-xs font-bold mt-1">Belum dilunasi</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="saweria-card p-5 overflow-x-auto">
            <h2 class="text-lg font-extrabold mb-3">Top 10 Barang Terlaris Periode Ini</h2>
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b-2 border-zinc-900 bg-[#FAF7F2]">
                        <th class="p-2.5">Barang</th>
                        <th class="p-2.5 text-center">Terjual</th>
                        <th class="p-2.5 text-right">Omzet</th>
                        <th class="p-2.5 text-right">Laba</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($produkTerlaris as $p)
                    <tr class="border-b border-zinc-200">
                        <td class="p-2.5 font-bold">{{ $p->barang->nama ?? $p->kode_barang }}</td>
                        <td class="p-2.5 text-center font-mono-code font-extrabold">{{ $p->total_qty }}</td>
                        <td class="p-2.5 text-right font-mono-code">Rp{{ number_format($p->total_penjualan, 0, ',', '.') }}</td>
                        <td class="p-2.5 text-right font-mono-code font-bold text-emerald-700">Rp{{ number_format($p->total_laba, 0, ',', '.') }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="p-4 text-center text-zinc-500">Belum ada penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="saweria-card p-5">
            <h2 class="text-lg font-extrabold mb-3">Jejak Perubahan Sistem (`jejak_perubahan`)</h2>
            <div class="space-y-2 max-h-80 overflow-y-auto text-xs">
                @foreach($jejakPerubahan as $log)
                <div class="p-3 rounded-xl border border-zinc-900 bg-[#FAF7F2]">
                    <div class="flex justify-between font-bold">
                        <span class="px-2 py-0.5 rounded bg-[#A78BFA] text-zinc-900 border border-zinc-900">{{ $log->tabel }} • {{ $log->aksi }}</span>
                        <span class="font-mono-code text-zinc-500">{{ $log->waktu }}</span>
                    </div>
                    <p class="mt-1 font-semibold">{{ $log->alasan }}</p>
                    <p class="text-zinc-500 mt-0.5">Oleh: {{ $log->pengguna->nama ?? 'Sistem' }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection