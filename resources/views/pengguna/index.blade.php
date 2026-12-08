@extends('layouts.app')
@section('title', 'Manajemen Pengguna - Sinar Mart')

@section('content')
<div class="space-y-6">
    <div class="saweria-card p-6">
        <h2 class="text-xl font-extrabold mb-4">+ Tambah Akun Pegawai Baru</h2>
        <form action="{{ route('pengguna.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-4 text-sm">
            @csrf
            <div>
                <label class="font-bold block mb-1">Nama Lengkap</label>
                <input type="text" name="nama" value="{{ old('nama') }}" class="saweria-input w-full" placeholder="Contoh: Budi Santoso" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Username Login</label>
                <input type="text" name="username" value="{{ old('username') }}" class="saweria-input w-full font-mono-code" placeholder="kasir2" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Password Awal</label>
                <input type="password" name="password" class="saweria-input w-full" placeholder="Minimal 4 karakter" required>
            </div>
            <div>
                <label class="font-bold block mb-1">Peran Akses</label>
                <select name="peran" class="saweria-input w-full font-bold" required>
                    <option value="kasir">Kasir</option>
                    <option value="admin_gudang">Admin Gudang</option>
                    <option value="pemilik">Pemilik</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="saweria-btn w-full py-2.5 bg-[#34D399] text-zinc-900">Simpan Akun</button>
            </div>
        </form>
    </div>

    <div class="saweria-card p-6 overflow-x-auto">
        <h2 class="text-xl font-extrabold mb-4">Daftar Akun Pengguna (`pengguna`)</h2>
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="border-b-2 border-zinc-900 bg-[#FAF7F2]">
                    <th class="p-3">ID & Username</th>
                    <th class="p-3">Edit Nama, Peran & Reset Password</th>
                    <th class="p-3 text-center">Status Akun</th>
                </tr>
            </thead>
            <tbody>
                @foreach($penggunas as $u)
                <tr class="border-b border-zinc-200">
                    <td class="p-3">
                        <span class="font-mono-code text-xs px-2 py-0.5 rounded bg-[#FAF7F2] border border-zinc-900">#{{ $u->id }} • {{ $u->username }}</span>
                        <p class="font-extrabold mt-1">{{ $u->nama }}</p>
                    </td>
                    <td class="p-3">
                        <form action="{{ route('pengguna.update', $u->id) }}" method="POST" class="flex flex-wrap gap-2 items-center">
                            @csrf
                            <input type="text" name="nama" value="{{ $u->nama }}" class="saweria-input text-xs w-44" required>
                            <select name="peran" class="saweria-input text-xs font-bold">
                                <option value="kasir" {{ $u->peran === 'kasir' ? 'selected' : '' }}>Kasir</option>
                                <option value="admin_gudang" {{ $u->peran === 'admin_gudang' ? 'selected' : '' }}>Admin Gudang</option>
                                <option value="pemilik" {{ $u->peran === 'pemilik' ? 'selected' : '' }}>Pemilik</option>
                            </select>
                            <input type="password" name="password_baru" placeholder="Reset Password (opsional)" class="saweria-input text-xs w-48">
                            <button type="submit" class="saweria-btn px-3 py-1.5 bg-[#38BDF8] text-zinc-900 text-xs">Simpan</button>
                        </form>
                    </td>
                    <td class="p-3 text-center">
                        <form action="{{ route('pengguna.toggle', $u->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="saweria-btn px-3 py-1 text-xs text-zinc-900 {{ (int)$u->aktif === 1 ? 'bg-[#34D399]' : 'bg-[#FB7185]' }}">
                                {{ (int)$u->aktif === 1 ? 'AKTIF' : 'NONAKTIF' }}
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection