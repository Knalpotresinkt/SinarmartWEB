@extends('layouts.app')
@section('title', 'Shift Kasir - Sinar Mart')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="saweria-card p-6">
            <h2 class="text-xl font-extrabold mb-2">Buka Shift Kasir</h2>
            <form action="{{ route('shift.buka') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="font-bold text-sm block mb-1">Modal Awal Laci Kas (Rp)</label>
                    <input type="number" name="modal_awal" value="200000" min="0" class="saweria-input w-full font-mono-code font-bold" required>
                </div>
                <button type="submit" class="saweria-btn w-full py-3 bg-[#34D399]">Buka Shift Sekarang</button>
            </form>
        </div>

        <div class="saweria-card p-6">
            <h2 class="text-xl font-extrabold mb-2">Tutup Shift & Hitung Selisih Kas</h2>
            @if($shiftAktif && $ringkasanAktif)
                <div class="p-3.5 rounded-xl border-2 border-zinc-900 bg-[#FAF7F2] text-xs space-y-1 mb-4 font-mono-code">
                    <p>Modal Awal       : Rp{{ number_format($shiftAktif->modal_awal, 0, ',', '.') }}</p>
                    <p>Penjualan Tunai  : Rp{{ number_format($ringkasanAktif['tunai'], 0, ',', '.') }}</p>
                    <p>Retur Uang Tunai : -Rp{{ number_format($ringkasanAktif['retur_tunai'], 0, ',', '.') }}</p>
                    <p class="font-extrabold text-sm pt-1 border-t border-zinc-400">Kas Sistem       : Rp{{ number_format($ringkasanAktif['kas_sistem'], 0, ',', '.') }}</p>
                </div>
                <form action="{{ route('shift.tutup', $shiftAktif->id) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="font-bold text-sm block mb-1">Uang Fisik Akhir (Rp)</label>
                        <input type="number" name="uang_fisik" value="{{ (int)$ringkasanAktif['kas_sistem'] }}" min="0" class="saweria-input w-full font-mono-code font-bold" required>
                    </div>
                    <div>
                        <label class="font-bold text-sm block mb-1">Catatan Klarifikasi (Wajib jika ada selisih)</label>
                        <input type="text" name="catatan_klarifikasi" class="saweria-input w-full">
                    </div>
                    <button type="submit" class="saweria-btn w-full py-3 bg-[#FB7185]">Kunci & Tutup Shift</button>
                </form>
            @else
                <p class="text-sm text-zinc-500 font-semibold py-8 text-center">Tidak ada shift yang sedang terbuka.</p>
            @endif
        </div>
    </div>

    <div class="saweria-card p-6 overflow-x-auto">
        <h2 class="text-lg font-extrabold mb-3">Riwayat Shift</h2>
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="border-b-2 border-zinc-900 bg-[#FAF7F2]">
                    <th class="p-3">Kasir & Waktu</th>
                    <th class="p-3">Modal Awal</th>
                    <th class="p-3">Uang Fisik</th>
                    <th class="p-3">Selisih</th>
                    <th class="p-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($riwayatShift as $s)
                <tr class="border-b border-zinc-200 font-mono-code text-xs">
                    <td class="p-3 font-sans"><b>{{ $s->kasir->nama ?? '-' }}</b><br><span class="text-zinc-500">{{ $s->waktu_buka }}</span></td>
                    <td class="p-3">Rp{{ number_format($s->modal_awal, 0, ',', '.') }}</td>
                    <td class="p-3">{{ $s->uang_fisik !== null ? 'Rp'.number_format($s->uang_fisik, 0, ',', '.') : '-' }}</td>
                    <td class="p-3 font-bold {{ $s->selisih < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $s->selisih !== null ? 'Rp'.number_format($s->selisih, 0, ',', '.') : '-' }}</td>
                    <td class="p-3 font-sans">
                        <span class="px-2.5 py-0.5 rounded-full border border-zinc-900 font-extrabold {{ (int)$s->terkunci === 0 ? 'bg-[#34D399]' : 'bg-zinc-200' }}">
                            {{ (int)$s->terkunci === 0 ? 'TERBUKA' : 'TERKUNCI' }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection