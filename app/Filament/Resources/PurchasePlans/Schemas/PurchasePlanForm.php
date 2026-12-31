<?php

namespace App\Filament\Resources\PurchasePlans\Schemas;

use App\Models\PurchasePlan;
use App\Models\PurchasePlanItem;
use App\Models\PurchaseRequestDocumentSetting;
use App\Services\PurchasePlans\OrderNumberGenerator;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PurchasePlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ViewField::make('purchase_plan_live_document')
                    ->hiddenLabel()
                    ->dehydrated(false)
                    ->view('filament.forms.components.purchase-plan-edit-sheet')
                    ->viewData(fn (Get $get): array => [
                        'record' => self::previewRecord($get),
                        'initialItems' => $get('items') ?? [],
                    ])
                    ->columnSpanFull(),

                Hidden::make('creator_signature')
                    ->default(fn (): ?string => auth()->user()?->getSignatureDataUrl()),

                Grid::make(4)
                    ->hidden()
                    ->extraAttributes([
                        'class' => 'rounded-xl border border-slate-300 bg-slate-50/60 p-4 dark:border-slate-700 dark:bg-slate-900/40',
                    ])
                    ->schema([
                        Select::make('document_type')
                            ->label('Order Type')
                            ->options([
                                'purchase_order' => 'Purchase Order',
                                'service_order' => 'Service Order',
                            ])
                            ->default('purchase_order')
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (
                                Get $get,
                                Set $set,
                                OrderNumberGenerator $generator,
                                ?PurchasePlan $record = null,
                            ): void {
                                self::updateOrderNumberPreview($get, $set, $generator, $record);
                            }),
                        Select::make('division')
                            ->label('Division')
                            ->options(fn (): array => self::divisionOptions())
                            ->default(fn (): ?string => auth()->user()?->division)
                            ->visible(fn (Get $get): bool => $get('document_type') === 'service_order')
                            ->required(fn (Get $get): bool => $get('document_type') === 'service_order')
                            ->dehydrated(fn (Get $get): bool => $get('document_type') === 'service_order')
                            ->live()
                            ->afterStateUpdated(function (
                                Get $get,
                                Set $set,
                                OrderNumberGenerator $generator,
                                ?PurchasePlan $record = null,
                            ): void {
                                self::updateOrderNumberPreview($get, $set, $generator, $record);
                            }),
                        TextInput::make('order_number')
                            ->label(fn (Get $get): string => self::documentLabel($get('document_type'), 'Number'))
                            ->readOnly()
                            ->dehydrated()
                            ->default(function (
                                Get $get,
                                OrderNumberGenerator $generator,
                                ?PurchasePlan $record = null,
                            ): ?string {
                                return $record === null
                                    ? self::getOrderNumberPreview($get, $generator)
                                    : $record->order_number;
                            })
                            ->helperText(fn (Get $get): string => self::orderNumberHelperText($get)),
                        TextInput::make('order_date')
                            ->label('Date')
                            ->readOnly()
                            ->dehydrated()
                            ->default(fn (?PurchasePlan $record = null): ?string => $record === null ? now()->format('Y-m-d H:i:s') : null)
                            ->extraAttributes([
                                'wire:ignore' => true,
                            ])
                            ->extraInputAttributes([
                                'x-data' => "realtimeClock('data.order_date')",
                            ]),
                    ])
                    ->columnSpanFull(),
                Grid::make(2)
                    ->hidden()
                    ->extraAttributes([
                        'class' => 'rounded-xl border border-slate-300 p-4 dark:border-slate-700',
                    ])
                    ->schema([
                        TextInput::make('recipient_name')
                            ->label('To')
                            ->maxLength(255),
                        TextInput::make('recipient_phone')
                            ->label('Telp / Fax')
                            ->maxLength(255),
                        TextInput::make('attention')
                            ->label('Attention')
                            ->maxLength(255),
                        Textarea::make('recipient_address')
                            ->label('Address')
                            ->rows(2),
                    ])
                    ->columnSpanFull(),
                Grid::make(2)
                    ->hidden()
                    ->extraAttributes([
                        'class' => 'rounded-xl border border-slate-300 p-4 dark:border-slate-700',
                    ])
                    ->schema([
                        Textarea::make('purpose')
                            ->label('Purpose')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('requisition_number')
                            ->label('Requisition')
                            ->maxLength(255),
                        TextInput::make('quotation_number')
                            ->label('Quotation No')
                            ->maxLength(255),
                    ])
                    ->columnSpanFull(),
                Grid::make(3)
                    ->hidden()
                    ->extraAttributes([
                        'class' => 'rounded-xl border border-slate-300 p-4 dark:border-slate-700',
                    ])
                    ->schema([
                        Select::make('company')
                            ->label('Company')
                            ->options([
                                'lbi' => 'LBI',
                                'lba' => 'LBA',
                            ])
                            ->default(fn (): ?string => auth()->user()?->company ?? 'lbi')
                            ->visible(fn (): bool => (bool) auth()->user()?->isStaff())
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (
                                Get $get,
                                Set $set,
                                OrderNumberGenerator $generator,
                                ?PurchasePlan $record = null,
                            ): void {
                                self::updateOrderNumberPreview($get, $set, $generator, $record);
                            }),
                        TextInput::make('purchase_item_name')
                            ->label('Project')
                            ->required()
                            ->maxLength(255),
                        Select::make('year')
                            ->label('Year')
                            ->options(array_combine(
                                range(date('Y'), date('Y') + 20),
                                range(date('Y'), date('Y') + 20),
                            ))
                            ->default((string) date('Y'))
                            ->required(),
                    ])
                    ->columnSpanFull(),
                Repeater::make('items')
                    ->hidden()
                    ->relationship()
                    ->label('Order Items')
                    ->itemLabel(fn (int $index): string => 'No. '.($index + 1))
                    ->addActionLabel('Add Order Item')
                    ->addAction(
                        fn (Action $action): Action => $action
                            ->button()
                            ->color('primary')
                    )
                    ->reorderable(false)
                    ->minItems(1)
                    ->defaultItems(1)
                    ->deleteAction(
                        fn (Action $action): Action => $action
                            ->visible(fn (Repeater $component): bool => count($component->getRawState() ?? []) > 1)
                    )
                    ->live()
                    ->columns(1)
                    ->extraAttributes([
                        'class' => '[&_.fi-fo-repeater-item]:overflow-hidden [&_.fi-fo-repeater-item]:rounded-xl [&_.fi-fo-repeater-item]:border [&_.fi-fo-repeater-item]:border-slate-300 [&_.fi-fo-repeater-item]:dark:border-slate-700',
                    ])
                    ->schema([
                        Grid::make(6)
                            ->schema([
                                TextInput::make('item_name')
                                    ->label('Description')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpan(2),
                                TextInput::make('quantity')
                                    ->label('Qty')
                                    ->required()
                                    ->numeric()
                                    ->minValue(1)
                                    ->default(1)
                                    ->live(onBlur: false)
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        self::updateItemTotal($get, $set);
                                    }),
                                TextInput::make('unit')
                                    ->label('Satuan')
                                    ->maxLength(50),
                                TextInput::make('unit_price')
                                    ->label('Price')
                                    ->required()
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->live(onBlur: false)
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        self::updateItemTotal($get, $set);
                                    }),
                                TextInput::make('total_cost')
                                    ->label('Total Price')
                                    ->required()
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled()
                                    ->dehydrated(),
                            ])
                            ->columns(['default' => 1, 'md' => 6])
                            ->columnSpanFull(),
                        Section::make('Lampiran')
                            ->description('Unggah gambar JPG atau PNG dan dokumen PDF secara terpisah; maksimal 10 MB per file.')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Grid::make(1)
                                    ->schema([
                                        FileUpload::make('image_attachments')
                                            ->label('Lampiran Gambar')
                                            ->multiple()
                                            ->image()
                                            ->disk('local')
                                            ->visibility('private')
                                            ->directory('purchase-plan-item-attachments/'.auth()->id())
                                            ->acceptedFileTypes(['image/jpeg', 'image/png'])
                                            ->maxSize(10240)
                                            ->openable()
                                            ->downloadable()
                                            ->previewable()
                                            ->preventFilePathTampering(
                                                allowFilePathUsing: fn (string $file, ?PurchasePlanItem $record): bool => self::isAllowedItemAttachmentPath(
                                                    $file,
                                                    $record,
                                                    'image_attachments',
                                                    ['jpg', 'jpeg', 'png'],
                                                ),
                                            ),
                                        FileUpload::make('pdf_attachments')
                                            ->label('Lampiran Dokumen PDF')
                                            ->multiple()
                                            ->disk('local')
                                            ->visibility('private')
                                            ->directory('purchase-plan-item-attachments/'.auth()->id())
                                            ->acceptedFileTypes(['application/pdf'])
                                            ->maxSize(10240)
                                            ->openable()
                                            ->downloadable()
                                            ->previewable()
                                            ->preventFilePathTampering(
                                                allowFilePathUsing: fn (string $file, ?PurchasePlanItem $record): bool => self::isAllowedItemAttachmentPath(
                                                    $file,
                                                    $record,
                                                    'pdf_attachments',
                                                    ['pdf'],
                                                ),
                                            ),
                                    ]),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Grid::make(2)
                    ->hidden()
                    ->schema([
                        TextInput::make('tax_amount')
                            ->label('PPN')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->default(0)
                            ->live(),
                        TextInput::make('pph_amount')
                            ->label('PPh')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->default(0)
                            ->live(),
                    ])
                    ->columnSpanFull(),
                Grid::make(2)
                    ->hidden()
                    ->schema([
                        TextEntry::make('grand_total_label')
                            ->hiddenLabel()
                            ->weight('bold')
                            ->size('lg')
                            ->state('Total Price')
                            ->alignEnd(),
                        TextEntry::make('grand_total')
                            ->hiddenLabel()
                            ->weight('bold')
                            ->size('lg')
                            ->state(fn (Get $get): string => PurchasePlan::formatRupiah(
                                PurchasePlan::calculateItemsTotalCost($get('items'))
                                + (float) ($get('tax_amount') ?? 0)
                                + (float) ($get('pph_amount') ?? 0),
                            ))
                            ->alignEnd(),
                    ])
                    ->columnSpanFull(),
                Textarea::make('special_comments')
                    ->label('Comment')
                    ->rows(4)
                    ->columnSpanFull()
                    ->hidden(),
            ]);
    }

    private static function selectedCompany(Get $get): string
    {
        $company = (string) ($get('company') ?? auth()->user()?->company ?? 'lbi');

        return in_array($company, ['lbi', 'lba'], true) ? $company : 'lbi';
    }

    private static function previewRecord(Get $get): PurchasePlan
    {
        $record = new PurchasePlan([
            'document_type' => (string) ($get('document_type') ?? 'purchase_order'),
            'company' => self::selectedCompany($get),
            'order_number' => (string) ($get('order_number') ?? ''),
            'order_date' => (string) ($get('order_date') ?? now()),
            'year' => (string) ($get('year') ?? now()->year),
            'recipient_name' => (string) ($get('recipient_name') ?? ''),
            'recipient_phone' => (string) ($get('recipient_phone') ?? ''),
            'attention' => (string) ($get('attention') ?? ''),
            'recipient_address' => (string) ($get('recipient_address') ?? ''),
            'purpose' => (string) ($get('purpose') ?? ''),
            'requisition_number' => (string) ($get('requisition_number') ?? ''),
            'quotation_number' => (string) ($get('quotation_number') ?? ''),
            'purchase_item_name' => (string) ($get('purchase_item_name') ?? ''),
            'special_comments' => (string) ($get('special_comments') ?? ''),
            'tax_amount' => (float) ($get('tax_amount') ?? 0),
            'pph_amount' => (float) ($get('pph_amount') ?? 0),
            'approval_status' => PurchasePlan::APPROVAL_STATUS_PENDING,
        ]);

        $items = collect($get('items') ?? [])
            ->filter(fn (mixed $item): bool => is_array($item))
            ->map(fn (array $item): PurchasePlanItem => new PurchasePlanItem([
                'item_name' => (string) ($item['item_name'] ?? ''),
                'quantity' => (float) ($item['quantity'] ?? 0),
                'unit' => (string) ($item['unit'] ?? ''),
                'unit_price' => (float) ($item['unit_price'] ?? 0),
                'total_cost' => (float) ($item['total_cost'] ?? 0),
            ]))
            ->values();

        $record->setRelation('items', $items);

        return $record;
    }

    /**
     * Update the item total based on the unit price and quantity.
     */
    public static function updateItemTotal(Get $get, Set $set): void
    {
        $set('total_cost', PurchasePlanItem::calculateTotalCost([
            'unit_price' => $get('unit_price'),
            'quantity' => $get('quantity'),
        ]));
    }

    private static function documentLabel(mixed $documentType, string $suffix): string
    {
        return ($documentType === 'service_order' ? 'SO ' : 'PO ').$suffix;
    }

    private static function updateOrderNumberPreview(
        Get $get,
        Set $set,
        OrderNumberGenerator $generator,
        ?PurchasePlan $record,
    ): void {
        if ($record === null) {
            $set('order_number', self::getOrderNumberPreview($get, $generator));
        }
    }

    private static function getOrderNumberPreview(Get $get, OrderNumberGenerator $generator): ?string
    {
        $documentType = (string) ($get('document_type') ?? 'purchase_order');
        $company = (string) ($get('company') ?? auth()->user()?->company ?? 'lbi');
        $division = $documentType === 'purchase_order'
            ? auth()->user()?->division
            : (filled($get('division')) ? (string) $get('division') : null);

        if ($documentType === 'service_order'
            && ($division === null || ! PurchaseRequestDocumentSetting::query()
                ->where('company', $company)
                ->where('division', $division)
                ->exists())) {
            return null;
        }

        return $generator->preview(
            $documentType,
            $company,
            CarbonImmutable::parse((string) ($get('order_date') ?? today()->toDateString())),
            $division,
        );
    }

    /**
     * @return array<string, string>
     */
    private static function divisionOptions(): array
    {
        $user = auth()->user();

        if ($user?->isStaff()) {
            return PurchaseRequestDocumentSetting::DIVISIONS;
        }

        return array_intersect_key(
            PurchaseRequestDocumentSetting::DIVISIONS,
            array_flip($user?->allDivisions() ?? []),
        );
    }

    private static function orderNumberHelperText(Get $get): string
    {
        if ($get('document_type') !== 'service_order') {
            return filled(auth()->user()?->division)
                ? 'Generated from order type, company, profile division, and date.'
                : 'Generated from order type, company, and date.';
        }

        $division = $get('division');

        if (blank($division)) {
            return 'Select a division to generate the Service Order number.';
        }

        $settingExists = PurchaseRequestDocumentSetting::query()
            ->where('company', (string) ($get('company') ?? auth()->user()?->company ?? 'lbi'))
            ->where('division', (string) $division)
            ->exists();

        return $settingExists
            ? 'Generated from order type, company, division, and date.'
            : 'Document Setting for this company and division must be configured before creating the SO.';
    }

    /**
     * Allow new uploads from the current user and retain the saved file on edits.
     *
     * @param  array<int, string>  $extensions
     */
    private static function isAllowedItemAttachmentPath(
        string $file,
        ?PurchasePlanItem $record,
        string $attribute,
        array $extensions,
    ): bool {
        $existingAttachments = $record?->getAttribute($attribute);
        $existingAttachments = is_array($existingAttachments)
            ? $existingAttachments
            : [$existingAttachments];
        $isExistingAttachment = in_array($file, $existingAttachments, true);
        $isCurrentUserUpload = str_starts_with(
            $file,
            'purchase-plan-item-attachments/'.auth()->id().'/',
        );

        return ($isExistingAttachment || $isCurrentUserUpload)
            && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), $extensions, true);
    }
}
