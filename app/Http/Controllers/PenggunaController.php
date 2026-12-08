<?php

namespace App\Http\Controllers;

use App\Models\JejakPerubahan;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PenggunaController extends Controller
{
    public function index()
    {
        $penggunas = Pengguna::orderBy('peran')->orderBy('nama')->get();
        return view('pengguna.index', compact('penggunas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:100',
            'username' => 'required|string|max:50|unique:pengguna,username',
            'password' => 'required|string|min:4',
            'peran' => 'required|in:pemilik,kasir,admin_gudang',
        ], [
            'username.unique' => 'Username sudah digunakan oleh akun lain!'
        ]);

        $user = Pengguna::create([
            'nama' => $request->nama,
            'username' => $request->username,
            'password_hash' => Hash::make($request->password),
            'peran' => $request->peran,
            'aktif' => 1,
        ]);

        JejakPerubahan::catat('pengguna', 'TAMBAH_PENGGUNA', null, [
            'nama' => $user->nama,
            'username' => $user->username,
            'peran' => $user->peran,
        ], "Menambah akun {$user->peran}: {$user->username}");

        return back()->with('sukses', "Akun {$user->nama} ({$user->peran}) berhasil dibuat.");
    }

    public function update(Request $request, $id)
    {
        $user = Pengguna::findOrFail($id);
        $request->validate([
            'nama' => 'required|string|max:100',
            'peran' => 'required|in:pemilik,kasir,admin_gudang',
            'password_baru' => 'nullable|string|min:4',
        ]);

        $lama = ['nama' => $user->nama, 'peran' => $user->peran];

        $dataUpdate = [
            'nama' => $request->nama,
            'peran' => $request->peran,
        ];

        if ($request->filled('password_baru')) {
            $dataUpdate['password_hash'] = Hash::make($request->password_baru);
        }

        $user->update($dataUpdate);

        $ket = $request->filled('password_baru')
            ? "Update profil & reset password akun {$user->username}"
            : "Update profil/peran akun {$user->username}";

        JejakPerubahan::catat('pengguna', 'UPDATE_PENGGUNA', $lama, [
            'nama' => $user->nama,
            'peran' => $user->peran,
        ], $ket);

        return back()->with('sukses', "Data pengguna {$user->nama} berhasil diperbarui.");
    }

    public function toggleStatus($id)
    {
        $user = Pengguna::findOrFail($id);

        if ((int)$user->id === (int)auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang login.');
        }

        $lama = (int)$user->aktif;
        $baru = $lama === 1 ? 0 : 1;
        $user->update(['aktif' => $baru]);

        JejakPerubahan::catat('pengguna', 'UBAH_STATUS_AKUN', "aktif={$lama}", "aktif={$baru}", "Ubah status aktif akun {$user->username}");

        return back()->with('sukses', "Status akun {$user->nama} berhasil diubah.");
    }
}