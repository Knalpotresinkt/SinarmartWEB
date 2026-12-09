@extends('layouts.app')
@section('title', 'Portal Pemasok - Sinar Mart')

@section('content')
<div class="space-y-6">
    <div class="saweria-card p-6 bg-[#38BDF8] text-zinc-900 flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="px-3 py-1 rounded-full bg-white text-zinc-900 border-2 border-zinc-900 text-xs font-extrabold uppercase">Portal Khusus Pemasok</span>
            <h1 class="text-2xl font-extrabold mt-2">{{ $user->pemasok->nama ?? $user->nama }}</h1>
            <p class="text-sm font-semibold mt-0.5">Kontak Terdaftar: {{ $user->pemasok->kontak ?? '-' }} • Hanya menampilkan pesanan & tagihan milik Anda.</p>
        </div>
        <div class="px-4 py-2 rounded-xl bg-white text-zinc-900 border-2 border-zinc-900 font-mono-code text-xs font-extrabold">
            ID Pemasok: #{{ $user->pemasok_id ?? '-' }}
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="saweria-card p-5 bg-[#FBBF24] text-zinc-900">
            <p class="text-xs font-extrabold uppercase">Pesanan Restok Masuk</p>
            <p class="text-2xl font-extrabold font-mono-code mt-2">{{ $pesanans->count() }} Pesanan</p>
        </div>
        <div class="saweria-card p-5 bg-[#A78BFA] text-zinc-900">
            <p class="text-xs font-extrabold uppercase">Menunggu Verifikasi Toko</p>
            <p class="text-2xl font-extrabold font-mono-code mt-2">{{ $totalMenunggu }} Faktur</p>
        </div>
        <div class="saweria-card p-5 bg-[#FB7185] text-zinc-900">
            <p class="text-xs font-extrabold uppercase">Status Utang (Belum Lunas)</p>
            <p class="text-2xl font-extrabold font-mono-code mt-2">{{ $totalUtang }} Faktur</p>
        </div>
        <div class="saweria-card p-5 bg-[#34D399] text-zinc-900">
            <p class="text-xs font-extrabold uppercase">Status Lunas</p>
            <p class="text-2xl font-extrabold font-mono-code mt-2">{{ $totalLunas }} Faktur</p>
        </div>
    </div>


    <div class="saweria-card p-6 overflow-x-auto">
        <h2 class="text-xl font-extrabold mb-3">Daftar Pesanan Restok untuk Anda</h2>
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="border-b-2 border-zinc-900 bg-[#FAF7F2]">
                    <th class="p-3">No. Pesanan & Tanggal</th>
                    <th class="p-3">Barang Dipesan</th>
                    <th class="p-3">Jumlah Pesan</th>
                    <th class="p-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pesanans as $po)
                <tr class="border-b border-zinc-200">
                    <td class="p-3 font-mono-code text-xs"><b>{{ $po->no_pesanan }}</b><br><span class="text-zinc-500">{{ $po->tanggal }}</span></td>
                    <td class="p-3 text-xs"><b>{{ $po->barang->nama ?? $po->kode_barang }}</b> ({{ $po->kode_barang }})</td>
                    <td class="p-3 font-mono-code font-extrabold">{{ $po->jumlah_pesan }}</td>
                    <td class="p-3">
                        <span class="px-2.5 py-1 rounded-full text-xs font-extrabold border border-zinc-900 text-zinc-900 {{ $po->status === 'Menunggu Penerimaan' ? 'bg-[#FBBF24]' : 'bg-[#34D399]' }}">
                            {{ strtoupper($po->status) }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="p-5 text-center text-zinc-500">Belum ada pesanan restok untuk Anda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Tabel Status Penerimaan & Pembayaran (Untuk Screenshot B66 & B67) -->
    <div class="saweria-card p-6 overflow-x-auto">
        <h2 class="text-xl font-extrabold mb-4">Status Penerimaan Barang & Pembayaran Milik Anda</h2>
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="border-b-2 border-zinc-900 bg-[#FAF7F2]">
                    <th class="p-3">No. Faktur & Tanggal</th>
                    <th class="p-3">Rincian Barang (Faktur / Baik / Rusak)</th>
                    <th class="p-3">Status Verifikasi</th>
                    <th class="p-3">Status Pembayaran & Jatuh Tempo</th>
                </tr>
            </thead>
            <tbody>
                @forelse($penerimaans as $p)
                <tr class="border-b border-zinc-200">
                    <td class="p-3">
                        <p class="font-mono-code font-extrabold">{{ $p->no_faktur }}</p>
                        <p class="text-xs text-zinc-500">Tanggal: {{ $p->tanggal }}</p>
                    </td>
                    <td class="p-3 text-xs space-y-1">
                        @foreach($p->details as $d)
                            <div class="p-2 rounded-lg border border-zinc-900 bg-[#FAF7F2]">
                                <b>{{ $d->barang->nama ?? $d->kode_barang }}</b> ({{ $d->kode_barang }})<br>
                                Faktur: <b>{{ $d->jumlah_faktur }}</b> •
                                Baik: <b class="text-emerald-700">{{ $d->jumlah_baik }}</b> •
                                Rusak: <b class="text-red-600">{{ $d->jumlah_rusak }}</b>
                                @if($d->catatan) <span class="block italic text-zinc-500">Catatan: {{ $d->catatan }}</span> @endif
                            </div>
                        @endforeach
                    </td>
                    <td class="p-3">
                        <span class="px-2.5 py-1 rounded-full text-xs font-extrabold border border-zinc-900 text-zinc-900 {{ $p->status_verifikasi === 'menunggu' ? 'bg-[#FBBF24]' : ($p->status_verifikasi === 'disetujui' ? 'bg-[#34D399]' : 'bg-[#FB7185]') }}">
                            {{ strtoupper($p->status_verifikasi) }}
                        </span>
                    </td>
                    <td class="p-3 text-xs">
                        @if($p->status_bayar === 'utang')
                            <span class="px-2.5 py-1 rounded-full font-extrabold border border-zinc-900 bg-[#FB7185] text-zinc-900">UTANG</span>
                            <p class="font-mono-code font-bold mt-1.5">Jatuh Tempo: {{ $p->jatuh_tempo ?? '-' }}</p>
                        @else
                            <span class="px-2.5 py-1 rounded-full font-extrabold border border-zinc-900 bg-[#34D399] text-zinc-900">LUNAS (TUNAI)</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="p-6 text-center text-zinc-500 font-semibold">Belum ada data penerimaan atau tagihan untuk akun pemasok ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection