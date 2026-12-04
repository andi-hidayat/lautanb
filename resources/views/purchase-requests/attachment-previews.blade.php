@php
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];
    $attachmentPaths = $getState() ?? [];
    $imagePaths = array_values(array_filter(
        $attachmentPaths,
        fn (string $path): bool => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $imageExtensions, true),
    ));
    $pdfPaths = array_values(array_filter(
        $attachmentPaths,
        fn (string $path): bool => strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf',
    ));
    $otherPaths = array_values(array_filter(
        $attachmentPaths,
        fn (string $path): bool => ! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), [...$imageExtensions, 'pdf'], true),
    ));
@endphp

<div class="flex flex-col gap-3">
    @if ($imagePaths !== [])
        <details class="rounded-lg border border-gray-200 dark:border-white/10">
            <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-gray-950 hover:bg-gray-50 dark:text-white dark:hover:bg-white/5">
                Lampiran Gambar
            </summary>
            <div class="p-3 pt-0">
                <div class="grid grid-cols-2 gap-3">
                    @foreach ($imagePaths as $path)
                        @php
                            $attachmentUrl = $record->attachmentUrl($path);
                        @endphp
                        <div x-data class="min-w-0">
                            <button
                                type="button"
                                data-image-preview
                                @click="$refs.imagePreview.showModal()"
                                class="block w-full cursor-zoom-in rounded-lg border border-gray-200 p-2 text-start hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 dark:border-white/10 dark:hover:bg-white/5"
                                aria-label="Lihat gambar {{ basename($path) }}"
                            >
                                <img
                                    src="{{ $attachmentUrl }}"
                                    alt="Thumbnail {{ basename($path) }}"
                                    loading="lazy"
                                    class="aspect-square w-full rounded-md bg-gray-50 object-contain dark:bg-gray-900"
                                >
                                <span class="mt-2 block truncate text-xs text-gray-600 dark:text-gray-300">
                                    {{ basename($path) }}
                                </span>
                            </button>

                            <dialog
                                x-ref="imagePreview"
                                @click="$event.target === $el && $el.close()"
                                class="fixed inset-0 m-auto max-h-[90vh] max-w-[90vw] overflow-visible bg-transparent p-0 backdrop:bg-gray-950/80"
                                aria-label="Pratinjau {{ basename($path) }}"
                            >
                                <div class="flex max-h-[90vh] max-w-[90vw] flex-col items-end gap-2">
                                    <button
                                        type="button"
                                        @click="$refs.imagePreview.close()"
                                        class="rounded-md bg-white px-3 py-1.5 text-sm font-medium text-gray-950 shadow"
                                    >
                                        Tutup
                                    </button>
                                    <img
                                        src="{{ $attachmentUrl }}"
                                        alt="Pratinjau {{ basename($path) }}"
                                        class="max-h-[85vh] max-w-[90vw] rounded-lg object-contain"
                                    >
                                </div>
                            </dialog>
                        </div>
                    @endforeach
                </div>
            </div>
        </details>
    @endif

    @if ($pdfPaths !== [])
        <details class="rounded-lg border border-gray-200 dark:border-white/10">
            <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-gray-950 hover:bg-gray-50 dark:text-white dark:hover:bg-white/5">
                Lampiran Dokumen PDF
            </summary>
            <div class="flex flex-col gap-3 p-3 pt-0">
                @foreach ($pdfPaths as $path)
                    @php
                        $attachmentUrl = $record->attachmentUrl($path);
                    @endphp
                    <div x-data="{ isOpen: false }" class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                        <button
                            type="button"
                            @click="isOpen = !isOpen"
                            :aria-expanded="isOpen.toString()"
                            class="inline-flex items-center gap-2 text-start text-sm font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400"
                        >
                            <span>Lihat PDF:</span>
                            <span>{{ basename($path) }}</span>
                        </button>

                        <template x-if="isOpen">
                            <div class="mt-3">
                                <purchase-request-pdf-preview
                                    data-pdf-url="{{ $attachmentUrl }}"
                                    role="region"
                                    aria-label="Pratinjau {{ basename($path) }}"
                                >
                                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                        <button
                                            type="button"
                                            data-action="rotate"
                                            aria-pressed="false"
                                            class="inline-flex items-center rounded-md border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:text-gray-200 dark:hover:bg-white/5"
                                        >
                                            <span data-portrait-label>Putar ke landscape</span>
                                            <span data-landscape-label hidden>Kembalikan ke potret</span>
                                        </button>
                                        <a
                                            href="{{ $attachmentUrl }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-sm text-primary-600 hover:text-primary-500 dark:text-primary-400"
                                        >
                                            Buka di tab baru
                                        </a>
                                    </div>

                                    <div class="purchase-request-pdf-frame">
                                        <div class="purchase-request-pdf-scroll" data-pdf-container>
                                            <div class="pdfViewer purchase-request-pdf-viewer" data-pdf-viewer></div>
                                        </div>
                                    </div>

                                    <p data-pdf-loading role="status" class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                        Memuat pratinjau PDF...
                                    </p>
                                    <p data-pdf-error hidden role="alert" class="mt-2 text-sm text-danger-600 dark:text-danger-400"></p>
                                </purchase-request-pdf-preview>
                            </div>
                        </template>
                    </div>
                @endforeach
            </div>
        </details>
    @endif

    @if ($otherPaths !== [])
        <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Lampiran Lainnya</h3>
        @foreach ($otherPaths as $path)
            @php
                $attachmentUrl = $record->attachmentUrl($path);
            @endphp
            <div>
                <a
                    href="{{ $attachmentUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-sm text-primary-600 hover:text-primary-500 dark:text-primary-400"
                >
                    {{ basename($path) }}
                </a>
            </div>
        @endforeach
    @endif
</div>
