<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SIA PPh Pasal 21 | BSI KCP Astana Anyar</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F3F4F6] flex items-center justify-center p-4">
    <div class="w-full max-w-4xl bg-white rounded-2xl shadow-xl overflow-hidden grid grid-cols-1 md:grid-cols-2 border border-gray-200">
        <!-- Left Panel (Dark Green Banking Identity) -->
        <div class="bg-[#064E3B] text-white p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -right-12 -top-12 w-48 h-48 rounded-full bg-emerald-500/15"></div>
            <div class="absolute -left-16 -bottom-16 w-56 h-56 rounded-full bg-emerald-400/10"></div>

            <div class="relative z-10">
                <div class="inline-flex items-center gap-2.5 px-3 py-1.5 rounded-full bg-emerald-900/80 border border-emerald-500/40 text-xs font-medium text-emerald-200 mb-6">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>PT Bank Syariah Indonesia Tbk</span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-bold leading-snug text-white">
                    Sistem Informasi Akuntansi PPh Pasal 21
                </h1>
                <p class="mt-3 text-sm text-emerald-100/90 leading-relaxed">
                    Kantor Cabang Pembantu (KCP) Astana Anyar. Pengelolaan data karyawan, penghasilan, serta perhitungan &amp; rekapitulasi PPh Pasal 21 sesuai PP No. 58/2023 dan PMK No. 168/2023.
                </p>
            </div>

            <div class="relative z-10 mt-8 pt-6 border-t border-emerald-700/60 space-y-2 text-xs text-emerald-200/90">
                <p class="font-semibold text-white">Akun Simulasi Pengembangan Lokal:</p>
                <div class="grid grid-cols-2 gap-2 bg-[#022C22]/70 p-3 rounded-xl border border-emerald-800/70">
                    <div>
                        <p class="text-emerald-300 font-semibold">Admin</p>
                        <p>User: <code class="text-white">admin</code></p>
                        <p>Pass: <code class="text-white">password123</code></p>
                    </div>
                    <div>
                        <p class="text-emerald-300 font-semibold">Pimpinan</p>
                        <p>User: <code class="text-white">pimpinan</code></p>
                        <p>Pass: <code class="text-white">password123</code></p>
                    </div>
                </div>
                <p class="text-[11px] text-emerald-300/80">*Harap ganti password default sebelum penggunaan produksi.</p>
            </div>
        </div>

        <!-- Right Panel (Login Form) -->
        <div class="p-8 sm:p-10 flex flex-col justify-center">
            <div class="mb-7">
                <h2 class="text-2xl font-bold text-gray-900">Masuk ke Sistem</h2>
                <p class="mt-1 text-sm text-gray-500">Gunakan username dan password akun Anda.</p>
            </div>

            @if(session('success'))
                <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.attempt') }}" method="POST" class="space-y-5">
                @csrf
                <div>
                    <label for="username" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 mb-1.5">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                           placeholder="Masukkan username (misal: admin)"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-300 text-sm focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 mb-1.5">Password</label>
                    <input id="password" name="password" type="password" required
                           placeholder="Masukkan password"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-300 text-sm focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-gray-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        <span>Ingat sesi saya</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full py-3 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                    Login ke Dashboard
                </button>
            </form>
        </div>
    </div>
</body>
</html>
