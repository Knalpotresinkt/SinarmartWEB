@extends('layouts.app')
@section('title', 'Login - Sinar Mart')

@section('content')
<div class="min-h-[82vh] flex items-center justify-center">
    <div class="saweria-card w-full max-w-md p-8 bg-[#FFFDF9]">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-12 h-12 rounded-2xl bg-[#FBBF24] border-2 border-zinc-900 flex items-center justify-center font-extrabold text-xl shadow-[3px_3px_0px_#18181b]">SM</div>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">Sinar Mart</h1>
                <p class="text-sm text-zinc-600 font-medium">Masuk menggunakan akun tabel pengguna</p>
            </div>
        </div>

        <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-bold mb-1">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" class="saweria-input w-full" required autofocus>
            </div>
            <div>
                <label class="block text-sm font-bold mb-1">Password</label>
                <input type="password" name="password" class="saweria-input w-full" required>
            </div>
            <button type="submit" class="saweria-btn w-full py-3 bg-[#FBBF24] text-base mt-2">
                Masuk Sekarang →
            </button>
        </form>
    </div>
</div>
@endsection