@php
    $rootStatePath = $getContainer()->getStatePath();
    $suppliersPath = filled($rootStatePath) ? "{$rootStatePath}.suppliers" : 'suppliers';
    $itemsPath = filled($rootStatePath) ? "{$rootStatePath}.items" : 'items';
@endphp

<style>
    .cbt-sheet-wrap {
        width: 100%;
        font-size: 0.78rem;
        color: #0f172a;
    }

    .dark .cbt-sheet-wrap {
        color: #f1f5f9;
    }

    .cbt-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.65rem;
    }

    .cbt-toolbar-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .cbt-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.4rem 0.75rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.45rem;
        background: #ffffff;
        color: #0f172a;
        font-size: 0.78rem;
        font-weight: 600;
        line-height: 1.2;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .cbt-btn:hover {
        background: #f1f5f9;
    }

    .dark .cbt-btn {
        border-color: #475569;
        background: #1e293b;
        color: #f1f5f9;
    }

    .dark .cbt-btn:hover {
        background: #334155;
    }

    .cbt-btn-primary {
        border-color: #2563eb;
        background: #2563eb;
        color: #ffffff;
    }

    .cbt-btn-primary:hover {
        background: #1d4ed8;
    }

    .dark .cbt-btn-primary {
        border-color: #3b82f6;
        background: #2563eb;
        color: #ffffff;
    }

    .cbt-btn-danger {
        border-color: #dc2626;
        color: #b91c1c;
        background: #fef2f2;
    }

    .cbt-btn-danger:hover {
        background: #fee2e2;
    }

    .dark .cbt-btn-danger {
        border-color: #991b1b;
        background: #450a0a;
        color: #fca5a5;
    }

    .cbt-btn-icon {
        padding: 0.25rem 0.5rem;
        font-size: 0.72rem;
    }

    .cbt-table-scroll {
        width: 100%;
        overflow-x: auto;
        border: 1.5px solid #475569;
        border-radius: 0.5rem;
        background: #ffffff;
    }

    .dark .cbt-table-scroll {
        border-color: #475569;
        background: #0f172a;
    }

    .cbt-table {
        width: 100%;
        min-width: 980px;
        border-collapse: collapse;
        table-layout: auto;
    }

    .cbt-table th,
    .cbt-table td {
        border: 1px solid #94a3b8;
        padding: 0.35rem 0.45rem;
        vertical-align: top;
    }

    .dark .cbt-table th,
    .dark .cbt-table td {
        border-color: #334155;
    }

    .cbt-table thead th {
        background: #e2e8f0;
        color: #0f172a;
        font-weight: 700;
        text-align: center;
        vertical-align: middle;
    }

    .dark .cbt-table thead th {
        background: #1e293b;
        color: #f8fafc;
    }

    .cbt-table thead th.cbt-supplier-selected,
    .cbt-table td.cbt-supplier-selected,
    .cbt-table tfoot td.cbt-supplier-selected {
        background: #ecfdf5;
    }

    .dark .cbt-table thead th.cbt-supplier-selected,
    .dark .cbt-table td.cbt-supplier-selected,
    .dark .cbt-table tfoot td.cbt-supplier-selected {
        background: rgba(16, 185, 129, 0.14);
    }

    .cbt-supplier-header {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        text-align: left;
        min-width: 240px;
    }

    .cbt-supplier-title-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.4rem;
    }

    .cbt-supplier-badge {
        display: inline-block;
        padding: 0.12rem 0.45rem;
        border-radius: 9999px;
        background: #cbd5e1;
        color: #0f172a;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    .dark .cbt-supplier-badge {
        background: #334155;
        color: #f1f5f9;
    }

    .cbt-supplier-badge-selected {
        background: #059669;
        color: #ffffff;
    }

    .cbt-dark-sub {
        background: #f1f5f9 !important;
        font-size: 0.7rem;
        white-space: nowrap;
    }

    .dark .cbt-dark-sub {
        background: #172033 !important;
        color: #cbd5e1 !important;
    }

    .cbt-meta-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.25rem;
    }

    .cbt-field-label {
        display: block;
        font-size: 0.66rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 0.1rem;
    }

    .dark .cbt-field-label {
        color: #94a3b8;
    }

    .cbt-price-details {
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
        min-width: 190px;
    }

    .cbt-price-field {
        display: flex;
        flex-direction: column;
        gap: 0.1rem;
    }

    .cbt-price-field .cbt-field-label {
        margin-bottom: 0;
    }

    .cbt-price-field .cbt-input-num {
        min-width: 0;
    }

    .cbt-input,
    .cbt-select,
    .cbt-textarea {
        width: 100%;
        padding: 0.28rem 0.4rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.3rem;
        background: #ffffff;
        color: #0f172a;
        font-size: 0.75rem;
        line-height: 1.3;
        box-sizing: border-box;
    }

    .cbt-input:focus,
    .cbt-select:focus,
    .cbt-textarea:focus {
        outline: 2px solid #3b82f6;
        outline-offset: -1px;
        border-color: #3b82f6;
    }

    .dark .cbt-input,
    .dark .cbt-select,
    .dark .cbt-textarea {
        border-color: #475569;
        background: #0f172a;
        color: #f8fafc;
    }

    .cbt-input-num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        min-width: 90px;
    }

    .cbt-input-qty {
        text-align: center;
        width: 64px;
        font-variant-numeric: tabular-nums;
    }

    .cbt-input-unit {
        width: 72px;
        text-align: center;
    }

    .cbt-select-wrap {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.7rem;
        font-weight: 600;
        color: #0f172a;
        cursor: pointer;
    }

    .dark .cbt-select-wrap {
        color: #e2e8f0;
    }

    .cbt-col-no {
        width: 38px;
        text-align: center;
        font-weight: 600;
    }

    .cbt-col-desc {
        min-width: 220px;
    }

    .cbt-col-action {
        width: 44px;
        text-align: center;
        vertical-align: middle !important;
    }

    .cbt-total-cell {
        text-align: right;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        min-width: 112px;
        padding-top: 0.45rem !important;
    }

    .cbt-table tbody tr:nth-child(even) td:not(.cbt-supplier-selected) {
        background: #f8fafc;
    }

    .dark .cbt-table tbody tr:nth-child(even) td:not(.cbt-supplier-selected) {
        background: rgba(30, 41, 59, 0.45);
    }

    .cbt-table tfoot th {
        background: #f1f5f9;
        color: #0f172a;
        text-align: right;
        font-weight: 700;
        padding: 0.45rem 0.6rem;
        white-space: nowrap;
    }

    .dark .cbt-table tfoot th {
        background: #1e293b;
        color: #f1f5f9;
    }

    .cbt-table tfoot td {
        background: #f8fafc;
        text-align: right;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        padding: 0.45rem 0.6rem;
        white-space: nowrap;
    }

    .dark .cbt-table tfoot td {
        background: #0f172a;
        color: #f8fafc;
    }

    .cbt-table tfoot tr.cbt-grand-row th,
    .cbt-table tfoot tr.cbt-grand-row td {
        background: #e2e8f0;
        font-size: 0.85rem;
        font-weight: 800;
    }

    .dark .cbt-table tfoot tr.cbt-grand-row th,
    .dark .cbt-table tfoot tr.cbt-grand-row td {
        background: #334155;
        color: #ffffff;
    }

    .cbt-table tfoot tr.cbt-grand-row td.cbt-supplier-selected {
        background: #d1fae5;
        color: #065f46;
    }

    .dark .cbt-table tfoot tr.cbt-grand-row td.cbt-supplier-selected {
        background: rgba(16, 185, 129, 0.25);
        color: #6ee7b7;
    }

    .cbt-note-input {
        margin-top: 0.25rem;
    }

    .cbt-muted-hint {
        margin-top: 0.45rem;
        font-size: 0.72rem;
        color: #64748b;
    }

    .dark .cbt-muted-hint {
        color: #94a3b8;
    }
