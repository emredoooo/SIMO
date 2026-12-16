<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#014AAD">
    <title>Masuk — SIMO Alfa Optik</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="min-h-screen bg-[#F4F7FB] flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-xl border border-slate-200 overflow-hidden">
        <div class="bg-[#014AAD] px-6 py-7 text-center text-white">
            <img src="/images/alfa-logo.svg" alt="Alfa Optik" class="w-20 h-14 mx-auto bg-white rounded-2xl p-1 shadow mb-3">
            <h1 class="text-xl font-extrabold tracking-tight">
                ALFA <span class="text-[#FF4D4D]">OPTIK</span>
            </h1>
            <p class="text-xs text-blue-100 mt-1">SIMO — Sistem Informasi Manajemen Optik</p>
        </div>

        <form action="{{ route('login.post') }}" method="POST" class="p-6 space-y-4">
            @csrf
            @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 text-xs font-semibold px-3.5 py-2.5 rounded-xl">
                    {{ $errors->first() }}
                </div>
            @endif

            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Email Akun</label>
                <input type="email" name="email" value="{{ old('email', 'owner@alfaoptik.id') }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:outline-none focus:border-[#014AAD]">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Password</label>
                <input type="password" name="password" value="password" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:outline-none focus:border-[#014AAD]">
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="remember" checked class="rounded text-[#014AAD]">
                Ingat sesi saya di HP ini
            </label>

            <button type="submit" class="w-full bg-[#014AAD] hover:bg-[#01337A] text-white font-bold py-3 rounded-xl text-sm shadow transition">
                Masuk ke SIMO
            </button>

            <div class="pt-3 border-t border-slate-100 text-[11px] text-slate-400 space-y-1">
                <div class="font-bold text-slate-500">Akun Demo (password: password):</div>
                <div>• Owner: <span class="font-semibold text-slate-600">owner@alfaoptik.id</span></div>
                <div>• Pulung Kencana: <span class="font-semibold text-slate-600">rina@alfaoptik.id</span></div>
                <div>• Penawartama: <span class="font-semibold text-slate-600">sari@alfaoptik.id</span></div>
            </div>
        </form>
    </div>
</body>
</html>
