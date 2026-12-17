<!DOCTYPE html>
<html lang="id" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <title>Masuk · SIA PPh 21</title>
    <link rel="icon" type="image/vnd.microsoft.icon" href="{{ asset('favicon.ico') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-dvh place-items-center bg-bank-50 p-4 font-sans text-ink antialiased sm:p-8">
    <main class="grid w-full max-w-4xl overflow-hidden rounded-2xl border border-line bg-surface md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
        <section aria-labelledby="product-title" class="flex min-w-0 flex-col justify-between gap-6 bg-bank-900 p-6 text-white md:gap-16 md:p-9">
            <div class="flex items-center gap-3">
                <img src="{{ asset('logo.jpeg') }}" alt="" class="size-12 shrink-0 rounded-lg bg-surface" width="48" height="48">
                <p class="text-sm font-semibold">PT Bank Syariah Indonesia<br><span class="text-white/75">KCP Astana Anyar</span></p>
            </div>
            <div class="border-l-2 border-gold pl-4">
                <p id="product-title" class="text-2xl font-bold tracking-tight md:text-3xl">SIA PPh 21</p>
                <p class="mt-1 text-sm text-white/80">Administrasi pajak penghasilan karyawan</p>
            </div>
        </section>
        <section aria-labelledby="login-title" class="flex min-w-0 flex-col justify-center p-6 sm:p-9">
            <h1 id="login-title" class="text-2xl font-bold tracking-tight sm:text-3xl">Masuk ke aplikasi</h1>
            @if(session('success'))<x-alert class="mt-4">{{ session('success') }}</x-alert>@endif
            <form action="{{ route('login.attempt') }}" method="post" class="mt-6 space-y-4">
                @csrf
                <x-input name="username" label="Nama pengguna" autocomplete="username" required />
                <div>
                    <x-input name="password" label="Kata sandi" id="password" type="password" autocomplete="current-password" required />
                    <button type="button" data-password="password" aria-controls="password" aria-pressed="false" class="mt-1 min-h-10 rounded text-sm font-semibold text-bank-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus">Tampilkan kata sandi</button>
                </div>
                <label class="flex min-h-9 w-fit cursor-pointer items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="size-4 accent-bank-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"> Ingat saya</label>
                <x-button class="w-full" data-loading="Memproses…">Masuk</x-button>
            </form>
        </section>
    </main>
</body>
</html>
