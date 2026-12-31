<div class="flex h-[min(80dvh,60rem)] w-full items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-950">
    @if ($isImage)
        <img
            src="{{ $proofUrl }}"
            alt="Bukti pembayaran PERDA"
            class="h-full w-full object-contain"
        />
    @else
        <iframe
            src="{{ $proofUrl }}"
            title="Bukti pembayaran PERDA"
            class="h-full w-full border-0"
        ></iframe>
    @endif
</div>
