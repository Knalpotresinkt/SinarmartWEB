@extends('layouts.app')
@section('title', 'Barang & Stok Opname - Sinar Mart')

@section('content')
<div class="space-y-6">
    <div class="saweria-card p-6">
        <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
            <h2 class="text-xl font-extrabold">+ Tambah Data Barang Baru</h2>
            <a href="{{ route('barang.label') }}" class="saweria-btn px-4 py-2 bg-[#FBBF24] text-zinc-900 text-xs">Cetak Label Harga Rak</a>
        </div>

        <form action="{{ route('barang.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
            @csrf
            <div>
                <label class="font-bold block mb-1">Kode Barcode (PK)</label>
                <input type="text" name="kode" value="{{ old('kode') }}" class="saweria-input w-full font-mono-code" placeholder="BRG001 / 899..." required>
            </div>
            <div>
                <label class="font-bold block mb-1">Nama Barang</label>
                <input type="text" name="nama" value="{{ old('nama') }}" class="saweria-input w-full" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Kategori</label>
                <input type="text" name="kategori" value="{{ old('kategori', 'Sembako') }}" class="saweria-input w-full" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Satuan</label>
                <input type="text" name="satuan" value="{{ old('satuan', 'pcs') }}" class="saweria-input w-full" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Harga Beli</label>
                <input type="number" name="harga_beli" value="{{ old('harga_beli') }}" class="saweria-input w-full font-mono-code" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Harga Jual</label>
                <input type="number" name="harga_jual" value="{{ old('harga_jual') }}" class="saweria-input w-full font-mono-code" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Stok Awal</label>
                <input type="number" name="stok" value="{{ old('stok', 10) }}" class="saweria-input w-full font-mono-code" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Stok Minimum</label>
                <input type="number" name="stok_minimum" value="{{ old('stok_minimum', 5) }}" class="saweria-input w-full font-mono-code" required>
            </div>
            <div class="md:col-span-4">
                <button type="submit" class="saweria-btn px-6 py-2.5 bg-[#34D399] text-zinc-900">Simpan Data Barang</button>
            </div>
        </form>
    </div>

    <div class="saweria-card p-6 overflow-x-auto">
        <h2 class="text-xl font-extrabold mb-4">Katalog Master Barang & Stock Opname</h2>
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="border-b-2 border-zinc-900 bg-[#FAF7F2]">
                    <th class="p-3">Kode & Info Barang</th>
                    <th class="p-3">Harga Beli / Jual</th>
                    <th class="p-3">Stok / Min</th>
                    <th class="p-3">Stock Opname (Fisik)</th>
                    <th class="p-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($barangs as $b)
                <tr class="border-b border-zinc-200">
                    <td class="p-3">
                        <span class="font-mono-code text-xs px-2 py-0.5 rounded bg-[#FAF7F2] border border-zinc-900">{{ $b->kode }}</span>
                        <p class="font-extrabold mt-1">{{ $b->nama }}</p>
                        <p class="text-xs text-zinc-500">{{ $b->kategori }} • {{ $b->satuan }}</p>
                    </td>
                    <td class="p-3 font-mono-code text-xs">
                        <span class="text-zinc-500 block">Beli: Rp{{ number_format($b->harga_beli, 0, ',', '.') }}</span>
                        <span class="font-extrabold text-sm text-emerald-700">Jual: Rp{{ number_format($b->harga_jual, 0, ',', '.') }}</span>
                    </td>
                    <td class="p-3 font-mono-code text-xs">
                        <b class="text-sm {{ $b->stok <= $b->stok_minimum ? 'text-red-600' : 'text-emerald-700' }}">{{ $b->stok }}</b> / {{ $b->stok_minimum }}
                    </td>
                    <td class="p-3">
                        <form action="{{ route('barang.opname', $b->kode) }}" method="POST" class="flex flex-wrap gap-1.5 items-center">
                            @csrf
                            <input type="number" name="stok_fisik" value="{{ $b->stok }}" min="0" class="saweria-input w-20 text-xs font-mono-code" title="Stok Fisik">
                            <input type="text" name="alasan" placeholder="Alasan selisih..." class="saweria-input w-36 text-xs" required>
                            <button type="submit" class="saweria-btn px-2.5 py-1.5 bg-[#A78BFA] text-zinc-900 text-xs">Opname</button>
                        </form>
                    </td>
                    <td class="p-3">
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button"
                                onclick="bukaEditBarang('{{ $b->kode }}', '{{ addslashes($b->nama) }}', '{{ addslashes($b->kategori) }}', '{{ addslashes($b->satuan) }}', {{ (int)$b->harga_beli }}, {{ (int)$b->harga_jual }}, {{ (int)$b->stok_minimum }})"
                                class="saweria-btn px-2.5 py-1 bg-[#38BDF8] text-zinc-900 text-xs">
                                Edit
                            </button>
                            <form action="{{ route('barang.toggle-status', $b->kode) }}" method="POST">
                                @csrf
                                <button type="submit" class="saweria-btn px-2.5 py-1 text-xs text-zinc-900 {{ (int)$b->aktif === 1 ? 'bg-[#34D399]' : 'bg-zinc-300' }}">
                                    {{ (int)$b->aktif === 1 ? 'AKTIF' : 'NONAKTIF' }}
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit Master Barang -->
<div id="modalEditBarang" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
    <div class="saweria-card w-full max-w-lg p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-extrabold">Edit Master Barang (<span id="editKodeLabel" class="font-mono-code"></span>)</h3>
            <button type="button" onclick="tutupEditBarang()" class="font-extrabold text-lg px-2">×</button>
        </div>
        <form id="formEditBarang" method="POST" class="grid grid-cols-2 gap-3 text-sm">
            @csrf
            <div class="col-span-2">
                <label class="font-bold block mb-1">Nama Barang</label>
                <input type="text" name="nama" id="editNama" class="saweria-input w-full" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Kategori</label>
                <input type="text" name="kategori" id="editKategori" class="saweria-input w-full" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Satuan</label>
                <input type="text" name="satuan" id="editSatuan" class="saweria-input w-full" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Harga Beli (Modal)</label>
                <input type="number" name="harga_beli" id="editHargaBeli" class="saweria-input w-full font-mono-code" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Harga Jual</label>
                <input type="number" name="harga_jual" id="editHargaJual" class="saweria-input w-full font-mono-code" required>
            </div>
            <div class="col-span-2">
                <label class="font-bold block mb-1">Stok Minimum</label>
                <input type="number" name="stok_minimum" id="editStokMin" class="saweria-input w-full font-mono-code" required>
            </div>
            <div class="col-span-2 flex justify-end gap-2 mt-2">
                <button type="button" onclick="tutupEditBarang()" class="saweria-btn px-4 py-2 bg-white text-xs">Batal</button>
                <button type="submit" class="saweria-btn px-5 py-2 bg-[#34D399] text-zinc-900 text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function bukaEditBarang(kode, nama, kategori, satuan, beli, jual, min) {
        document.getElementById('editKodeLabel').innerText = kode;
        document.getElementById('editNama').value = nama;
        document.getElementById('editKategori').value = kategori;
        document.getElementById('editSatuan').value = satuan;
        document.getElementById('editHargaBeli').value = beli;
        document.getElementById('editHargaJual').value = jual;
        document.getElementById('editStokMin').value = min;
        document.getElementById('formEditBarang').action = '/barang/' + encodeURIComponent(kode) + '/update';
        document.getElementById('modalEditBarang').classList.remove('hidden');
    }
    function tutupEditBarang() {
        document.getElementById('modalEditBarang').classList.add('hidden');
    }
</script>
@endsection