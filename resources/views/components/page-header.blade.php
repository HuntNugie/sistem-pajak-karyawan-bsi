@props(['title', 'description' => null])
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $title }}</h1>
        @if($description)<p class="mt-2 text-sm text-ink/70">{{ $description }}</p>@endif
    </div>
    <div class="flex flex-wrap gap-2">{{ $slot }}</div>
</div>
