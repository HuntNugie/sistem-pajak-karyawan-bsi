<dialog id="confirmation" aria-labelledby="confirmation-title" aria-describedby="confirmation-question" class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-2xl border border-line bg-surface p-6 text-ink shadow-xl backdrop:bg-ink/55">
    <h2 id="confirmation-title" class="text-lg font-bold">Konfirmasi tindakan</h2>
    <p id="confirmation-question" data-question class="mt-2 text-sm text-ink/75"></p>
    <div class="mt-5 flex flex-wrap justify-end gap-2">
        <x-button type="button" variant="secondary" data-cancel autofocus>Batal</x-button>
        <x-button type="button" variant="danger" data-accept>Lanjutkan</x-button>
    </div>
</dialog>
