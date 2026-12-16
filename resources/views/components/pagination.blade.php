@props(['paginator'])
@if($paginator->hasPages())<div class="rounded-xl bg-white px-4 py-3">{{ $paginator->links() }}</div>@endif
