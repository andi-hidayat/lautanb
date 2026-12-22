@php
    $rootStatePath = $getContainer()->getStatePath();
    $suppliersPath = filled($rootStatePath) ? "{$rootStatePath}.suppliers" : 'suppliers';
    $itemsPath = filled($rootStatePath) ? "{$rootStatePath}.items" : 'items';
@endphp

<style>
    .pc-sheet-wrap {
        width: 100%;
        font-size: 0.78rem;
        color: #0f172a;
    }

    .dark .pc-sheet-wrap {
        color: #f1f5f9;
    }

    .pc-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.65rem;
    }

    .pc-toolbar-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .pc-btn {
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

    .pc-btn:hover {
        background: #f1f5f9;
    }

    .dark .pc-btn {
        border-color: #475569;
        background: #1e293b;
        color: #f1f5f9;
    }

    .dark .pc-btn:hover {
        background: #334155;
    }

    .pc-btn-primary {
        border-color: #2563eb;
        background: #2563eb;
        color: #ffffff;
    }

    .pc-btn-primary:hover {
        background: #1d4ed8;
    }

    .dark .pc-btn-primary {
        border-color: #3b82f6;
        background: #2563eb;
        color: #ffffff;
    }

    .pc-btn-danger {
        border-color: #dc2626;
        color: #b91c1c;
        background: #fef2f2;
    }

    .pc-btn-danger:hover {
        background: #fee2e2;
    }

    .dark .pc-btn-danger {
        border-color: #991b1b;
        background: #450a0a;
        color: #fca5a5;
    }

    .pc-btn-icon {
        padding: 0.25rem 0.5rem;
        font-size: 0.72rem;
    }

    .pc-table-scroll {
        width: 100%;
        overflow-x: auto;
        border: 1.5px solid #475569;
        border-radius: 0.5rem;
        background: #ffffff;
    }

    .dark .pc-table-scroll {
        border-color: #475569;
        background: #0f172a;
    }

    .pc-table {
        width: 100%;
        min-width: 980px;
        border-collapse: collapse;
        table-layout: auto;
    }

    .pc-table th,
    .pc-table td {
        border: 1px solid #94a3b8;
        padding: 0.35rem 0.45rem;
        vertical-align: top;
    }

    .dark .pc-table th,
    .dark .pc-table td {
        border-color: #334155;
    }

    .pc-table thead th {
        background: #e2e8f0;
        color: #0f172a;
        font-weight: 700;
        text-align: center;
        vertical-align: middle;
    }

    .dark .pc-table thead th {
        background: #1e293b;
        color: #f8fafc;
    }

    .pc-table thead th.pc-supplier-selected,
    .pc-table td.pc-supplier-selected,
    .pc-table tfoot td.pc-supplier-selected {
        background: #ecfdf5;
    }

    .dark .pc-table thead th.pc-supplier-selected,
    .dark .pc-table td.pc-supplier-selected,
    .dark .pc-table tfoot td.pc-supplier-selected {
        background: rgba(16, 185, 129, 0.14);
    }

    .pc-supplier-header {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        text-align: left;
        min-width: 240px;
    }

    .pc-supplier-title-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.4rem;
    }

    .pc-supplier-badge {
        display: inline-block;
        padding: 0.12rem 0.45rem;
        border-radius: 9999px;
        background: #cbd5e1;
        color: #0f172a;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    .dark .pc-supplier-badge {
        background: #334155;
        color: #f1f5f9;
    }

    .pc-supplier-badge-selected {
        background: #059669;
        color: #ffffff;
    }

    .pc-dark-sub {
        background: #f1f5f9 !important;
        font-size: 0.7rem;
        white-space: nowrap;
    }

    .dark .pc-dark-sub {
        background: #172033 !important;
        color: #cbd5e1 !important;
    }

    .pc-meta-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.25rem;
    }

    .pc-field-label {
        display: block;
        font-size: 0.66rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 0.1rem;
    }

    .dark .pc-field-label {
        color: #94a3b8;
    }

    .pc-input,
    .pc-select,
    .pc-textarea {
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

    .pc-input:focus,
    .pc-select:focus,
    .pc-textarea:focus {
        outline: 2px solid #3b82f6;
        outline-offset: -1px;
        border-color: #3b82f6;
    }

    .dark .pc-input,
    .dark .pc-select,
    .dark .pc-textarea {
        border-color: #475569;
        background: #0f172a;
        color: #f8fafc;
    }

    .pc-input-num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        min-width: 90px;
    }

    .pc-input-qty {
        text-align: center;
        width: 64px;
        font-variant-numeric: tabular-nums;
    }

    .pc-input-unit {
        width: 72px;
        text-align: center;
    }

    .pc-select-wrap {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.7rem;
        font-weight: 600;
        color: #0f172a;
        cursor: pointer;
    }

    .dark .pc-select-wrap {
        color: #e2e8f0;
    }

    .pc-col-no {
        width: 38px;
        text-align: center;
        font-weight: 600;
    }

    .pc-col-desc {
        min-width: 220px;
    }

    .pc-col-action {
        width: 44px;
        text-align: center;
        vertical-align: middle !important;
    }

    .pc-total-cell {
        text-align: right;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        min-width: 112px;
        padding-top: 0.45rem !important;
    }

    .pc-table tbody tr:nth-child(even) td:not(.pc-supplier-selected) {
        background: #f8fafc;
    }

    .dark .pc-table tbody tr:nth-child(even) td:not(.pc-supplier-selected) {
        background: rgba(30, 41, 59, 0.45);
    }

    .pc-table tfoot th {
        background: #f1f5f9;
        color: #0f172a;
        text-align: right;
        font-weight: 700;
        padding: 0.45rem 0.6rem;
        white-space: nowrap;
    }

    .dark .pc-table tfoot th {
        background: #1e293b;
        color: #f1f5f9;
    }

    .pc-table tfoot td {
        background: #f8fafc;
        text-align: right;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        padding: 0.45rem 0.6rem;
        white-space: nowrap;
    }

    .dark .pc-table tfoot td {
        background: #0f172a;
        color: #f8fafc;
    }

    .pc-table tfoot tr.pc-grand-row th,
    .pc-table tfoot tr.pc-grand-row td {
        background: #e2e8f0;
        font-size: 0.85rem;
        font-weight: 800;
    }

    .dark .pc-table tfoot tr.pc-grand-row th,
    .dark .pc-table tfoot tr.pc-grand-row td {
        background: #334155;
        color: #ffffff;
    }

    .pc-table tfoot tr.pc-grand-row td.pc-supplier-selected {
        background: #d1fae5;
        color: #065f46;
    }

    .dark .pc-table tfoot tr.pc-grand-row td.pc-supplier-selected {
        background: rgba(16, 185, 129, 0.25);
        color: #6ee7b7;
    }

    .pc-note-input {
        margin-top: 0.25rem;
    }

    .pc-muted-hint {
        margin-top: 0.45rem;
        font-size: 0.72rem;
        color: #64748b;
    }

    .dark .pc-muted-hint {
        color: #94a3b8;
    }
</style>

<div
    class="pc-sheet-wrap"
    x-data="{
        suppliers: $wire.$get('{{ $suppliersPath }}'),
        items: $wire.$get('{{ $itemsPath }}'),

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
                this.items = [this.makeItem(), this.makeItem(), this.makeItem()];
            }

            this.ensureQuotes();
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
        },

        addItem() {
            this.items.push(this.makeItem());
        },

        removeItem(index) {
            if (this.items.length <= 1) {
                return;
            }

            this.items.splice(index, 1);
        },

        selectSupplier(selectedIndex) {
            this.suppliers.forEach((supplier, idx) => {
                supplier.is_selected = idx === selectedIndex;
            });
        },

        num(value) {
            const parsed = parseFloat(value);
            return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
        },

        flatSupplierCols() {
            const defs = [
                { field: 'unit_price', label: 'Harga Unit (Rp)' },
                { field: 'shipping_cost', label: 'Ongkir (Rp)' },
                { field: 'tax_amount', label: 'Pajak (Rp)' },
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
>
    <div class="pc-toolbar">
        <div class="pc-toolbar-group">
            <button
                type="button"
                class="pc-btn pc-btn-primary"
                x-on:click="addItem()"
            >
                + Tambah Item
            </button>
        </div>

        <div class="pc-toolbar-group">
            <button
                type="button"
                class="pc-btn"
                x-show="suppliers.length < 4"
                x-on:click="addSupplier()"
            >
                + Tambah Pemasok (Max 4)
            </button>
            <button
                type="button"
                class="pc-btn pc-btn-danger"
                x-show="suppliers.length > 2"
                x-on:click="removeSupplier()"
            >
                - Hapus Pemasok Terakhir
            </button>
        </div>
    </div>

    <div class="pc-table-scroll">
        <table class="pc-table">
            <thead>
                <tr>
                    <th rowspan="2" class="pc-col-no">No</th>
                    <th rowspan="2" class="pc-col-desc">Deskripsi / Nama Produk &amp; Spesifikasi</th>
                    <th rowspan="2">Jml</th>
                    <th rowspan="2">Satuan</th>

                    <template x-for="(supplier, sIdx) in suppliers" :key="'head-' + sIdx">
                        <th
                            colspan="4"
                            :class="{ 'pc-supplier-selected': Boolean(supplier.is_selected) }"
                        >
                            <div class="pc-supplier-header">
                                <div class="pc-supplier-title-row">
                                    <span
                                        class="pc-supplier-badge"
                                        :class="{ 'pc-supplier-badge-selected': Boolean(supplier.is_selected) }"
                                        x-text="supplier.is_selected ? ('Pemasok ' + (sIdx + 1) + ' • Dipilih') : ('Pemasok ' + (sIdx + 1))"
                                    ></span>
                                    <label class="pc-select-wrap">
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
                                    <label class="pc-field-label">Nama Supplier</label>
                                    <input
                                        type="text"
                                        class="pc-input"
                                        placeholder="Nama supplier..."
                                        x-model="supplier.supplier_name"
                                    >
                                </div>

                                <div class="pc-meta-grid">
                                    <div>
                                        <label class="pc-field-label">No. Penawaran</label>
                                        <input
                                            type="text"
                                            class="pc-input"
                                            placeholder="No. quote"
                                            x-model="supplier.quote_number"
                                        >
                                    </div>
                                    <div>
                                        <label class="pc-field-label">PPN 11%</label>
                                        <select class="pc-select" x-model.number="supplier.is_pkp">
                                            <option value="1">Ya (11%)</option>
                                            <option value="0">Tidak (-)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="pc-field-label">Tgl. Penawaran</label>
                                        <input
                                            type="date"
                                            class="pc-input"
                                            x-model="supplier.quote_date"
                                        >
                                    </div>
                                    <div>
                                        <label class="pc-field-label">Berlaku Sampai</label>
                                        <input
                                            type="date"
                                            class="pc-input"
                                            x-model="supplier.valid_until"
                                        >
                                    </div>
                                </div>
                            </div>
                        </th>
                    </template>

                    <th rowspan="2" class="pc-col-action">Aksi</th>
                </tr>

                <tr>
                    <template x-for="col in flatSupplierCols()" :key="'hdr-' + col.key">
                        <th
                            class="pc-dark-sub"
                            :class="{ 'pc-supplier-selected': Boolean(suppliers[col.sIdx]?.is_selected) }"
                            x-text="col.label"
                        ></th>
                    </template>
                </tr>
            </thead>

            <tbody>
                <template x-for="(item, itemIdx) in items" :key="'row-' + itemIdx">
                    <tr>
                        <td class="pc-col-no" x-text="itemIdx + 1"></td>

                        <td class="pc-col-desc">
                            <input
                                type="text"
                                class="pc-input"
                                placeholder="Nama / deskripsi barang..."
                                x-model="item.product_name"
                            >
                            <textarea
                                class="pc-textarea pc-note-input"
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
                                class="pc-input pc-input-qty"
                                x-model.number="item.qty"
                                @input="syncItemTotals(item)"
                            >
                        </td>

                        <td>
                            <input
                                type="text"
                                class="pc-input pc-input-unit"
                                placeholder="Pcs"
                                x-model="item.unit"
                            >
                        </td>

                        <template x-for="col in flatSupplierCols()" :key="'cell-' + itemIdx + '-' + col.key">
                            <td
                                :class="[
                                    Boolean(suppliers[col.sIdx]?.is_selected) ? 'pc-supplier-selected' : '',
                                    col.field === 'total_price' ? 'pc-total-cell' : '',
                                ]"
                            >
                                <template x-if="col.field === 'unit_price' && item.quotes && item.quotes[col.sIdx]">
                                    <div>
                                        <input
                                            type="number"
                                            min="0"
                                            class="pc-input pc-input-num"
                                            placeholder="0"
                                            x-model.number="item.quotes[col.sIdx].unit_price"
                                            @input="syncRowTotal(item, col.sIdx)"
                                        >
                                        <input
                                            type="text"
                                            class="pc-input pc-note-input"
                                            placeholder="Keterangan..."
                                            x-model="item.quotes[col.sIdx].notes"
                                        >
                                    </div>
                                </template>
                                <template x-if="col.field === 'shipping_cost' && item.quotes && item.quotes[col.sIdx]">
                                    <input
                                        type="number"
                                        min="0"
                                        class="pc-input pc-input-num"
                                        placeholder="0"
                                        x-model.number="item.quotes[col.sIdx].shipping_cost"
                                        @input="syncRowTotal(item, col.sIdx)"
                                    >
                                </template>
                                <template x-if="col.field === 'tax_amount' && item.quotes && item.quotes[col.sIdx]">
                                    <input
                                        type="number"
                                        min="0"
                                        class="pc-input pc-input-num"
                                        placeholder="0"
                                        x-model.number="item.quotes[col.sIdx].tax_amount"
                                        @input="syncRowTotal(item, col.sIdx)"
                                    >
                                </template>
                                <template x-if="col.field === 'total_price'">
                                    <span x-text="formatRupiah(rowTotal(item, col.sIdx))"></span>
                                </template>
                            </td>
                        </template>

                        <td class="pc-col-action">
                            <button
                                type="button"
                                class="pc-btn pc-btn-danger pc-btn-icon"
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
                            colspan="4"
                            :class="{ 'pc-supplier-selected': Boolean(supplier.is_selected) }"
                            x-text="formatRupiah(supplierSubtotal(sIdx))"
                        ></td>
                    </template>
                    <td></td>
                </tr>
                <tr>
                    <th colspan="4">PPN 11%</th>
                    <template x-for="(supplier, sIdx) in suppliers" :key="'ppn-' + sIdx">
                        <td
                            colspan="4"
                            :class="{ 'pc-supplier-selected': Boolean(supplier.is_selected) }"
                            x-text="Number(supplier.is_pkp) === 1 ? formatRupiah(supplierPpn(sIdx)) : '-'"
                        ></td>
                    </template>
                    <td></td>
                </tr>
                <tr class="pc-grand-row">
                    <th colspan="4">TOTAL HARGA</th>
                    <template x-for="(supplier, sIdx) in suppliers" :key="'grand-' + sIdx">
                        <td
                            colspan="4"
                            :class="{ 'pc-supplier-selected': Boolean(supplier.is_selected) }"
                            x-text="formatRupiah(supplierGrandTotal(sIdx))"
                        ></td>
                    </template>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="pc-muted-hint">
        Geser tabel ke samping jika menggunakan lebih dari 2 pemasok. Nilai TOTAL, PPN 11%, dan TOTAL HARGA dihitung otomatis.
    </div>
</div>
