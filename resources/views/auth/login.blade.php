@php
    $activeTab = request('tab') === 'register' || old('name') ? 'register' : 'login';
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $activeTab === 'register' ? 'Daftar Akun' : 'Login' }} — BigSeller Processor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 flex items-center justify-center p-4">

    <div class="w-full max-w-md">

        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-indigo-500 to-indigo-700 shadow-xl shadow-indigo-900/40 mb-4">
                <i class="fa-solid fa-boxes-stacked text-2xl text-white"></i>
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight">BigSeller Processor</h1>
            <p class="text-sm text-slate-400 mt-1">{{ $activeTab === 'register' ? 'Buat akun baru untuk mulai menggunakan aplikasi' : 'Masuk untuk melanjutkan' }}</p>
        </div>

        <div class="bg-white/5 backdrop-blur border border-white/10 rounded-2xl p-7 shadow-2xl">

            @if ($errors->any())
                <div class="mb-5 flex items-center gap-2.5 bg-rose-500/15 border border-rose-500/30 rounded-xl px-4 py-3 text-sm text-rose-300">
                    <i class="fa-solid fa-circle-xmark shrink-0"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-5 flex items-center gap-2.5 bg-amber-500/15 border border-amber-500/30 rounded-xl px-4 py-3 text-sm text-amber-200">
                    <i class="fa-solid fa-triangle-exclamation shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <div class="grid grid-cols-2 gap-1 bg-white/5 border border-white/10 rounded-xl p-1 mb-6">
                <a href="{{ route('login', ['tab' => 'login']) }}"
                   class="py-2.5 rounded-lg text-xs font-bold text-center transition {{ $activeTab === 'login' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-900/30' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                    <i class="fa-solid fa-right-to-bracket mr-1.5"></i>Masuk
                </a>
                <a href="{{ route('login', ['tab' => 'register']) }}"
                   class="py-2.5 rounded-lg text-xs font-bold text-center transition {{ $activeTab === 'register' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-900/30' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                    <i class="fa-solid fa-user-plus mr-1.5"></i>Daftar Akun
                </a>
            </div>

            <form action="{{ route('login') }}" method="POST" class="{{ $activeTab === 'register' ? 'hidden' : 'space-y-5' }}">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Email</label>
                    <div class="relative">
                        <i class="fa-solid fa-envelope text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 text-sm"></i>
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="admin@example.com"
                            class="w-full pl-10 pr-4 py-3 bg-white/10 border border-white/15 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Password</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 text-sm"></i>
                        <input
                            type="password"
                            name="password"
                            id="passwordInput"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full pl-10 pr-11 py-3 bg-white/10 border border-white/15 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                        >
                        <button type="button" onclick="togglePassword('passwordInput', 'eyeIcon')" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-300 transition">
                            <i id="eyeIcon" class="fa-solid fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="remember" class="rounded border-slate-600 bg-white/10 text-indigo-500 focus:ring-indigo-500">
                        <span class="text-xs text-slate-400">Ingat saya</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold rounded-xl transition shadow-lg shadow-indigo-900/30 flex items-center justify-center gap-2"
                >
                    <i class="fa-solid fa-right-to-bracket"></i> Masuk
                </button>
            </form>

            <form action="{{ route('register.store') }}" method="POST" class="{{ $activeTab === 'login' ? 'hidden' : 'space-y-5' }}">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nama</label>
                    <div class="relative">
                        <i class="fa-solid fa-user text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 text-sm"></i>
                        <input
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            {{ $activeTab === 'register' ? 'autofocus' : '' }}
                            autocomplete="name"
                            placeholder="Nama lengkap"
                            class="w-full pl-10 pr-4 py-3 bg-white/10 border border-white/15 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Email</label>
                    <div class="relative">
                        <i class="fa-solid fa-envelope text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 text-sm"></i>
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            placeholder="admin@example.com"
                            class="w-full pl-10 pr-4 py-3 bg-white/10 border border-white/15 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Password</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 text-sm"></i>
                        <input
                            type="password"
                            name="password"
                            id="registerPasswordInput"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            class="w-full pl-10 pr-11 py-3 bg-white/10 border border-white/15 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                        >
                        <button type="button" onclick="togglePassword('registerPasswordInput', 'registerEyeIcon')" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-300 transition">
                            <i id="registerEyeIcon" class="fa-solid fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Konfirmasi Password</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 text-sm"></i>
                        <input
                            type="password"
                            name="password_confirmation"
                            id="registerPasswordConfirmationInput"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Ulangi password"
                            class="w-full pl-10 pr-11 py-3 bg-white/10 border border-white/15 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                        >
                        <button type="button" onclick="togglePassword('registerPasswordConfirmationInput', 'registerConfirmationEyeIcon')" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-300 transition">
                            <i id="registerConfirmationEyeIcon" class="fa-solid fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    class="w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold rounded-xl transition shadow-lg shadow-indigo-900/30 flex items-center justify-center gap-2"
                >
                    <i class="fa-solid fa-user-plus"></i> Buat Akun
                </button>
            </form>
        </div>

        <p class="text-center text-xs text-slate-600 mt-6">
            BigSeller Financial &amp; Order Processor &mdash; Laravel + MySQL
        </p>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fa-solid fa-eye-slash text-sm';
            } else {
                input.type = 'password';
                icon.className = 'fa-solid fa-eye text-sm';
            }
        }
    </script>
</body>
</html>
