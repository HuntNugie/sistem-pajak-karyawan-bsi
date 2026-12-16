@props(['action', 'message' => 'Hapus data ini?'])
<form method="post" action="{{ $action }}" data-confirm="{{ $message }}" class="inline-flex">
    @csrf
    @method('DELETE')
    <x-button variant="danger">Hapus</x-button>
</form>
