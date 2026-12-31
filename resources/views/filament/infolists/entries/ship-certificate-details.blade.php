@php
    $companyName = match (strtoupper((string) $record->company)) {
        'LBA' => 'PT Lautan Berkah Amanah',
        default => 'PT Lautan Berkah Internasional',
    };

    $imageAttachments = [];
    $pdfAttachments = [];

    foreach ($record->attachments ?? [] as $attachment) {
        $extension = strtolower(pathinfo($attachment, PATHINFO_EXTENSION));
        $url = \Illuminate\Support\Facades\Storage::disk('local')->temporaryUrl(
            $attachment,
            now()->addMinutes(30),
        );

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'], true)) {
            $imageAttachments[] = ['name' => basename($attachment), 'url' => $url];
        } elseif ($extension === 'pdf') {
            $pdfAttachments[] = ['name' => basename($attachment), 'url' => $url];
        }
    }
@endphp

<div class="w-full min-w-0 overflow-x-auto rounded-2xl border border-slate-300 bg-white shadow-sm ring-1 ring-black/5 dark:border-slate-700 dark:bg-slate-900 dark:ring-white/5">
    <div class="min-w-[850px] bg-white text-xs leading-5 text-slate-800 dark:bg-slate-900 dark:text-slate-100">
        <table class="w-full table-fixed border-collapse">
            <tbody>
                <tr>
                    <td class="w-1/3 border border-slate-300 p-3 text-center dark:border-slate-600">
                        <div class="flex flex-col items-center gap-1">
                            <img src="{{ asset('images/lbilogo_rendered.png') }}" alt="Logo PT Lautan Berkah" class="h-10 w-10 object-contain">
                            <span class="text-[11px] font-bold uppercase leading-tight text-slate-700 dark:text-slate-200">{{ $companyName }}</span>
                        </div>
                    </td>
                    <td class="w-1/3 border border-slate-300 px-3 text-center text-xl font-extrabold uppercase tracking-tight text-slate-900 dark:border-slate-600 dark:text-white">
                        Sertifikat Kapal
                    </td>
                    <td class="w-1/3 border border-slate-300 p-0 text-[10px] dark:border-slate-600">
                        <table class="w-full border-collapse">
                            <tbody>
                                <tr>
                                    <th class="border border-slate-200 px-2 py-1 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">Status</th>
                                    <td class="border border-slate-200 px-2 py-1 font-semibold text-slate-800 dark:border-slate-700 dark:text-slate-200">
                                        {{ $record->purchase_request_id !== null ? 'Dana diajukan' : ($record->isExpired() ? 'Sudah kadaluarsa' : ($record->isExpiringSoon() ? 'Segera kadaluarsa' : 'Aktif')) }}
                                    </td>
                                </tr>
                                <tr>
                                    <th class="border border-slate-200 px-2 py-1 text-left font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">Perusahaan</th>
                                    <td class="border border-slate-200 px-2 py-1 text-slate-800 dark:border-slate-700 dark:text-slate-200">{{ strtoupper($record->company) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </tbody>
        </table>

        <table class="w-full table-fixed border-collapse">
            <tbody>
                <tr>
                    <th class="w-40 border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Nama Kapal</th>
                    <td class="border border-slate-300 px-3 py-2 font-semibold text-slate-900 dark:border-slate-600 dark:text-white">{{ $record->ship_name }}</td>
                </tr>
                <tr>
                    <th class="w-40 border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Jenis Kapal</th>
                    <td class="border border-slate-300 px-3 py-2 text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ $record->ship_type }}</td>
                </tr>
                <tr>
                    <th class="w-40 border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Biaya Sertifikat</th>
                    <td class="border border-slate-300 px-3 py-2 font-semibold text-slate-800 dark:border-slate-600 dark:text-slate-100">Rp {{ number_format((float) $record->certificate_cost, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <th class="w-40 border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Tanggal Terbit</th>
                    <td class="border border-slate-300 px-3 py-2 text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ $record->issued_at?->format('d-m-Y') ?: '-' }}</td>
                </tr>
                <tr>
                    <th class="w-40 border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Tanggal Kadaluarsa</th>
                    <td class="border border-slate-300 px-3 py-2 text-slate-700 dark:border-slate-600 dark:text-slate-200">{{ $record->expires_at?->format('d-m-Y') ?: '-' }}</td>
                </tr>
            </tbody>
        </table>

        <table class="w-full table-fixed border-collapse">
            <tbody>
                <tr>
                    <th colspan="2" class="border border-slate-300 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">
                        Lampiran
                    </th>
                </tr>
                <tr>
                    <td colspan="2" class="border border-slate-300 px-3 py-3 text-slate-700 dark:border-slate-600 dark:text-slate-200">
                        @if ($imageAttachments !== [] || $pdfAttachments !== [])
                            <div class="flex flex-col gap-3">
                                @if ($imageAttachments !== [])
                                    <details class="rounded-lg border border-gray-200 dark:border-white/10">
                                        <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-gray-950 hover:bg-gray-50 dark:text-white dark:hover:bg-white/5">
                                            Lampiran Gambar
                                        </summary>
                                        <div class="p-3 pt-0">
                                            <div class="grid grid-cols-2 gap-3">
                                                @foreach ($imageAttachments as $attachment)
                                                    <div x-data class="min-w-0">
                                                        <button
                                                            type="button"
                                                            @click="$refs.imagePreview.showModal()"
                                                            class="block w-full cursor-zoom-in rounded-lg border border-gray-200 p-2 text-start hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 dark:border-white/10 dark:hover:bg-white/5"
                                                        >
                                                            <img src="{{ $attachment['url'] }}" alt="Thumbnail {{ $attachment['name'] }}" loading="lazy" class="aspect-square w-full rounded-md bg-gray-50 object-contain dark:bg-gray-900">
                                                            <span class="mt-2 block truncate text-xs text-gray-600 dark:text-gray-300">{{ $attachment['name'] }}</span>
                                                        </button>
                                                        <dialog x-ref="imagePreview" @click="$event.target === $el && $el.close()" class="fixed inset-0 m-auto max-h-[90vh] max-w-[90vw] overflow-visible bg-transparent p-0 backdrop:bg-gray-950/80">
                                                            <div class="flex max-h-[90vh] max-w-[90vw] flex-col items-end gap-2">
                                                                <button type="button" @click="$refs.imagePreview.close()" class="rounded-md bg-white px-3 py-1.5 text-sm font-medium text-gray-950 shadow">Tutup</button>
                                                                <img src="{{ $attachment['url'] }}" alt="Pratinjau {{ $attachment['name'] }}" class="max-h-[85vh] max-w-[90vw] rounded-lg object-contain">
                                                            </div>
                                                        </dialog>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </details>
                                @endif

                                @if ($pdfAttachments !== [])
                                    <details class="rounded-lg border border-gray-200 dark:border-white/10">
                                        <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-gray-950 hover:bg-gray-50 dark:text-white dark:hover:bg-white/5">
                                            Lampiran Dokumen PDF
                                        </summary>
                                        <div class="flex flex-col gap-3 p-3 pt-0">
                                            @foreach ($pdfAttachments as $attachment)
                                                <div x-data="{ isOpen: false }" class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                                                    <button
                                                        type="button"
                                                        @click="isOpen = !isOpen"
                                                        :aria-expanded="isOpen.toString()"
                                                        class="inline-flex items-center gap-2 text-start text-sm font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400"
                                                    >
                                                        <span>Lihat PDF:</span>
                                                        <span>{{ $attachment['name'] }}</span>
                                                    </button>

                                                    <template x-if="isOpen">
                                                        <div class="mt-3">
                                                            <purchase-request-pdf-preview
                                                                data-pdf-url="{{ $attachment['url'] }}"
                                                                role="region"
                                                                aria-label="Pratinjau {{ $attachment['name'] }}"
                                                            >
                                                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                                                    <button type="button" data-action="rotate" aria-pressed="false" class="inline-flex items-center rounded-md border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:text-gray-200 dark:hover:bg-white/5">
                                                                        <span data-portrait-label>Putar ke landscape</span>
                                                                        <span data-landscape-label hidden>Kembalikan ke potret</span>
                                                                    </button>
                                                                    <a href="{{ $attachment['url'] }}" target="_blank" rel="noopener noreferrer" class="text-sm text-primary-600 hover:text-primary-500 dark:text-primary-400">Buka di tab baru</a>
                                                                </div>

                                                                <div class="purchase-request-pdf-frame">
                                                                    <div class="purchase-request-pdf-scroll" data-pdf-container>
                                                                        <div class="pdfViewer purchase-request-pdf-viewer" data-pdf-viewer></div>
                                                                    </div>
                                                                </div>

                                                                <p data-pdf-loading role="status" class="mt-2 text-sm text-gray-500 dark:text-gray-400">Memuat pratinjau PDF...</p>
                                                                <p data-pdf-error hidden role="alert" class="mt-2 text-sm text-danger-600 dark:text-danger-400"></p>
                                                            </purchase-request-pdf-preview>
                                                        </div>
                                                    </template>
                                                </div>
                                            @endforeach
                                        </div>
                                    </details>
                                @endif
                            </div>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
