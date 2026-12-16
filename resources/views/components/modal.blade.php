<dialog id="confirmation" aria-labelledby="confirmation-title" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-bank-200 bg-white p-6 text-ink shadow-xl backdrop:bg-ink/55">
    <h2 id="confirmation-title" class="text-lg font-bold">Konfirmasi tindakan</h2>
    <p data-question class="mt-2 text-sm text-ink/75"></p>
    <div class="mt-5 flex justify-end gap-2">
        <x-button type="button" variant="secondary" data-cancel>Batal</x-button>
        <x-button type="button" variant="danger" data-accept>Lanjutkan</x-button>
    </div>
</dialog>
