@php
    $rootStatePath = $getContainer()->getStatePath();
    $rootStatePath = filled($rootStatePath) ? $rootStatePath : 'data';
    $itemsPath = "{$rootStatePath}.items";
@endphp

<style>
    .pr-sheet-wrap {
        width: 100%;
        overflow-x: auto;
        border: 1.5px solid #475569;
        border-radius: 0.5rem;
        background: #fff;
        color: #0f172a;
        font-size: 0.78rem;
    }

    .dark .pr-sheet-wrap {
        border-color: #475569;
        background: #0f172a;
        color: #f1f5f9;
    }

    .pr-sheet {
        min-width: 850px;
        width: 100%;
        padding: 0.65rem;
    }

    .pr-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.65rem;
    }

    .pr-toolbar-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .pr-payment-mode {
        display: inline-flex;
        overflow: hidden;
        border: 1px solid #94a3b8;
        border-radius: 0.45rem;
        background: #fff;
    }

    .pr-payment-mode .pr-btn {
        border: 0;
        border-radius: 0;
        background: transparent;
    }

    .pr-payment-mode .pr-btn + .pr-btn {
        border-left: 1px solid #94a3b8;
    }

    .pr-payment-mode .pr-btn-active {
        background: #2563eb;
        color: #fff;
    }

    .pr-payment-mode .pr-btn:disabled {
        cursor: not-allowed;
        opacity: 0.55;
    }

    .pr-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.4rem 0.75rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.45rem;
        background: #fff;
        color: #0f172a;
        font-size: 0.78rem;
        font-weight: 600;
        line-height: 1.2;
        cursor: pointer;
    }

    .pr-btn:hover {
        background: #f1f5f9;
    }

    .pr-btn-primary {
        border-color: #2563eb;
        background: #2563eb;
        color: #fff;
    }

    .pr-btn-primary:hover {
        background: #1d4ed8;
    }

    .pr-btn-danger {
        border-color: #dc2626;
        background: #fef2f2;
        color: #b91c1c;
    }

    .pr-sheet-meta,
    .pr-items-table,
    .pr-comments-table,
    .pr-totals-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .pr-sheet-meta {
        margin-top: 0.4rem;
        background: #f8fafc;
    }

    .pr-sheet-meta td,
    .pr-items-table th,
    .pr-items-table td,
    .pr-comments-table th,
    .pr-comments-table td,
    .pr-totals-table th,
    .pr-totals-table td {
        border: 1px solid #94a3b8;
        padding: 0.4rem 0.5rem;
        vertical-align: middle;
    }

    .pr-sheet-meta td {
        font-weight: 700;
    }

    .pr-items-table {
        margin-top: 0;
        min-width: 850px;
    }

    .pr-items-table th {
        background: #e2e8f0;
        color: #0f172a;
        font-weight: 700;
        text-align: left;
    }

    .pr-items-table th:first-child,
    .pr-items-table td:first-child {
        width: 4%;
        text-align: center;
    }

    .pr-items-table th:nth-child(2) { width: 16%; }
    .pr-items-table th:nth-child(3) { width: 37%; }
    .pr-items-table th:nth-child(4) { width: 14%; text-align: right; }
    .pr-items-table th:nth-child(5) { width: 16%; text-align: center; }
    .pr-items-table th:nth-child(6) { width: 13%; }

    .pr-items-table tbody tr:nth-child(even) td {
        background: #f8fafc;
    }

    .pr-field-label {
        display: block;
        margin: 0.2rem 0 0.1rem;
        color: #475569;
        font-size: 0.66rem;
        font-weight: 600;
    }

    .pr-input,
    .pr-select,
    .pr-textarea {
        box-sizing: border-box;
        width: 100%;
        padding: 0.3rem 0.4rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.3rem;
        background: #fff;
        color: #0f172a;
        font-size: 0.75rem;
        line-height: 1.3;
    }

    .pr-input:focus,
    .pr-select:focus,
    .pr-textarea:focus {
        outline: 2px solid #3b82f6;
        outline-offset: -1px;
        border-color: #3b82f6;
    }

    .pr-input-number {
        text-align: right;
        font-variant-numeric: tabular-nums;
    }

    .pr-inline-fields {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.35rem;
    }

    .pr-no-cell {
        font-weight: 700;
        color: #64748b;
    }

    .pr-no-cell .pr-btn {
        margin-top: 0.35rem;
    }

    .pr-account-cell {
        font-size: 0.7rem;
        line-height: 1.35;
        text-align: center;
    }

    .pr-total-cell {
        min-width: 110px;
        padding-top: 0.45rem !important;
        font-variant-numeric: tabular-nums;
        font-weight: 700;
        text-align: right;
        white-space: nowrap;
    }

    .pr-totals-wrap {
        display: flex;
        justify-content: flex-end;
        margin-top: 0.45rem;
    }

    .pr-totals-table {
        width: 40%;
        min-width: 20rem;
        font-size: 0.75rem;
    }

    .pr-totals-table th {
        width: 65%;
        background: #f8fafc;
        font-weight: 600;
        text-align: left;
    }

    .pr-totals-table td {
        background: #fff;
        font-variant-numeric: tabular-nums;
        text-align: right;
    }

    .pr-totals-table .pr-grand-total th,
    .pr-totals-table .pr-grand-total td {
        background: #e2e8f0;
        color: #0f172a;
        font-size: 0.82rem;
        font-weight: 800;
    }

    .pr-comments-table {
        margin-top: 0.45rem;
    }

    .pr-comments-table th {
        width: 12%;
        background: #f8fafc;
        text-align: left;
        white-space: nowrap;
    }

    .dark .pr-btn,
    .dark .pr-input,
    .dark .pr-select,
    .dark .pr-textarea {
        border-color: #475569;
        background: #0f172a;
        color: #f8fafc;
    }

    .dark .pr-btn:hover {
        background: #334155;
    }

    .dark .pr-btn-primary {
        border-color: #3b82f6;
        background: #2563eb;
        color: #fff;
    }

    .dark .pr-payment-mode {
        border-color: #475569;
        background: #0f172a;
    }

    .dark .pr-payment-mode .pr-btn + .pr-btn {
        border-left-color: #475569;
    }

    .dark .pr-payment-mode .pr-btn-active {
        background: #2563eb;
        color: #fff;
    }

    .dark .pr-btn-danger {
        border-color: #991b1b;
        background: #450a0a;
        color: #fca5a5;
    }

    .dark .pr-sheet-meta,
    .dark .pr-items-table th,
    .dark .pr-totals-table th,
    .dark .pr-comments-table th {
        border-color: #334155;
        background: #1e293b;
        color: #e2e8f0;
    }

    .dark .pr-items-table td,
    .dark .pr-sheet-meta td,
    .dark .pr-totals-table td,
    .dark .pr-comments-table td {
        border-color: #334155;
    }

    .dark .pr-items-table tbody tr:nth-child(even) td,
    .dark .pr-totals-table .pr-grand-total th,
    .dark .pr-totals-table .pr-grand-total td {
        background: #334155;
        color: #f8fafc;
    }

    .dark .pr-field-label {
        color: #94a3b8;
    }
</style>

<div
    x-data="{
        form: @entangle($rootStatePath),
        items: @entangle($itemsPath),
        itemsPath: @js($itemsPath),
        referenceOptions: @js($referenceOptions),

        init() {
            if (!this.items || Object.keys(this.items).length === 0) {
                this.items = { [this.newKey()]: this.makeItem() };
            }

            this.itemRows().forEach(({ item }) => {
                if (!Array.isArray(item.reference)) {
                    item.reference = item.reference
                        ? String(item.reference).split(' — ').filter(Boolean)
                        : [];
                }
            });
        },

        newKey() {
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (character) => {
                const random = Math.random() * 16 | 0;
                const value = character === 'x' ? random : (random & 0x3 | 0x8);

                return value.toString(16);
            });
        },

        makeItem() {
            return {
                product_comparison_id: null,
                reference: [],
                item_required_name: '',
                supplier_name: '',
                unit_price: 0,
                quantity: 1,
                unit: '',
                shipping_cost: 0,
                tax_amount: 0,
                pph_amount: 0,
                total_cost: 0,
                pay_to: '',
                bank_merchant_name: '',
                account_number: '',
                description: '',
            };
        },

        itemRows() {
            return Object.entries(this.items || {}).map(([key, item], index) => ({ key, item, index }));
        },

        addItem() {
            if (Array.isArray(this.items)) {
                this.items.push(this.makeItem());
                return;
            }

            this.items[this.newKey()] = this.makeItem();
        },

        removeItem(key) {
            if (this.itemRows().length <= 1) {
                return;
            }

            if (Array.isArray(this.items)) {
                this.items.splice(Number(key), 1);
            } else {
                delete this.items[key];
            }

            this.syncItemsToServer();
        },

        referenceKeys() {
            return [...new Set(this.itemRows().flatMap(({ item }) => (
                Array.isArray(item.reference) ? item.reference : []
            )).filter((reference) => typeof reference === 'string' && reference !== ''))];
        },

        availableReferenceOptions() {
            const attachedReferences = new Set(this.referenceKeys());

            return Object.entries(this.referenceOptions)
                .filter(([key]) => !attachedReferences.has(key))
                .map(([key, label]) => ({ key, label }));
        },

        syncItemsToServer() {
            $wire.$set(this.itemsPath, JSON.parse(JSON.stringify(this.items)));
        },

        attachReference(item, reference) {
            if (!reference || this.referenceKeys().includes(reference)) {
                return;
            }

            if (!Array.isArray(item.reference)) {
                item.reference = [];
            }

            item.reference.push(reference);
            this.syncItemsToServer();
        },

        removeReference(reference) {
            this.itemRows().forEach(({ item }) => {
                item.reference = Array.isArray(item.reference)
                    ? item.reference.filter((itemReference) => itemReference !== reference)
                    : [];
            });

            this.syncItemsToServer();
        },

        amount(value) {
            const parsed = Number.parseFloat(value);
            return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
        },

        itemSubtotal(item) {
            return this.amount(item?.unit_price) * this.amount(item?.quantity);
        },

        itemTotal(item) {
            return this.itemSubtotal(item)
                + this.amount(item?.shipping_cost)
                + this.amount(item?.tax_amount)
                + this.amount(item?.pph_amount);
        },

        syncItemTotal(item) {
            item.total_cost = this.itemTotal(item);
        },

        changePaymentMode(enabled) {
            this.form.use_per_item_accounts = enabled;

            if (enabled) {
                ['pay_to', 'bank_merchant_name', 'account_number'].forEach((field) => {
                    this.form[field] = null;
                });

                return;
            }

            this.itemRows().forEach(({ item }) => {
                ['pay_to', 'bank_merchant_name', 'account_number'].forEach((field) => {
                    item[field] = null;
                });
            });
        },

        grandTotal() {
            return this.itemRows().reduce((total, row) => total + this.itemTotal(row.item), 0);
        },

        formatRupiah(value) {
            return 'Rp ' + Math.round(value || 0).toLocaleString('id-ID');
        },

        requestDate() {
            if (!this.form.needed_at) {
                return '-';
            }

            const date = new Date(String(this.form.needed_at).replace(' ', 'T'));

            return Number.isNaN(date.getTime())
                ? this.form.needed_at
                : date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: '2-digit' });
        },
    }"
    x-on:purchase-request-remove-reference.window="removeReference($event.detail.reference)"
    class="pr-sheet-wrap"
>
    <div class="pr-sheet">
        @include('filament.forms.components.commercial-bid-tabulation-header', [
            'company' => $company,
            'title' => 'FORM PERMINTAAN DANA',
            'documentRows' => $documentRows,
        ])

        <table class="pr-sheet-meta">
            <tbody>
                <tr>
                    <td>Tanggal&nbsp;&nbsp;: <span x-text="requestDate()"></span></td>
                    <td style="text-align: center;">No. PERDA&nbsp;&nbsp;: <strong x-text="form.purchase_request_number || 'Belum diatur'"></strong></td>
                </tr>
            </tbody>
        </table>

        <div class="pr-toolbar">
            <div class="pr-toolbar-group">
                <button type="button" class="pr-btn pr-btn-primary" x-on:click="addItem()">
                    + Tambah Item
                </button>
            </div>
            <div class="pr-toolbar-group">
                <span class="pr-field-label" style="margin: 0;">Pilihan rekening</span>
                <div class="pr-payment-mode" role="group" aria-label="Pilihan rekening pembayaran">
                    <button
                        type="button"
                        class="pr-btn"
                        :class="{ 'pr-btn-active': !form.use_per_item_accounts }"
                        :aria-pressed="!form.use_per_item_accounts"
                        x-on:click="changePaymentMode(false)"
                    >
                        1 rekening untuk semua barang
                    </button>
                    <button
                        type="button"
                        class="pr-btn"
                        :class="{ 'pr-btn-active': form.use_per_item_accounts }"
                        :aria-pressed="form.use_per_item_accounts"
                        x-on:click="changePaymentMode(true)"
                    >
                        Rekening terpisah per item
                    </button>
                </div>
            </div>
        </div>

        <table class="pr-items-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Referensi</th>
                    <th>Nama Item</th>
                    <th>Total</th>
                    <th style="text-align: center;">No. Rekening</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="row in itemRows()" :key="row.key">
                    <tr>
                        <td class="pr-no-cell">
                            <span x-text="row.index + 1"></span>
                            <button
                                type="button"
                                class="pr-btn pr-btn-danger"
                                title="Hapus item"
                                x-show="itemRows().length > 1"
                                x-on:click="removeItem(row.key)"
                            >
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18" />
                                </svg>
                            </button>
                        </td>
                        <td>
                            <label class="pr-field-label">Referensi</label>
                            <select
                                class="pr-select"
                                x-on:change="attachReference(row.item, $event.target.value); $event.target.value = ''"
                            >
                                <option value="">Pilih referensi untuk dilampirkan</option>
                                <template x-for="option in availableReferenceOptions()" :key="option.key">
                                    <option :value="option.key" x-text="option.label"></option>
                                </template>
                            </select>
                        </td>
                        <td>
                            <label class="pr-field-label">Nama Item</label>
                            <input class="pr-input" type="text" x-model="row.item.item_required_name" required maxlength="255">
                            <div class="pr-inline-fields">
                                <div>
                                    <label class="pr-field-label">Qty</label>
                                    <input
                                        class="pr-input"
                                        type="number"
                                        min="1"
                                        step="1"
                                        x-model.number="row.item.quantity"
                                        x-on:input="syncItemTotal(row.item)"
                                        required
                                    >
                                </div>
                                <div>
                                    <label class="pr-field-label">Satuan</label>
                                    <input class="pr-input" type="text" x-model="row.item.unit" maxlength="50">
                                </div>
                            </div>
                        </td>
                        <td>
                            <label class="pr-field-label">Harga Satuan</label>
                            <input
                                class="pr-input pr-input-number"
                                type="number"
                                min="0"
                                step="0.01"
                                x-model.number="row.item.unit_price"
                                x-on:input="syncItemTotal(row.item)"
                                required
                            >
                            <label class="pr-field-label">PPN</label>
                            <input
                                class="pr-input pr-input-number"
                                type="number"
                                min="0"
                                step="0.01"
                                x-model.number="row.item.tax_amount"
                                x-on:input="syncItemTotal(row.item)"
                            >
                            <label class="pr-field-label">PPh</label>
                            <input
                                class="pr-input pr-input-number"
                                type="number"
                                min="0"
                                step="0.01"
                                x-model.number="row.item.pph_amount"
                                x-on:input="syncItemTotal(row.item)"
                            >
                            <div class="pr-total-cell" x-text="formatRupiah(itemSubtotal(row.item))"></div>
                        </td>
                        <template x-if="!form.use_per_item_accounts && row.index === 0">
                            <td class="pr-account-cell" :rowspan="itemRows().length">
                                <label class="pr-field-label">Pay To</label>
                                <input class="pr-input" type="text" x-model="form.pay_to">
                                <label class="pr-field-label">Bank / Merchant</label>
                                <input class="pr-input" type="text" x-model="form.bank_merchant_name">
                                <label class="pr-field-label">No. Rekening</label>
                                <input class="pr-input" type="text" x-model="form.account_number">
                            </td>
                        </template>
                        <template x-if="form.use_per_item_accounts">
                            <td class="pr-account-cell">
                                <label class="pr-field-label">Pay To</label>
                                <input class="pr-input" type="text" x-model="row.item.pay_to" required>
                                <label class="pr-field-label">Bank / Merchant</label>
                                <input class="pr-input" type="text" x-model="row.item.bank_merchant_name" required>
                                <label class="pr-field-label">No. Rekening</label>
                                <input class="pr-input" type="text" x-model="row.item.account_number" required>
                            </td>
                        </template>
                        <td>
                            <label class="pr-field-label">Keterangan</label>
                            <textarea class="pr-textarea" rows="4" x-model="row.item.description"></textarea>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>

        <div class="pr-totals-wrap">
            <table class="pr-totals-table">
                <tbody>
                    <tr class="pr-grand-total">
                        <th>Grand Total (IDR)</th>
                        <td x-text="formatRupiah(grandTotal())"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <table class="pr-comments-table">
            <tbody>
                <tr>
                    <th>Jenis:</th>
                    <td>
                        <select class="pr-select" x-model="form.purchase_tipe">
                            <option value="">Pilih jenis</option>
                            @foreach ($purchaseTypeOptions as $typeValue => $typeLabel)
                                <option value="{{ $typeValue }}">{{ $typeLabel }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <th>Comment:</th>
                    <td><textarea class="pr-textarea" rows="3" x-model="form.comment"></textarea></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
