@if ($referenceAttachments !== [])
    <div class="space-y-4">
        @foreach ($referenceAttachments as $reference)
            <article class="overflow-hidden rounded-lg border border-gray-300 bg-white dark:border-gray-700 dark:bg-gray-950">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                    <h4 class="min-w-0 flex-1 text-sm font-semibold text-gray-900 dark:text-gray-100">
                        {{ $reference['label'] }}
                    </h4>
                    <button
                        type="button"
                        x-on:click="$dispatch('purchase-request-remove-reference', { reference: @js($reference['key']) })"
                        class="inline-flex shrink-0 items-center rounded-md bg-red-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-red-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-950"
                    >
                        Hapus Lampiran
                    </button>
                </header>

                <div class="p-3">
                    @switch($reference['type'])
                        @case('ship-certificate')
                            @include('filament.infolists.entries.ship-certificate-details', ['record' => $reference['record']])
                            @break
                        @case('inspection-report')
                            @include('filament.infolists.entries.inspection-report-details', ['record' => $reference['record']])
                            @break
                        @case('commercial-bid-tabulation')
                            @include('filament.infolists.entries.commercial-bid-tabulation-document', ['record' => $reference['record']])
                            @break
                        @case('purchase-plan')
                            @include('filament.infolists.entries.purchase-plan-order-document', ['record' => $reference['record']])
                            @break
                        @case('petty-cash')
                            @include('petty-cashes.form-sheet', ['record' => $reference['record']])
                            @break
                    @endswitch
                </div>
            </article>
        @endforeach
    </div>
@else
    <p class="text-sm text-gray-600 dark:text-gray-400">
        Belum ada lampiran referensi. Pilih referensi pada item untuk menambahkan dokumen ke lampiran ini.
    </p>
@endif
