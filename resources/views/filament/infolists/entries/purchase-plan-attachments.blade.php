@php
    $imageAttachments = [];
    $pdfAttachments = [];

    foreach ($record->items as $item) {
        foreach ($item->imageAttachmentPaths() as $path) {
            $imageAttachments[] = [
                'item' => $item->item_name,
                'path' => $path,
                'url' => $item->attachmentUrl($path),
            ];
        }

        foreach ($item->pdf_attachments ?? [] as $path) {
            if (! is_string($path) || blank($path)) {
                continue;
            }

            $pdfAttachments[] = [
                'item' => $item->item_name,
                'path' => $path,
                'url' => $item->attachmentUrl($path),
            ];
        }
    }
@endphp

<div class="space-y-5">
    @if ($imageAttachments !== [])
        <section>
            <h3 class="mb-3 text-sm font-semibold text-gray-950 dark:text-white">Lampiran Gambar</h3>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($imageAttachments as $attachment)
                    <article class="min-w-0 rounded-lg border border-gray-200 p-3 dark:border-white/10">
                        @if ($attachment['url'] !== null)
                            <a
                                href="{{ $attachment['url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="block"
                            >
                                <img
                                    src="{{ $attachment['url'] }}"
                                    alt="{{ $attachment['item'] }} - {{ basename($attachment['path']) }}"
                                    loading="lazy"
                                    class="max-h-64 w-full rounded-md bg-gray-50 object-contain dark:bg-gray-900"
                                >
                            </a>
                        @else
                            <p role="status" class="text-sm text-gray-500 dark:text-gray-400">
                                File gambar {{ basename($attachment['path']) }} tidak ditemukan.
                            </p>
                        @endif

                        <p class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $attachment['item'] }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ basename($attachment['path']) }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($pdfAttachments !== [])
        <section>
            <h3 class="mb-3 text-sm font-semibold text-gray-950 dark:text-white">Lampiran Dokumen PDF</h3>
            <div class="space-y-2">
                @foreach ($pdfAttachments as $attachment)
                    <article class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                        <div class="mb-2">
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $attachment['item'] }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ basename($attachment['path']) }}</p>
                        </div>

                        @if ($attachment['url'] !== null)
                            <div x-data="{ isOpen: false }">
                                <button
                                    type="button"
                                    @click="isOpen = !isOpen"
                                    :aria-expanded="isOpen.toString()"
                                    class="inline-flex items-center gap-2 text-start text-sm font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400"
                                >
                                    <span>Lihat PDF:</span>
                                    <span>{{ basename($attachment['path']) }}</span>
                                </button>

                                <template x-if="isOpen">
                                    <div class="mt-3">
                                        <purchase-request-pdf-preview
                                            data-pdf-url="{{ $attachment['url'] }}"
                                            role="region"
                                            aria-label="Pratinjau {{ basename($attachment['path']) }}"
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
                                                    href="{{ $attachment['url'] }}"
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
                        @else
                            <span role="status" class="text-sm text-gray-500 dark:text-gray-400">File PDF tidak ditemukan.</span>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
