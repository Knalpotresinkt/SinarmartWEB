@extends('layouts.app')
@section('title', 'Dashboard - Sinar Mart')

@section('content')
<div class="space-y-6">
    <div class="saweria-card p-6 bg-[#FBBF24] text-zinc-900 flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="px-3 py-1 rounded-full bg-white text-zinc-900 border-2 border-zinc-900 text-xs font-extrabold uppercase">Ringkasan Operasional</span>
            <h1 class="text-2xl md:text-3xl font-extrabold mt-2">Halo, {{ $user->nama }}!</h1>
            <p class="text-sm font-semibold text-zinc-800 mt-0.5">Terhubung langsung ke database <span class="font-mono-code underline">sinar_mart</span>.</p>
        </div>
        <div>
            @if($shiftAktif)
                <span class="px-4 py-2 rounded-xl bg-[#34D399] text-zinc-900 border-2 border-zinc-900 font-extrabold text-sm shadow-[3px_3px_0px_#18181b]">
                    SHIFT TERBUKA (Modal: Rp{{ number_format($shiftAktif->modal_awal, 0, ',', '.') }})
                </span>
            @else
                <span class="px-4 py-2 rounded-xl bg-[#FB7185] text-zinc-900 border-2 border-zinc-900 font-extrabold text-sm shadow-[3px_3px_0px_#18181b]">
                    SHIFT BELUM DIBUKA
                </span>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="saweria-card p-5 bg-[#34D399] text-zinc-900">
            <p class="text-xs font-extrabold uppercase">Omzet Hari Ini</p>
            <p class="text-2xl font-extrabold font-mono-code mt-2">Rp{{ number_format($omzetHariIni, 0, ',', '.') }}</p>
            <p class="text-xs font-bold mt-1">{{ $transaksiHariIni }} transaksi tercatat</p>
        </div>
        <div class="saweria-card p-5 bg-[#A78BFA] text-zinc-900">
            <p class="text-xs font-extrabold uppercase">Laba Kotor Hari Ini</p>
            <p class="text-2xl font-extrabold font-mono-code mt-2">Rp{{ number_format($labaKotorHariIni, 0, ',', '.') }}</p>
            <p class="text-xs font-bold mt-1">Omzet dikurangi HPP & diskon</p>
        </div>
        <div class="saweria-card p-5 bg-[#FB7185] text-zinc-900">
            <p class="text-xs font-extrabold uppercase">Stok Menipis (≤ Min)</p>
            <p class="text-2xl font-extrabold font-mono-code mt-2">{{ $stokMenipis->count() }} Item</p>
            <p class="text-xs font-bold mt-1">Perlu segera restok</p>
        </div>
        <div class="saweria-card p-5 bg-[#38BDF8] text-zinc-900">
            <p class="text-xs font-extrabold uppercase">Menunggu Persetujuan</p>
            <p class="text-2xl font-extrabold font-mono-code mt-2">{{ $penerimaanPending->count() + $returPending->count() }} Item</p>
            <p class="text-xs font-bold mt-1">Faktur: {{ $penerimaanPending->count() }} | Retur: {{ $returPending->count() }}</p>
        </div>
    </div>

    @if($utangJatuhTempo->count() > 0)
    <div class="saweria-card p-5 bg-[#FB7185] text-zinc-900">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <h2 class="text-base font-extrabold">Peringatan Jatuh Tempo Utang Pemasok (≤ 3 Hari / Terlewat)</h2>
                <ul class="text-xs font-bold mt-1 space-y-0.5">
                    @foreach($utangJatuhTempo as $u)
                        <li>• Faktur <span class="font-mono-code">{{ $u->no_faktur }}</span> ({{ $u->pemasok->nama ?? '-' }}) — Jatuh Tempo: <span class="underline">{{ $u->jatuh_tempo }}</span></li>
                    @endforeach
                </ul>
            </div>
            @if(in_array($user->peran, ['pemilik', 'admin_gudang']))
                <a href="{{ route('pengadaan.index') }}" class="saweria-btn px-4 py-2 bg-white text-zinc-900 text-xs">Kelola Utang →</a>
            @endif
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="saweria-card p-5">
            <h2 class="text-lg font-extrabold mb-3">Barang Stok Menipis</h2>
            <table class="w-full text-sm text-left border-collapse">
                <thead>
                    <tr class="border-b-2 border-zinc-900">
                        <th class="py-2">Kode</th>
                        <th class="py-2">Nama Barang</th>
                        <th class="py-2 text-center">Stok</th>
                        <th class="py-2 text-center">Min</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stokMenipis as $item)
                    <tr class="border-b border-zinc-200">
                        <td class="py-2 font-mono-code text-xs">{{ $item->kode }}</td>
                        <td class="py-2 font-bold">{{ $item->nama }}</td>
                        <td class="py-2 text-center font-extrabold text-red-600">{{ $item->stok }}</td>
                        <td class="py-2 text-center font-mono-code">{{ $item->stok_minimum }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="py-4 text-center text-zinc-500">Semua stok aman.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="saweria-card p-5">
            <h2 class="text-lg font-extrabold mb-3">Menunggu Persetujuan Pemilik</h2>
            <div class="space-y-2.5 text-sm">
                @foreach($penerimaanPending as $pp)
                    <div class="p-3 rounded-xl border-2 border-zinc-900 bg-[#FAF7F2] flex justify-between items-center">
                        <div>
                            <span class="text-xs font-extrabold px-2 py-0.5 rounded bg-[#FB7185] text-zinc-900 border border-zinc-900">PENERIMAAN BERMASALAH</span>
                            <p class="font-bold mt-1">Faktur {{ $pp->no_faktur }} ({{ $pp->pemasok->nama ?? '-' }})</p>
                        </div>
                        <a href="{{ route('pengadaan.index') }}" class="saweria-btn px-3 py-1 bg-white text-xs">Verifikasi</a>
                    </div>
                @endforeach

                @foreach($returPending as $rp)
                    <div class="p-3 rounded-xl border-2 border-zinc-900 bg-[#FAF7F2] flex justify-between items-center">
                        <div>
                            <span class="text-xs font-extrabold px-2 py-0.5 rounded bg-[#38BDF8] text-zinc-900 border border-zinc-900">RETUR PENJUALAN</span>
                            <p class="font-bold mt-1">{{ $rp->no_retur }} - {{ $rp->barang->nama ?? $rp->kode_barang }} ({{ $rp->jumlah }}x)</p>
                        </div>
                        <a href="{{ route('retur.index') }}" class="saweria-btn px-3 py-1 bg-white text-xs">Proses</a>
                    </div>
                @endforeach

                @if($penerimaanPending->isEmpty() && $returPending->isEmpty())
                    <p class="text-zinc-500 font-semibold py-4 text-center">Tidak ada pengajuan yang menunggu persetujuan.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection