<!DOCTYPE html>
<html lang="id" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <title>Masuk · SIA PPh 21</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('logo.jpeg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-dvh place-items-center bg-bank-50 p-4 text-ink antialiased sm:p-8">
    <main class="grid w-full max-w-5xl overflow-hidden rounded-3xl border border-bank-200 bg-white shadow-xl shadow-bank-900/5 md:grid-cols-2">
        <section class="flex flex-col justify-between gap-9 bg-bank-700 p-7 text-white md:min-h-[510px] md:p-12">
            <div class="flex items-center gap-3">
                <img src="{{ asset('logo.jpeg') }}" alt="Logo SIA PPh 21" class="size-14 rounded-2xl" width="56" height="56">
                <p class="text-sm font-semibold">PT Bank Syariah Indonesia<br><span class="text-white/75">KCP Astana Anyar</span></p>
            </div>
            <div><span class="mb-4 block h-1 w-10 rounded-full bg-gold"></span><h1 class="text-3xl font-bold leading-tight tracking-tight sm:text-5xl">Administrasi PPh Pasal 21</h1><p class="mt-4 max-w-xs text-sm leading-relaxed text-white/80">Kelola penghasilan bulanan, perhitungan pajak, dan rekapitulasi karyawan.</p></div>
        </section>
        <section class="flex flex-col justify-center p-7 sm:p-12">
            <h2 class="text-2xl font-bold tracking-tight">Masuk ke aplikasi</h2>
            <p class="mt-2 text-sm text-ink/70">Gunakan akun yang diberikan oleh administrator.</p>
            @if(session('success'))<x-alert class="mt-4">{{ session('success') }}</x-alert>@endif
            <form action="{{ route('login.attempt') }}" method="post" class="mt-6 space-y-4">
                @csrf
                <x-input name="username" label="Nama pengguna" autocomplete="username" required />
                <div>
                    <x-input name="password" label="Kata sandi" id="password" type="password" autocomplete="current-password" required />
                    <button type="button" data-password="password" aria-controls="password" aria-pressed="false" class="mt-1 min-h-9 text-sm font-semibold text-bank-700">Tampilkan kata sandi</button>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="accent-bank-500"> Ingat saya</label>
                <x-button class="w-full" data-loading="Memproses…">Masuk</x-button>
            </form>
        </section>
    </main>
</body>
</html>
