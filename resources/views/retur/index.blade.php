@extends('layouts.app')
@section('title', 'Retur Penjualan - Sinar Mart')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-5 saweria-card p-6">
        <h2 class="text-lg font-extrabold mb-3">Ajukan Retur Penjualan</h2>
        <form action="{{ route('retur.store') }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="font-bold block mb-1">No. Transaksi (Struk)</label>
                <input type="text" name="no_transaksi" list="listStruk" class="saweria-input w-full font-mono-code" required>
                <datalist id="listStruk">
                    @foreach($transaksis as $t)
                        <option value="{{ $t->no_transaksi }}">{{ $t->no_transaksi }} (Rp{{ number_format($t->total,0,',','.') }})</option>
                    @endforeach
                </datalist>
            </div>
            <div>
                <label class="font-bold block mb-1">Barang</label>
                <select name="kode_barang" class="saweria-input w-full" required>
                    @foreach($barangs as $b)
                        <option value="{{ $b->kode }}">{{ $b->kode }} - {{ $b->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-bold block mb-1">Jumlah Retur</label>
                    <input type="number" name="jumlah" value="1" min="1" class="saweria-input w-full font-mono-code" required>
                </div>
                <div>
                    <label class="font-bold block mb-1">Tindakan</label>
                    <select name="tindakan" class="saweria-input w-full">
                        <option value="uang_kembali">Uang Kembali</option>
                        <option value="tukar_barang">Tukar Barang</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="font-bold block mb-1">Kondisi Barang</label>
                <select name="layak_jual" class="saweria-input w-full">
                    <option value="1">Layak Jual (Kembali ke Stok)</option>
                    <option value="0">Rusak / Tidak Layak Jual</option>
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Alasan Retur</label>
                <input type="text" name="alasan" class="saweria-input w-full" required>
            </div>
            <button type="submit" class="saweria-btn w-full py-2.5 bg-[#FBBF24]">Ajukan Retur</button>
        </form>
    </div>

    <div class="lg:col-span-7 saweria-card p-6 overflow-x-auto">
        <h2 class="text-lg font-extrabold mb-3">Daftar Retur</h2>
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="border-b-2 border-zinc-900 bg-[#FAF7F2]">
                    <th class="p-3">No. Retur & Struk</th>
                    <th class="p-3">Barang & Alasan</th>
                    <th class="p-3">Tindakan</th>
                    <th class="p-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($returs as $r)
                <tr class="border-b border-zinc-200">
                    <td class="p-3 font-mono-code text-xs">
                        <b>{{ $r->no_retur }}</b><br>
                        <span class="text-zinc-500">{{ $r->transaksi->no_transaksi ?? '-' }}</span>
                    </td>
                    <td class="p-3 text-xs">
                        <b>{{ $r->barang->nama ?? $r->kode_barang }}</b> ({{ $r->jumlah }}x)<br>
                        <span class="italic text-zinc-600">"{{ $r->alasan }}"</span>
                    </td>
                    <td class="p-3 text-xs font-bold uppercase">{{ str_replace('_', ' ', $r->tindakan) }}</td>
                    <td class="p-3">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold border border-zinc-900 {{ $r->status === 'menunggu' ? 'bg-[#FBBF24]' : ($r->status === 'disetujui' ? 'bg-[#34D399]' : 'bg-[#FB7185]') }}">
                            {{ strtoupper($r->status) }}
                        </span>
                        @if($r->status === 'menunggu' && auth()->user()->peran === 'pemilik')
                        <form action="{{ route('retur.verifikasi', $r->id) }}" method="POST" class="mt-2 flex gap-1">
                            @csrf
                            <button name="aksi" value="setujui" class="saweria-btn px-2.5 py-1 bg-[#34D399] text-xs">Setujui</button>
                            <button name="aksi" value="tolak" class="saweria-btn px-2.5 py-1 bg-[#FB7185] text-xs">Tolak</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection