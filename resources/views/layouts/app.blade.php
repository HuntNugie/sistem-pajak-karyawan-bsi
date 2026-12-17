<!DOCTYPE html>
<html lang="id" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <title>@yield('title', 'Dashboard') · SIA PPh 21</title>
    <link rel="icon" type="image/vnd.microsoft.icon" href="{{ asset('favicon.ico') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-bank-50 font-sans text-ink antialiased">
    <div class="mx-auto min-h-dvh w-full max-w-[105rem] px-3 pt-3 pb-10 sm:px-5 sm:pt-4 lg:px-6 2xl:px-8">
        @include('layouts.partials.topbar')

        <div data-sidebar-workspace data-desktop-expanded="true" data-drawer-open="false"
             class="group/workspace mt-4 min-w-0 sm:mt-5 lg:grid lg:grid-cols-[15rem_minmax(0,1fr)] lg:items-start lg:gap-x-5 lg:data-[desktop-expanded=false]:grid-cols-[0rem_minmax(0,1fr)] lg:data-[desktop-expanded=false]:gap-x-0 motion-safe:lg:transition-[grid-template-columns,column-gap] motion-safe:lg:duration-200">
            <div data-sidebar-backdrop hidden aria-hidden="true" class="fixed inset-0 z-40 bg-bank-900/55 lg:hidden"></div>
            @include('layouts.partials.sidebar')

            <main id="main" data-sidebar-background tabindex="-1" class="@container/workspace min-w-0 scroll-mt-28 space-y-5">
                @if(session('success'))<x-alert>{{ session('success') }}</x-alert>@endif
                @if(session('error'))<x-alert tone="error">{{ session('error') }}</x-alert>@endif
                @if($errors->any())<x-alert tone="error"><ul class="list-disc pl-4">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-alert>@endif
                @yield('content')
            </main>
        </div>
    </div>
    <x-modal />
</body>
</html>
