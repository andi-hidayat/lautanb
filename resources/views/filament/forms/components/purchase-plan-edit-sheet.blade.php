@php
    $initialItems = is_array($initialItems ?? null) ? array_values($initialItems) : [];
    if ($initialItems === []) {
        $initialItems = [[
            'item_name' => '',
            'quantity' => 1,
            'unit' => '',
            'unit_price' => 0,
            'total_cost' => 0,
        ]];
    }
@endphp

<div
    x-data="{
        items: @js($initialItems),
        signatureCanvas: null,
        signatureContext: null,
        drawing: false,
        signature: @js(auth()->user()?->getSignatureDataUrl()),
        signatureResizeObserver: null,
        signatureResolutionQuery: null,
        onSignatureResize: null,
        syncItems() {
            $wire.$set('data.items', JSON.parse(JSON.stringify(this.items)))
        },
        initSignature() {
            this.signatureCanvas = this.$refs.signatureCanvas

            if (! this.signatureCanvas) {
                return
            }

            this.signatureContext = this.signatureCanvas.getContext('2d')

            this.onSignatureResize = () => this.resizeSignatureCanvas()
            this.signatureResizeObserver = new ResizeObserver(this.onSignatureResize)
            this.signatureResizeObserver.observe(this.signatureCanvas)
            this.signatureResolutionQuery = window.matchMedia(`(resolution: ${window.devicePixelRatio || 1}dppx)`)
            this.signatureResolutionQuery.addEventListener('change', this.onSignatureResize)
            window.addEventListener('resize', this.onSignatureResize)
            this.resizeSignatureCanvas()

            if (this.signature) {
                $wire.$set('data.creator_signature', this.signature)
            }

            this.$nextTick(() => this.redrawSignature())
        },
        resizeSignatureCanvas() {
            const ratio = Math.max(window.devicePixelRatio || 1, 1)
            const width = this.signatureCanvas.clientWidth
            const height = this.signatureCanvas.clientHeight
            const canvasWidth = Math.round(width * ratio)
            const canvasHeight = Math.round(height * ratio)

            if (! canvasWidth || ! canvasHeight || (this.signatureCanvas.width === canvasWidth && this.signatureCanvas.height === canvasHeight)) {
                return
            }

            const signature = this.drawing
                ? this.signatureCanvas.toDataURL('image/png')
                : this.signature

            this.signatureCanvas.width = canvasWidth
            this.signatureCanvas.height = canvasHeight
            this.signatureContext.setTransform(ratio, 0, 0, ratio, 0, 0)
            this.signatureContext.lineWidth = 2
            this.signatureContext.lineCap = 'round'
            this.signatureContext.strokeStyle = '#0f172a'

            if (signature) {
                this.drawSignatureImage(signature)
            }
        },
        getSignatureCoordinates(event) {
            const bounds = this.signatureCanvas.getBoundingClientRect()
            const ratio = Math.max(window.devicePixelRatio || 1, 1)

            if (! bounds.width || ! bounds.height) {
                return null
            }

            return {
                x: (event.clientX - bounds.left) * (this.signatureCanvas.width / ratio / bounds.width),
                y: (event.clientY - bounds.top) * (this.signatureCanvas.height / ratio / bounds.height),
            }
        },
        beginSignature(event) {
            if (event.pointerType === 'mouse' && event.button !== 0) {
                return
            }

            const coordinates = this.getSignatureCoordinates(event)

            if (! coordinates) {
                return
            }

            this.drawing = true
            this.signatureCanvas.setPointerCapture(event.pointerId)
            this.signatureContext.beginPath()
            this.signatureContext.moveTo(coordinates.x, coordinates.y)
        },
        drawSignature(event) {
            if (! this.drawing) {
                return
            }

            const coordinates = this.getSignatureCoordinates(event)

            if (! coordinates) {
                return
            }

            this.signatureContext.lineTo(coordinates.x, coordinates.y)
            this.signatureContext.stroke()
        },
        finishSignature(event) {
            if (! this.drawing) {
                return
            }

            this.drawing = false

            if (this.signatureCanvas.hasPointerCapture(event.pointerId)) {
                this.signatureCanvas.releasePointerCapture(event.pointerId)
            }

            this.signature = this.signatureCanvas.toDataURL('image/png')
            $wire.$set('data.creator_signature', this.signature)
        },
        drawSignatureImage(signature) {
            const width = this.signatureCanvas.clientWidth
            const height = this.signatureCanvas.clientHeight
            const image = new Image()
            image.onload = () => {
                this.signatureContext.clearRect(0, 0, width, height)
                this.signatureContext.drawImage(image, 0, 0, width, height)
            }
            image.src = signature
        },
        clearSignature() {
            this.signatureContext.clearRect(0, 0, this.signatureCanvas.width, this.signatureCanvas.height)
            this.signature = null
            $wire.$set('data.creator_signature', null)
        },
        destroy() {
            this.signatureResizeObserver?.disconnect()
            this.signatureResolutionQuery?.removeEventListener('change', this.onSignatureResize)
            window.removeEventListener('resize', this.onSignatureResize)
        },
        redrawSignature() {
            if (! this.signature) {
                return
            }

            this.drawSignatureImage(this.signature)
        },
        pasteProfileSignature() {
            const profileSignature = @js(auth()->user()?->getSignatureDataUrl())

            if (! profileSignature) {
                return
            }

            this.signature = profileSignature
            $wire.$set('data.creator_signature', profileSignature)
            this.redrawSignature()
        },
        addItem() {
            this.items.push({ item_name: '', quantity: 1, unit: '', unit_price: 0, total_cost: 0 })
            this.syncItems()
        },
        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1)
                this.syncItems()
            }
        },
        recalculate(item) {
            item.quantity = Number(item.quantity) || 0
            item.unit_price = Number(item.unit_price) || 0
            item.total_cost = item.quantity * item.unit_price
            this.syncItems()
        }
    }"
    class="w-full min-w-0 rounded-xl border border-slate-300 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900"
