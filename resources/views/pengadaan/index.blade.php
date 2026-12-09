@extends('layouts.app')
@section('title', 'Pengadaan & Pesanan Restok - Sinar Mart')

@section('content')
<div class="space-y-6">
    <!-- BAGIAN 1: PESANAN RESTOK KE PEMASOK -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 saweria-card p-6 bg-[#FBBF24]/20">
            <h2 class="text-lg font-extrabold mb-1">1. Buat Pesanan Restok ke Pemasok</h2>
            <p class="text-xs text-zinc-600 mb-3">Pesan barang yang stoknya di bawah batas minimum sebelum pengiriman tiba.</p>

            @if($stokMenipis->count() > 0)
            <div class="mb-3 p-2.5 rounded-xl border-2 border-zinc-900 bg-[#FB7185] text-zinc-900 text-xs">
                <span class="font-extrabold block mb-1">Rekomendasi Restok (Stok Menipis):</span>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($stokMenipis as $sm)
                        <button type="button" onclick="pilihBarangRestok('{{ $sm->kode }}', {{ max(10, ($sm->stok_minimum * 2) - $sm->stok) }})"
                            class="px-2 py-1 rounded bg-white text-zinc-900 font-bold border border-zinc-900">
                            {{ $sm->kode }} - {{ $sm->nama }} ({{ $sm->stok }}/{{ $sm->stok_minimum }})
                        </button>
                    @endforeach
                </div>
            </div>
            @endif

            <form action="{{ route('pengadaan.pesanan.store') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="font-bold block mb-1">Pilih Pemasok</label>
                    <select name="pemasok_id" class="saweria-input w-full" required>
                        @foreach($pemasoks as $p)
                            <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->kontak }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="font-bold block mb-1">Pilih Barang</label>
                    <select name="kode_barang" id="selectBarangRestok" class="saweria-input w-full" required>
                        @foreach($barangs as $b)
                            <option value="{{ $b->kode }}">{{ $b->kode }} - {{ $b->nama }} (Stok: {{ $b->stok }} / Min: {{ $b->stok_minimum }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="font-bold block mb-1">Jumlah Pesanan</label>
                    <input type="number" name="jumlah_pesan" id="inputJumlahRestok" value="24" min="1" class="saweria-input w-full font-mono-code font-bold" required>
                </div>
                <div>
                    <label class="font-bold block mb-1">Catatan Pesanan (Opsional)</label>
                    <input type="text" name="catatan" placeholder="Contoh: Restok mendesak stok menipis" class="saweria-input w-full">
                </div>
                <button type="submit" class="saweria-btn w-full py-2.5 bg-[#FBBF24] text-zinc-900">
                    Kirim Pesanan Restok →
                </button>
            </form>
        </div>

        <div class="lg:col-span-7 saweria-card p-6 overflow-x-auto">
            <h2 class="text-lg font-extrabold mb-1">Daftar Pesanan Restok (PO)</h2>
            <p class="text-xs text-zinc-600 mb-3">Nomor pesanan terbit otomatis dengan status <b>Menunggu Penerimaan</b>.</p>
            <table class="w-full text-sm text-left border-collapse">
                <thead>
                    <tr class="border-b-2 border-zinc-900 bg-[#FAF7F2]">
                        <th class="p-2.5">No. Pesanan</th>
                        <th class="p-2.5">Pemasok</th>
                        <th class="p-2.5">Barang & Qty</th>
                        <th class="p-2.5">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pesanans as $po)
                    <tr class="border-b border-zinc-200">
                        <td class="p-2.5 font-mono-code text-xs">
                            <b>{{ $po->no_pesanan }}</b><br>
                            <span class="text-zinc-500">{{ $po->tanggal }}</span>
                        </td>
                        <td class="p-2.5 text-xs font-bold">{{ $po->pemasok->nama ?? '-' }}</td>
                        <td class="p-2.5 text-xs">
                            <b>{{ $po->barang->nama ?? $po->kode_barang }}</b> ({{ $po->kode_barang }})<br>
                            Jumlah Pesan: <b class="font-mono-code">{{ $po->jumlah_pesan }}</b>
                        </td>
                        <td class="p-2.5">
                            <span class="px-2.5 py-1 rounded-full text-xs font-extrabold border border-zinc-900 text-zinc-900 {{ $po->status === 'Menunggu Penerimaan' ? 'bg-[#FBBF24]' : 'bg-[#34D399]' }}">
                                {{ strtoupper($po->status) }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="p-5 text-center text-zinc-500 text-xs">Belum ada pesanan restok yang dibuat.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- BAGIAN 2: TAMBAH PEMASOK & CATAT PENERIMAAN BARANG DATANG -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4 saweria-card p-6">
            <h2 class="text-lg font-extrabold mb-3">+ Tambah Pemasok</h2>
            <form action="{{ route('pengadaan.pemasok.store') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="font-bold block mb-1">Nama Pemasok</label>
                    <input type="text" name="nama" class="saweria-input w-full" required>
                </div>
                <div>
                    <label class="font-bold block mb-1">Kontak</label>
                    <input type="text" name="kontak" class="saweria-input w-full" required>
                </div>
                <button type="submit" class="saweria-btn w-full py-2.5 bg-[#38BDF8] text-zinc-900">Simpan Pemasok</button>
            </form>
        </div>

        <div class="lg:col-span-8 saweria-card p-6">
            <h2 class="text-lg font-extrabold mb-3">2. Catat Penerimaan Barang dari Pemasok (Faktur Datang)</h2>
            <form action="{{ route('pengadaan.terima.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label class="font-bold block mb-1">Nomor Faktur</label>
                        <input type="text" name="no_faktur" value="FKT-{{ date('YmdHis') }}" class="saweria-input w-full font-mono-code" required>
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Pemasok</label>
                        <select name="pemasok_id" class="saweria-input w-full" required>
                            @foreach($pemasoks as $p)
                                <option value="{{ $p->id }}">{{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Status Bayar</label>
                        <select name="status_bayar" class="saweria-input w-full">
                            <option value="tunai">Tunai</option>
                            <option value="utang">Utang Dagang</option>
                        </select>
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Jatuh Tempo</label>
                        <input type="date" name="jatuh_tempo" value="{{ now()->addDays(14)->toDateString() }}" class="saweria-input w-full">
                    </div>
                </div>

                <div class="space-y-2.5" id="itemFakturContainer">
                    <div class="p-3 rounded-xl border-2 border-zinc-900 bg-[#FAF7F2] grid grid-cols-1 md:grid-cols-12 gap-2 items-end item-row">
                        <div class="md:col-span-4">
                            <label class="font-bold text-xs block mb-1">Barang</label>
                            <select name="items[0][kode_barang]" class="saweria-input w-full text-xs" required>
                                @foreach($barangs as $b)
                                    <option value="{{ $b->kode }}">{{ $b->kode }} - {{ $b->nama }} (Stok: {{ $b->stok }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="font-bold text-xs block mb-1">Jml Faktur</label>
                            <input type="number" name="items[0][jumlah_faktur]" value="24" min="1" class="saweria-input w-full text-xs font-mono-code" required>
                        </div>
                        <div class="md:col-span-2">
                            <label class="font-bold text-xs block mb-1">Jml Baik</label>
                            <input type="number" name="items[0][jumlah_baik]" value="22" min="0" class="saweria-input w-full text-xs font-mono-code" required>
                        </div>
                        <div class="md:col-span-2">
                            <label class="font-bold text-xs block mb-1">Jml Rusak</label>
                            <input type="number" name="items[0][jumlah_rusak]" value="2" min="0" class="saweria-input w-full text-xs font-mono-code" required>
                        </div>
                        <div class="md:col-span-2">
                            <label class="font-bold text-xs block mb-1">Catatan</label>
                            <input type="text" name="items[0][catatan]" placeholder="Opsional" class="saweria-input w-full text-xs">
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="button" onclick="tambahBarisFaktur()" class="saweria-btn px-4 py-2 bg-[#38BDF8] text-zinc-900 text-xs">
                        + Tambah Baris Barang
                    </button>
                    <button type="submit" class="saweria-btn flex-1 py-2.5 bg-[#34D399] text-zinc-900">
                        Simpan Seluruh Faktur Penerimaan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- BAGIAN 3: DAFTAR PENERIMAAN & VERIFIKASI -->
    <div class="saweria-card p-6 overflow-x-auto">
        <h2 class="text-lg font-extrabold mb-3">Daftar Penerimaan & Verifikasi</h2>
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="border-b-2 border-zinc-900 bg-[#FAF7F2]">
                    <th class="p-3">Faktur & Pemasok</th>
                    <th class="p-3">Detail Barang</th>
                    <th class="p-3">Pembayaran</th>
                    <th class="p-3">Verifikasi</th>
                    <th class="p-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($penerimaans as $trm)
                <tr class="border-b border-zinc-200">
                    <td class="p-3">
                        <p class="font-mono-code font-bold">{{ $trm->no_faktur }}</p>
                        <p class="text-xs text-zinc-600">{{ $trm->pemasok->nama ?? '-' }} • {{ $trm->tanggal }}</p>
                    </td>
                    <td class="p-3 text-xs space-y-0.5">
                        @foreach($trm->details as $d)
                            <p>• <b>{{ $d->barang->nama ?? $d->kode_barang }}</b> (Faktur: {{ $d->jumlah_faktur }}, Baik: {{ $d->jumlah_baik }}, Rusak: {{ $d->jumlah_rusak }})</p>
                        @endforeach
                    </td>
                    <td class="p-3 text-xs font-bold uppercase">
                        {{ $trm->status_bayar }}
                        @if($trm->jatuh_tempo) <span class="block font-normal">Tempo: {{ $trm->jatuh_tempo }}</span> @endif
                    </td>
                    <td class="p-3">
                        <span class="px-2.5 py-1 rounded-full text-xs font-extrabold border border-zinc-900 text-zinc-900 {{ $trm->status_verifikasi === 'menunggu' ? 'bg-[#FBBF24]' : 'bg-[#34D399]' }}">
                            {{ strtoupper($trm->status_verifikasi) }}
                        </span>
                    </td>
                    <td class="p-3 space-y-1">
                        @if($trm->status_verifikasi === 'menunggu' && auth()->user()->peran === 'pemilik')
                        <form action="{{ route('pengadaan.verifikasi', $trm->id) }}" method="POST" class="flex gap-1">
                            @csrf
                            <button name="aksi" value="setujui" class="saweria-btn px-2.5 py-1 bg-[#34D399] text-zinc-900 text-xs">Setujui</button>
                            <button name="aksi" value="tolak" class="saweria-btn px-2.5 py-1 bg-[#FB7185] text-zinc-900 text-xs">Tolak</button>
                        </form>
                        @endif
                        @if($trm->status_bayar === 'utang')
                        <form action="{{ route('pengadaan.lunasi', $trm->id) }}" method="POST">
                            @csrf
                            <button class="saweria-btn px-2.5 py-1 bg-[#38BDF8] text-zinc-900 text-xs">Lunasi Utang</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
    function pilihBarangRestok(kode, saranQty) {
        document.getElementById('selectBarangRestok').value = kode;
        document.getElementById('inputJumlahRestok').value = saranQty;
    }

    let idxFaktur = 1;
    function tambahBarisFaktur() {
        const container = document.getElementById('itemFakturContainer');
        const firstRow = container.querySelector('.item-row');
        const clone = firstRow.cloneNode(true);

        clone.querySelectorAll('select, input').forEach(el => {
            el.name = el.name.replace(/\[\d+\]/, '[' + idxFaktur + ']');
            if (el.tagName === 'INPUT' && el.type === 'text') el.value = '';
        });

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'md:col-span-12 text-right text-xs font-extrabold text-red-600 underline';
        delBtn.innerText = 'Hapus baris ini';
        delBtn.onclick = () => clone.remove();
        clone.appendChild(delBtn);

        container.appendChild(clone);
        idxFaktur++;
    }
</script>
@endsection