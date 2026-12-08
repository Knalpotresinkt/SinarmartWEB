@extends('layouts.app')
@section('title', 'Kirim Ulang Transaksi - Sinar Mart')

@section('content')
<div class="saweria-card p-6 space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
            <h1 class="text-xl font-extrabold">Kirim Ulang Transaksi (Idempotensi / TC-12)</h1>
            <p class="text-sm text-zinc-600">Menggunakan kolom <span class="font-mono-code font-bold">kunci_idempoten</span> agar pengiriman ulang tidak membuat transaksi ganda.</p>
        </div>
        <form action="{{ route('pos.sync.simulasi') }}" method="POST">
            @csrf
            <button type="submit" class="saweria-btn px-4 py-2 bg-[#FBBF24] text-sm">+ Buat Simulasi Transaksi Tertunda</button>
        </form>
    </div>

    <table class="w-full text-sm text-left border-collapse">
        <thead>
            <tr class="border-b-2 border-zinc-900 bg-[#FAF7F2]">
                <th class="p-3">Kunci Idempoten</th>
                <th class="p-3">Item</th>
                <th class="p-3">Status</th>
                <th class="p-3">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($antrean as $kunci => $item)
            <tr class="border-b border-zinc-200 font-mono-code text-xs">
                <td class="p-3 font-bold">{{ $kunci }}</td>
                <td class="p-3 font-sans">{{ $item['nama_barang'] }} (Rp{{ number_format($item['harga'],0,',','.') }})</td>
                <td class="p-3">{{ $item['status'] }}</td>
                <td class="p-3 font-sans">
                    <form action="{{ route('pos.sync.kirim', $kunci) }}" method="POST">
                        @csrf
                        <button type="submit" class="saweria-btn px-3 py-1.5 bg-[#34D399] text-xs">Kirim Ulang</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="4" class="p-6 text-center text-zinc-500">Belum ada simulasi transaksi tertunda.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection