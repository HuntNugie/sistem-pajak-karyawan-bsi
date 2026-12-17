@props(['paginator'])
@if($paginator->hasPages())<div class="rounded-xl border border-line bg-surface px-3 py-3 sm:px-4 [&_a:focus-visible]:outline-2 [&_a:focus-visible]:outline-offset-2 [&_a:focus-visible]:outline-focus">{{ $paginator->links() }}</div>@endif