</style>

<div
    class="cbt-sheet-wrap"
    x-data="{
        suppliers: $wire.$get('{{ $suppliersPath }}'),
        items: $wire.$get('{{ $itemsPath }}'),

        syncState() {
            $wire.$set('{{ $suppliersPath }}', JSON.parse(JSON.stringify(this.suppliers)))
            $wire.$set('{{ $itemsPath }}', JSON.parse(JSON.stringify(this.items)))
        },

        makeSupplier(index) {
            return {
                supplier_name: '',
                quote_number: '',
                quote_date: '',
                valid_until: '',
                is_pkp: index === 0 ? 0 : 1,
                is_selected: false,
            };
        },

        makeQuote() {
            return {
                unit_price: 0,
                shipping_cost: 0,
                tax_amount: 0,
                total_price: 0,
                notes: '',
            };
        },

        makeItem() {
            const count = Array.isArray(this.suppliers) ? Math.max(2, this.suppliers.length) : 2;
            const quotes = {};
            for (let i = 0; i < count; i++) {
                quotes[i] = this.makeQuote();
            }

            return {
                product_name: '',
                qty: 1,
                unit: 'Pcs',
                specification: '',
                quotes,
            };
        },

        init() {
            if (!Array.isArray(this.suppliers) || this.suppliers.length < 2) {
                this.suppliers = [this.makeSupplier(0), this.makeSupplier(1)];
            }

            if (!Array.isArray(this.items) || this.items.length === 0) {
                this.items = [this.makeItem()];
            }

            this.ensureQuotes();
            this.syncState();
        },

        ensureQuotes() {
            if (!Array.isArray(this.items) || !Array.isArray(this.suppliers)) {
                return;
            }

            this.items.forEach((item) => {
                if (!item.quotes || typeof item.quotes !== 'object') {
                    item.quotes = {};
                }

                this.suppliers.forEach((_, sIdx) => {
                    if (!item.quotes[sIdx]) {
                        item.quotes[sIdx] = this.makeQuote();
                    }
                });
            });
        },

        addSupplier() {
            if (this.suppliers.length >= 4) {
                return;
            }

            this.suppliers.push(this.makeSupplier(this.suppliers.length));
            this.ensureQuotes();
            this.syncState();
        },

        removeSupplier() {
            if (this.suppliers.length <= 2) {
                return;
            }

            const removedIdx = this.suppliers.length - 1;
            this.suppliers.pop();
            this.items.forEach((item) => {
                if (item.quotes && typeof item.quotes === 'object') {
                    delete item.quotes[removedIdx];
                }
            });
            this.syncState();
        },

        addItem() {
            this.items.push(this.makeItem());
            this.syncState();
        },

        removeItem(index) {
            if (this.items.length <= 1) {
                return;
            }

            this.items.splice(index, 1);
            this.syncState();
        },

        selectSupplier(selectedIndex) {
            this.suppliers.forEach((supplier, idx) => {
                supplier.is_selected = idx === selectedIndex;
            });
            this.syncState();
        },

        num(value) {
            const parsed = parseFloat(value);
            return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
        },

        flatSupplierCols() {
            const defs = [
                { field: 'price_details', label: 'Rincian Harga' },
                { field: 'total_price', label: 'Total Harga' },
            ];
            const cols = [];
            (this.suppliers || []).forEach((_, sIdx) => {
                defs.forEach((def) => {
                    cols.push({
                        key: sIdx + '-' + def.field,
                        sIdx,
                        field: def.field,
                        label: def.label,
                    });
                });
            });
            return cols;
        },

        rowTotal(item, sIdx) {
            const quote = item?.quotes?.[sIdx] ?? {};
            const qty = this.num(item?.qty);
            return (qty * this.num(quote.unit_price)) + this.num(quote.shipping_cost) + this.num(quote.tax_amount);
        },

        syncRowTotal(item, sIdx) {
            if (!item || !item.quotes || !item.quotes[sIdx]) {
                return;
            }
            item.quotes[sIdx].total_price = this.rowTotal(item, sIdx);
        },

        syncItemTotals(item) {
            if (!item || !Array.isArray(this.suppliers)) {
                return;
            }
            this.suppliers.forEach((_, sIdx) => this.syncRowTotal(item, sIdx));
        },

        supplierSubtotal(sIdx) {
            return (this.items || []).reduce((sum, item) => sum + this.rowTotal(item, sIdx), 0);
        },

        supplierPpn(sIdx) {
            const supplier = this.suppliers?.[sIdx];
            if (!supplier || Number(supplier.is_pkp) !== 1) {
                return 0;
            }

            return Math.round(this.supplierSubtotal(sIdx) * 0.11);
        },

        supplierGrandTotal(sIdx) {
            return this.supplierSubtotal(sIdx) + this.supplierPpn(sIdx);
        },

        formatRupiah(value) {
            return 'Rp ' + Math.round(value || 0).toLocaleString('id-ID');
        },
    }"
    x-on:input="syncState"
    x-on:change="syncState"
>
    <div class="cbt-toolbar">
        <div class="cbt-toolbar-group">
            <button
                type="button"
                class="cbt-btn cbt-btn-primary"
                x-on:click="addItem()"
            >
                + Tambah Item
            </button>
        </div>

        <div class="cbt-toolbar-group">
            <button
                type="button"
                class="cbt-btn"
                x-show="suppliers.length < 4"
                x-on:click="addSupplier()"
            >
                + Tambah Pemasok (Max 4)
            </button>
            <button
                type="button"
                class="cbt-btn cbt-btn-danger"
                x-show="suppliers.length > 2"
                x-on:click="removeSupplier()"
            >
                - Hapus Pemasok Terakhir
            </button>
        </div>
    </div>

    <div class="cbt-table-scroll">
        <table class="cbt-table">
            <thead>
                <tr>
                    <th rowspan="2" class="cbt-col-no">No</th>
                    <th rowspan="2" class="cbt-col-desc">Deskripsi / Nama Produk &amp; Spesifikasi</th>
                    <th rowspan="2">Jml</th>
                    <th rowspan="2">Satuan</th>

                    <template x-for="(supplier, sIdx) in suppliers" :key="'head-' + sIdx">
                        <th
                            colspan="2"
                            :class="{ 'cbt-supplier-selected': Boolean(supplier.is_selected) }"
                        >
                            <div class="cbt-supplier-header">
                                <div class="cbt-supplier-title-row">
                                    <span
                                        class="cbt-supplier-badge"
                                        :class="{ 'cbt-supplier-badge-selected': Boolean(supplier.is_selected) }"
                                        x-text="supplier.is_selected ? ('Pemasok ' + (sIdx + 1) + ' • Dipilih') : ('Pemasok ' + (sIdx + 1))"
                                    ></span>
                                    <label class="cbt-select-wrap">
                                        <input
                                            type="radio"
                                            name="selected_supplier_offer"
                                            :checked="Boolean(supplier.is_selected)"
                                            x-on:change="selectSupplier(sIdx)"
                                        >
                                        <span>Pilih</span>
                                    </label>
                                </div>

                                <div>
                                    <label class="cbt-field-label">Nama Supplier</label>
                                    <input
                                        type="text"
                                        class="cbt-input"
                                        placeholder="Nama supplier..."
                                        x-model="supplier.supplier_name"
                                    >
                                </div>

                                <div class="cbt-meta-grid">
                                    <div>
                                        <label class="cbt-field-label">No. Penawaran</label>
                                        <input
                                            type="text"
                                            class="cbt-input"
                                            placeholder="No. quote"
                                            x-model="supplier.quote_number"
                                        >
                                    </div>
                                    <div>
                                        <label class="cbt-field-label">PPN 11%</label>
                                        <select class="cbt-select" x-model.number="supplier.is_pkp">
                                            <option value="1">Ya (11%)</option>
                                            <option value="0">Tidak (-)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="cbt-field-label">Tgl. Penawaran</label>
                                        <input
                                            type="date"
                                            class="cbt-input"
                                            x-model="supplier.quote_date"
                                        >
                                    </div>
                                    <div>
                                        <label class="cbt-field-label">Berlaku Sampai</label>
                                        <input
                                            type="date"
                                            class="cbt-input"
                                            x-model="supplier.valid_until"
                                        >
                                    </div>
                                </div>
                            </div>
                        </th>
                    </template>

                    <th rowspan="2" class="cbt-col-action">Aksi</th>
                </tr>

                <tr>
                    <template x-for="col in flatSupplierCols()" :key="'hdr-' + col.key">
                        <th
                            class="cbt-dark-sub"
                            :class="{ 'cbt-supplier-selected': Boolean(suppliers[col.sIdx]?.is_selected) }"
                            x-text="col.label"
                        ></th>
                    </template>
                </tr>
            </thead>

            <tbody>
                <template x-for="(item, itemIdx) in items" :key="'row-' + itemIdx">
                    <tr>
                        <td class="cbt-col-no" x-text="itemIdx + 1"></td>

                        <td class="cbt-col-desc">
                            <input
                                type="text"
                                class="cbt-input"
                                placeholder="Nama / deskripsi barang..."
                                x-model="item.product_name"
                            >
                            <textarea
                                class="cbt-textarea cbt-note-input"
                                rows="2"
                                placeholder="Spesifikasi teknis (opsional)..."
                                x-model="item.specification"
                            ></textarea>
                        </td>

                        <td>
                            <input
                                type="number"
                                min="1"
                                step="1"
                                class="cbt-input cbt-input-qty"
                                x-model.number="item.qty"
                                @input="syncItemTotals(item)"
                            >
                        </td>

                        <td>
                            <input
                                type="text"
                                class="cbt-input cbt-input-unit"
                                placeholder="Pcs"
                                x-model="item.unit"
                            >
                        </td>

                        <template x-for="col in flatSupplierCols()" :key="'cell-' + itemIdx + '-' + col.key">
                            <td
                                :class="[
                                    Boolean(suppliers[col.sIdx]?.is_selected) ? 'cbt-supplier-selected' : '',
                                    col.field === 'total_price' ? 'cbt-total-cell' : '',
                                ]"
                            >
                                <template x-if="col.field === 'price_details' && item.quotes && item.quotes[col.sIdx]">
                                    <div class="cbt-price-details">
                                        <div class="cbt-price-field">
                                            <label class="cbt-field-label">Harga Unit (Rp)</label>
                                            <input
                                                type="number"
                                                min="0"
                                                class="cbt-input cbt-input-num"
                                                placeholder="0"
                                                x-model.number="item.quotes[col.sIdx].unit_price"
                                                @input="syncRowTotal(item, col.sIdx)"
                                            >
                                            <input
                                                type="text"
                                                class="cbt-input cbt-note-input"
                                                placeholder="Keterangan..."
                                                x-model="item.quotes[col.sIdx].notes"
                                            >
                                        </div>
                                        <div class="cbt-price-field">
                                            <label class="cbt-field-label">Ongkir (Rp)</label>
                                            <input
                                                type="number"
                                                min="0"
                                                class="cbt-input cbt-input-num"
                                                placeholder="0"
                                                x-model.number="item.quotes[col.sIdx].shipping_cost"
                                                @input="syncRowTotal(item, col.sIdx)"
                                            >
                                        </div>
                                        <div class="cbt-price-field">
                                            <label class="cbt-field-label">Pajak (Rp)</label>
                                            <input
                                                type="number"
                                                min="0"
                                                class="cbt-input cbt-input-num"
                                                placeholder="0"
                                                x-model.number="item.quotes[col.sIdx].tax_amount"
                                                @input="syncRowTotal(item, col.sIdx)"
                                            >
                                        </div>
                                    </div>
                                </template>
                                <template x-if="col.field === 'total_price'">
                                    <span x-text="formatRupiah(rowTotal(item, col.sIdx))"></span>
                                </template>
                            </td>
                        </template>

                        <td class="cbt-col-action">
                            <button
                                type="button"
                                class="cbt-btn cbt-btn-danger cbt-btn-icon"
                                title="Hapus baris"
                                x-show="items.length > 1"
                                x-on:click="removeItem(itemIdx)"
                            >
                                ✕
                            </button>
                        </td>
                    </tr>
                </template>
            </tbody>

            <tfoot>
                <tr>
                    <th colspan="4">TOTAL</th>
                    <template x-for="(supplier, sIdx) in suppliers" :key="'tot-' + sIdx">
                        <td
                            colspan="2"
                            :class="{ 'cbt-supplier-selected': Boolean(supplier.is_selected) }"
                            x-text="formatRupiah(supplierSubtotal(sIdx))"
                        ></td>
                    </template>
                    <td></td>
                </tr>
                <tr>
                    <th colspan="4">PPN 11%</th>
                    <template x-for="(supplier, sIdx) in suppliers" :key="'ppn-' + sIdx">
                        <td
                            colspan="2"
                            :class="{ 'cbt-supplier-selected': Boolean(supplier.is_selected) }"
                            x-text="Number(supplier.is_pkp) === 1 ? formatRupiah(supplierPpn(sIdx)) : '-'"
                        ></td>
                    </template>
                    <td></td>
                </tr>
                <tr class="cbt-grand-row">
                    <th colspan="4">TOTAL HARGA</th>
                    <template x-for="(supplier, sIdx) in suppliers" :key="'grand-' + sIdx">
                        <td
                            colspan="2"
                            :class="{ 'cbt-supplier-selected': Boolean(supplier.is_selected) }"
                            x-text="formatRupiah(supplierGrandTotal(sIdx))"
                        ></td>
                    </template>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="cbt-muted-hint">
        Geser tabel ke samping jika menggunakan lebih dari 2 pemasok. Nilai TOTAL, PPN 11%, dan TOTAL HARGA dihitung otomatis.
    </div>
</div>