>
    <table class="w-full table-fixed border-collapse text-xs">
        <tbody>
            <tr>
                <td class="w-1/4 border border-slate-300 p-3 text-center align-middle dark:border-slate-600">
                    <img src="{{ asset('images/company-logo.png') }}" alt="Logo PT Lautan Berkah" class="mx-auto mb-1 h-14 w-auto object-contain">
                    <div class="text-xs font-bold uppercase leading-tight tracking-wide text-slate-900 dark:text-white">
                        PT Lautan Berkah<br>{{ auth()->user()?->company === 'lba' ? 'AMANAH' : 'INTERNASIONAL' }}
                    </div>
                </td>
                <td class="w-[44%] border border-slate-300 px-3 text-center align-middle text-xl font-extrabold uppercase tracking-tight text-slate-900 dark:border-slate-600 dark:text-white">
                    Form <span x-text="$wire.data.document_type === 'service_order' ? 'Service Order' : 'Purchase Order'"></span>
                </td>
                <td class="w-[32%] border border-slate-300 p-0 align-top dark:border-slate-600">
                    <table class="w-full border-collapse">
                        <tbody>
                            <tr>
                                <th class="w-1/2 border-b border-r border-slate-300 bg-slate-50 px-2 py-1 text-left font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Jenis Order</th>
                                <td class="border-b border-slate-300 p-1 dark:border-slate-700">
                                    <select wire:model.live="data.document_type" class="w-full rounded border border-slate-300 bg-white px-2 py-1 dark:border-slate-600 dark:bg-slate-900">
                                        <option value="purchase_order">Purchase Order</option>
                                        <option value="service_order">Service Order</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th class="border-b border-r border-slate-300 bg-slate-50 px-2 py-1 text-left font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">No. Order</th>
                                <td class="border-b border-slate-300 p-1 dark:border-slate-700">
                                    <input wire:model="data.order_number" readonly class="w-full rounded border border-slate-300 bg-slate-100 px-2 py-1 dark:border-slate-600 dark:bg-slate-800">
                                </td>
                            </tr>
                            <tr>
                                <th class="border-r border-slate-300 bg-slate-50 px-2 py-1 text-left font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Tanggal</th>
                                <td class="p-1">
                                    <input wire:model="data.order_date" readonly class="w-full rounded border border-slate-300 bg-slate-100 px-2 py-1 dark:border-slate-600 dark:bg-slate-800">
                                </td>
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
                <th class="w-28 border border-slate-300 bg-slate-50 px-2 py-2 text-left dark:border-slate-600 dark:bg-slate-800/70">To</th>
                <td class="border border-slate-300 p-1 dark:border-slate-600"><input wire:model.live="data.recipient_name" class="w-full rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></td>
                <th class="w-28 border border-slate-300 bg-slate-50 px-2 py-2 text-left dark:border-slate-600 dark:bg-slate-800/70">Project</th>
                <td class="border border-slate-300 p-1 dark:border-slate-600"><input wire:model.live="data.purchase_item_name" class="w-full rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></td>
            </tr>
            <tr>
                <th class="border border-slate-300 bg-slate-50 px-2 py-2 text-left dark:border-slate-600 dark:bg-slate-800/70">Telp / Fax</th>
                <td class="border border-slate-300 p-1 dark:border-slate-600"><input wire:model.live="data.recipient_phone" class="w-full rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></td>
                <th class="border border-slate-300 bg-slate-50 px-2 py-2 text-left dark:border-slate-600 dark:bg-slate-800/70">Requisition</th>
                <td class="border border-slate-300 p-1 dark:border-slate-600"><input wire:model.live="data.requisition_number" class="w-full rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></td>
            </tr>
            <tr>
                <th class="border border-slate-300 bg-slate-50 px-2 py-2 text-left dark:border-slate-600 dark:bg-slate-800/70">Attention</th>
                <td class="border border-slate-300 p-1 dark:border-slate-600"><input wire:model.live="data.attention" class="w-full rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></td>
                <th class="border border-slate-300 bg-slate-50 px-2 py-2 text-left dark:border-slate-600 dark:bg-slate-800/70">Quotation No.</th>
                <td class="border border-slate-300 p-1 dark:border-slate-600"><input wire:model.live="data.quotation_number" class="w-full rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></td>
            </tr>
            <tr>
                <th class="border border-slate-300 bg-slate-50 px-2 py-2 text-left align-top dark:border-slate-600 dark:bg-slate-800/70">Address</th>
                <td class="border border-slate-300 p-1 dark:border-slate-600"><textarea wire:model.live="data.recipient_address" rows="2" class="w-full rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></textarea></td>
                <th class="border border-slate-300 bg-slate-50 px-2 py-2 text-left align-top dark:border-slate-600 dark:bg-slate-800/70">Purpose</th>
                <td class="border border-slate-300 p-1 dark:border-slate-600"><textarea wire:model.live="data.purpose" rows="2" class="w-full rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></textarea></td>
            </tr>
        </tbody>
    </table>

    <table class="w-full table-fixed border-collapse">
        <thead>
            <tr>
                <th class="w-10 border border-slate-300 bg-slate-100 px-2 py-2 dark:border-slate-600 dark:bg-slate-800">No</th>
                <th class="border border-slate-300 bg-slate-100 px-2 py-2 text-left dark:border-slate-600 dark:bg-slate-800">Description</th>
                <th class="w-20 border border-slate-300 bg-slate-100 px-2 py-2 dark:border-slate-600 dark:bg-slate-800">Qty</th>
                <th class="w-24 border border-slate-300 bg-slate-100 px-2 py-2 dark:border-slate-600 dark:bg-slate-800">Satuan</th>
                <th class="w-32 border border-slate-300 bg-slate-100 px-2 py-2 dark:border-slate-600 dark:bg-slate-800">Price</th>
                <th class="w-32 border border-slate-300 bg-slate-100 px-2 py-2 dark:border-slate-600 dark:bg-slate-800">Total Price</th>
                <th class="w-16 border border-slate-300 bg-slate-100 px-1 py-2 dark:border-slate-600 dark:bg-slate-800">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <template x-for="(item, index) in items" :key="index">
                <tr>
                    <td class="border border-slate-300 px-2 py-2 text-center dark:border-slate-600" x-text="index + 1"></td>
                    <td class="border border-slate-300 p-1 dark:border-slate-600"><input x-model="item.item_name" @input="syncItems" class="w-full rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></td>
                    <td class="border border-slate-300 p-1 dark:border-slate-600"><input type="number" min="1" x-model.number="item.quantity" @input="recalculate(item)" class="w-full rounded border border-slate-300 px-2 py-1 text-right dark:border-slate-600 dark:bg-slate-900"></td>
                    <td class="border border-slate-300 p-1 dark:border-slate-600"><input x-model="item.unit" @input="syncItems" class="w-full rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></td>
                    <td class="border border-slate-300 p-1 dark:border-slate-600"><input type="number" min="0" x-model.number="item.unit_price" @input="recalculate(item)" class="w-full rounded border border-slate-300 px-2 py-1 text-right dark:border-slate-600 dark:bg-slate-900"></td>
                    <td class="border border-slate-300 px-2 py-2 text-right font-semibold dark:border-slate-600" x-text="new Intl.NumberFormat('id-ID').format(item.total_cost || 0)"></td>
                    <td class="border border-slate-300 p-1 text-center dark:border-slate-600"><button type="button" x-on:click="removeItem(index)" class="text-red-600">✕</button></td>
                </tr>
            </template>
        </tbody>
    </table>

    <div class="flex items-center justify-between gap-3 border-x border-b border-slate-300 p-2 dark:border-slate-600">
        <button type="button" x-on:click="addItem" style="background-color:#2563eb;color:#ffffff;display:inline-flex;align-items:center;gap:0.25rem;border:2px solid #1d4ed8;border-radius:0.375rem;padding:0.5rem 1rem;font-size:0.875rem;font-weight:700;cursor:pointer;">
            <span aria-hidden="true">+</span>
            Tambah Item
        </button>
        <div class="grid grid-cols-2 gap-2">
            <label class="text-right">PPN <input type="number" wire:model.live="data.tax_amount" class="ml-2 w-32 rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></label>
            <label class="text-right">PPh <input type="number" wire:model.live="data.pph_amount" class="ml-2 w-32 rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></label>
        </div>
    </div>

    <table class="w-full table-fixed border-collapse">
        <tbody>
            <tr>
                <th class="w-28 border border-slate-300 bg-slate-50 px-2 py-2 text-left font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800/70 dark:text-slate-300">Total</th>
                <td class="border border-slate-300 px-3 py-2 text-right font-bold text-slate-900 dark:border-slate-600 dark:text-white">
                    <span x-text="new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(
                        items.reduce((sum, item) => sum + (Number(item.total_cost) || 0), 0)
                        + (Number($wire.data.tax_amount) || 0)
                        + (Number($wire.data.pph_amount) || 0)
                    )"></span>
                </td>
            </tr>
        </tbody>
    </table>

    <table class="w-full table-fixed border-collapse">
        <tbody>
            <tr>
                <th class="w-28 border border-slate-300 bg-slate-50 px-2 py-2 text-left align-top dark:border-slate-600 dark:bg-slate-800/70">Comment</th>
                <td class="border border-slate-300 p-1 dark:border-slate-600"><textarea wire:model.live="data.special_comments" rows="3" class="w-full rounded border border-slate-300 px-2 py-1 dark:border-slate-600 dark:bg-slate-900"></textarea></td>
            </tr>
        </tbody>
    </table>

    <table class="w-full table-fixed border-collapse">
        <tbody>
            <tr>
                <th class="w-1/2 border border-slate-300 bg-slate-100 px-3 py-2 text-center font-semibold uppercase tracking-wide text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Dibuat Oleh</th>
                <th class="w-1/2 border border-slate-300 bg-slate-100 px-3 py-2 text-center font-semibold uppercase tracking-wide text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Authorized</th>
            </tr>
            <tr>
                <td class="border border-slate-300 p-3 dark:border-slate-600">
                    <canvas
                        x-ref="signatureCanvas"
                        x-init="initSignature"
                        x-on:pointerdown.prevent="beginSignature"
                        x-on:pointermove.prevent="drawSignature"
                        x-on:pointerup.prevent="finishSignature"
                        x-on:pointercancel.prevent="finishSignature"
                        class="h-40 w-full touch-none rounded-lg border border-slate-300 bg-white dark:border-slate-600 dark:bg-slate-950"
                    ></canvas>
                    <div class="mt-1 flex items-center justify-between gap-2">
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ auth()->user()?->name }}</span>
                        <div class="flex items-center gap-1">
                            <button type="button" x-on:click="pasteProfileSignature" class="rounded border border-primary-300 px-1.5 py-0.5 text-[11px] font-medium text-primary-700 dark:border-primary-700 dark:text-primary-300">Tempel TTD</button>
                            <button type="button" x-on:click="clearSignature" class="rounded border border-red-300 px-1.5 py-0.5 text-[11px] font-medium text-red-700 dark:border-red-700 dark:text-red-300">Kosongkan</button>
                        </div>
                    </div>
                </td>
                <td class="h-40 border border-slate-300 p-2 text-center align-middle dark:border-slate-600">
                    <span class="text-slate-400 dark:text-slate-500">Menunggu tanda tangan Direktur</span>
                </td>
            </tr>
            <tr>
                <td class="border border-slate-300 px-3 py-2 text-center font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">{{ auth()->user()?->name }}</td>
                <td class="border border-slate-300 px-3 py-2 text-center font-medium text-slate-800 dark:border-slate-600 dark:text-slate-100">Presiden Direktur</td>
            </tr>
        </tbody>
    </table>
</div>
