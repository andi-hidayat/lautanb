<?php

namespace App\Filament\Resources\PurchaseRequests\Schemas;

use App\Enums\PurchaseRequestStatus;
use App\Enums\SignaturePosition;
use App\Models\CommercialBidTabulation;
use App\Models\InspectionReport;
use App\Models\PettyCash;
use App\Models\PurchasePlan;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\PurchaseRequestItem;
use App\Models\PurchaseRequestType;
use App\Models\ShipCertificate;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\ViewField;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Saade\FilamentAutograph\Forms\Components\SignaturePad;

class PurchaseRequestForm
{
    private const IMAGE_ATTACHMENT_EXTENSIONS = ['jpg', 'jpeg', 'png'];

    private const PDF_ATTACHMENT_EXTENSIONS = ['pdf'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Placeholder::make('rejection_alert')
                    ->hiddenLabel()
                    ->visible(fn (?PurchaseRequest $record): bool => $record !== null && $record->status === PurchaseRequestStatus::Rejected)
                    ->content(function (?PurchaseRequest $record): HtmlString {
                        if ($record === null || $record->status !== PurchaseRequestStatus::Rejected) {
                            return new HtmlString('');
                        }

                        $rejectorName = $record->rejector?->name ?? 'Approver';
                        $stageName = SignaturePosition::tryFrom((string) $record->rejected_at_stage)?->getLabel() ?? 'Approver';
                        $rejectedAt = $record->rejected_at ? $record->rejected_at->format('d M Y H:i') : '-';
                        $reason = e($record->rejection_reason ?? 'Tidak ada catatan alasan.');
                        $escapedRejectorName = e($rejectorName);
                        $escapedStageName = e($stageName);

                        return new HtmlString('
                            <div class="mb-4 overflow-hidden rounded-xl border border-red-200 bg-white text-gray-900 shadow-sm dark:border-red-900/70 dark:bg-gray-900 dark:text-gray-100">
                                <div class="flex items-start gap-3 bg-red-50/80 px-4 py-4 dark:bg-red-950/30 sm:px-5">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-700 dark:bg-red-900/60 dark:text-red-300">
                                        <svg class="h-5 w-5" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <h2 class="text-base font-semibold leading-6 text-red-900 dark:text-red-200">Permintaan memerlukan perbaikan</h2>
                                        <p class="mt-1 text-sm leading-5 text-gray-600 dark:text-gray-300">Ditolak oleh <span class="font-semibold text-gray-900 dark:text-white">'.$escapedRejectorName.'</span> <span class="text-gray-500 dark:text-gray-400">· '.$escapedStageName.'</span></p>
                                    </div>
                                </div>
                                <div class="space-y-4 px-4 py-4 sm:px-5">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Catatan / alasan penolakan</p>
                                        <div class="mt-2 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm leading-6 text-gray-800 whitespace-pre-line break-words dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">'.$reason.'</div>
                                    </div>
                                    <div class="flex flex-col gap-3 border-t border-gray-200 pt-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                                            <svg class="h-4 w-4 shrink-0" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z" />
                                            </svg>
                                            <span>Waktu penolakan: <span class="font-medium text-gray-700 dark:text-gray-200">'.$rejectedAt.'</span></span>
                                        </div>
                                        <div class="flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2.5 text-sm leading-5 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200 sm:max-w-md">
                                            <svg class="mt-0.5 h-4 w-4 shrink-0" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                            </svg>
                                            <p>Perbaiki data di bawah, lalu klik <span class="font-semibold">Simpan &amp; Ajukan Ulang</span>.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        ');
                    })
                    ->columnSpanFull(),

                // Header Section Proporsional (Logo & Nama PT, Judul Form, Info Dokumen)
                Grid::make([
                    'default' => 12,
                ])
                    ->extraAttributes(fn (string $operation): array => $operation === 'create'
                        ? ['class' => 'hidden']
                        : [])
                    ->schema([
                        // Kolom 1 (Kiri): Logo & Nama Perusahaan (3 Kolom = 25%)
                        Placeholder::make('company_logo')
                            ->hiddenLabel()
                            ->content(function (Get $get, ?PurchaseRequest $record): HtmlString {
                                $companyNameSuffix = self::selectedCompany($record, $get) === 'lba'
                                    ? 'AMANAH'
                                    : 'INTERNASIONAL';
                                $companyName = 'PT LAUTAN BERKAH '.$companyNameSuffix;
                                $escapedCompanyName = e($companyName);
                                $escapedCompanyNameSuffix = e($companyNameSuffix);

                                return new HtmlString('
                                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: flex-start; text-align: center; height: 100%; padding-top: 2px;">
                                        <img src="'.asset('images/company-logo.png').'" style="height: 80px; width: auto; max-width: 100%; object-fit: contain; margin-bottom: 8px;" alt="Logo '.$escapedCompanyName.'">
                                        <span style="font-weight: 700; font-size: 13px; line-height: 1.25; letter-spacing: 0.05em; text-transform: uppercase;" class="text-gray-900 dark:text-white">PT LAUTAN BERKAH</span>
                                        <span style="font-weight: 700; font-size: 13px; line-height: 1.25; letter-spacing: 0.05em; text-transform: uppercase;" class="text-gray-900 dark:text-white">'.$escapedCompanyNameSuffix.'</span>
                                    </div>
                                ');
                            })
                            ->columnSpan([
                                'default' => 3,
                            ]),

                        // Kolom 2 (Tengah): Judul Form Utama (6 Kolom = 50%, Sejajar Rata Atas)
                        Placeholder::make('form_title')
                            ->hiddenLabel()
                            ->content(new HtmlString('
                                <div style="display: flex; align-items: flex-start; justify-content: center; text-align: center; height: 100%; padding-top: 4px;">
                                    <h1 style="font-weight: 800; font-size: 24px; line-height: 1.2; letter-spacing: 0.05em; text-transform: uppercase; margin: 0;" class="text-gray-900 dark:text-white">
                                        FORM PENGELUARAN DANA
                                    </h1>
                                </div>
                            '))
                            ->columnSpan([
                                'default' => 6,
                            ]),

                        // Kolom 3 (Kanan): 5 Input Dokumen dengan Prefix Sejajar (3 Kolom = 25%)
                        Grid::make(1)
                            ->columnSpan([
                                'default' => 3,
                            ])
                            ->extraAttributes([
                                'class' => 'space-y-1.5 [&_.fi-input-wrp-label]:w-28 [&_.fi-input-wrp-label]:text-xs [&_.fi-input-wrp-label]:font-medium',
                            ])
                            ->schema([
                                TextInput::make('document_number')
                                    ->disabled()
                                    ->dehydrated()
                                    ->hiddenLabel()
                                    ->prefix('Doc. Number')
                                    ->default(fn (Get $get): ?string => self::currentDocumentSetting($get('requested_by'), $get('company'), $get('division'))?->document_number),
                                TextInput::make('revision_number')
                                    ->disabled()
                                    ->dehydrated()
                                    ->hiddenLabel()
                                    ->prefix('Rev. Number')
                                    ->default(fn (Get $get): ?string => self::currentDocumentSetting($get('requested_by'), $get('company'), $get('division'))?->revision_number),
                                TextInput::make('issue_date')
                                    ->disabled()
                                    ->dehydrated()
                                    ->hiddenLabel()
                                    ->prefix('Issue Date')
                                    ->default(fn (): string => today()->toDateString()),
                                TextInput::make('effective_date')
                                    ->disabled()
                                    ->dehydrated()
                                    ->hiddenLabel()
                                    ->prefix('Effective Date')
                                    ->default(fn (Get $get): ?string => self::currentDocumentSetting($get('requested_by'), $get('company'), $get('division'))?->effective_date?->toDateString()),
                                TextInput::make('purchase_request_number')
                                    ->disabled()
                                    ->dehydrated()
                                    ->hiddenLabel()
                                    ->prefix('Number')
                                    ->placeholder(fn (Get $get): string => blank($get('division') ?? Auth::user()?->division)
                                        ? 'Divisi belum disetel'
                                        : 'Belum diatur')
                                    ->default(fn (Get $get): ?string => self::previewPurchaseRequestNumber($get('requested_by'), $get('company'), $get('division'))),
                            ]),
                    ])
                    ->columnSpanFull(),

                Grid::make([
                    'default' => 3,
                ])
                    ->schema([
                        TextInput::make('title')
                            ->label('Purchase Title')
                            ->disabled(fn (?PurchaseRequest $record): bool => ! self::canEditRequesterFields($record))
                            ->required(),
                        Select::make('requested_by')
                            ->relationship('requestedBy', 'email', fn ($query) => $query->with('employee'))
                            ->getOptionLabelUsing(fn ($value) => User::with('employee')->find($value)?->employee?->name)
                            ->searchable()
                            ->preload()
                            ->default(fn () => Auth::id())
                            ->disabled(fn (string $operation, ?PurchaseRequest $record): bool => $operation === 'create' || ! self::canEditRequesterFields($record))
                            ->dehydrated()
                            ->live(),
                        TextInput::make('needed_at')
                            ->label('Waktu Pengajuan')
                            ->readOnly()
                            ->disabled(fn (?PurchaseRequest $record): bool => ! self::canEditRequesterFields($record))
                            ->dehydrated()
                            ->default(fn () => now()->setTimezone(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d H:i:s'))
                            ->extraAttributes([
                                'wire:ignore' => true,
                            ])
                            ->extraInputAttributes([
                                'x-data' => 'realtimeClock',
                            ]),
                    ])
                    ->columnSpanFull(),

                ToggleButtons::make('company')
                    ->label('Ajukan Sebagai Perusahaan (Switcher):')
                    ->options(fn (Get $get): array => self::purchaseRequestCompanyOptions($get('division')))
                    ->default(fn (Get $get): ?string => self::defaultPurchaseRequestCompany($get('division')))
                    ->required(fn (string $operation, Get $get): bool => $operation === 'create' && count(self::purchaseRequestCompanyOptions($get('division'))) > 1)
                    ->inline()
                    ->live()
                    ->dehydrated()
                    ->dehydratedWhenHidden()
                    ->icons([
                        'lbi' => 'heroicon-m-building-office',
                        'lba' => 'heroicon-m-building-office-2',
                    ])
                    ->colors([
                        'lbi' => 'info',
                        'lba' => 'success',
                    ])
                    ->disabled(fn (string $operation, ?PurchaseRequest $record): bool => $operation !== 'create' || ! self::canEditRequesterFields($record))
                    ->visible(fn (string $operation, ?PurchaseRequest $record, Get $get): bool => $operation === 'create' && count(self::purchaseRequestCompanyOptions($get('division'))) > 1)
                    ->columnSpanFull()
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                        $setting = self::currentDocumentSetting($get('requested_by'), $state, $get('division'));
                        $set('document_number', $setting?->document_number);
                        $set('revision_number', $setting?->revision_number);
                        $set('effective_date', $setting?->effective_date?->toDateString());
                        $set('purchase_request_number', $setting?->formatPurchaseRequestNumber());
                        $set('purchase_tipe', null);
                        $set('purchase_plan_ids', []);
                    }),

                ToggleButtons::make('division')
                    ->label('Ajukan Sebagai Peran / Divisi (Switcher):')
                    ->options(fn (Get $get, ?PurchaseRequest $record): array => self::purchaseRequestDivisionOptions($record, $get('requested_by')))
                    ->default(fn (Get $get, ?PurchaseRequest $record): ?string => self::defaultPurchaseRequestDivision($record, $get('requested_by')))
                    ->required(fn (string $operation, Get $get, ?PurchaseRequest $record): bool => $operation === 'create' && count(self::purchaseRequestDivisionOptions($record, $get('requested_by'))) > 1)
                    ->inline()
                    ->live()
                    ->dehydrated()
                    ->dehydratedWhenHidden()
                    ->icons([
                        'hr' => 'heroicon-m-user-group',
                        'ga' => 'heroicon-m-building-office-2',
                        'operational' => 'heroicon-m-cog-6-tooth',
                        'crewing' => 'heroicon-m-users',
                    ])
                    ->colors([
                        'hr' => 'info',
                        'ga' => 'warning',
                        'operational' => 'primary',
                        'crewing' => 'success',
                    ])
                    ->disabled(fn (string $operation, ?PurchaseRequest $record): bool => $operation !== 'create' || ! self::canEditRequesterFields($record))
                    ->visible(fn (string $operation, ?PurchaseRequest $record, Get $get): bool => $operation === 'create' && count(self::purchaseRequestDivisionOptions($record, $get('requested_by'))) > 1)
                    ->columnSpanFull()
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                        $company = self::selectedCompany(null, $get);
                        $setting = self::currentDocumentSetting($get('requested_by'), $company, $state);
                        $set('document_number', $setting?->document_number);
                        $set('revision_number', $setting?->revision_number);
                        $set('effective_date', $setting?->effective_date?->toDateString());
                        $set('purchase_request_number', $setting?->formatPurchaseRequestNumber());
                        $set('purchase_tipe', null);
                    }),

                ViewField::make('purchase_request_sheet')
                    ->hiddenLabel()
                    ->visible(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(false)
                    ->view('filament.forms.components.purchase-request-sheet')
                    ->viewData(fn (Get $get, ?PurchaseRequest $record): array => self::purchaseRequestSheetViewData(
                        $get,
                        $record,
                    ))
                    ->columnSpanFull(),

                Select::make('purchase_tipe')
                    ->label('Purchase Tipe')
                    ->visible(fn (string $operation): bool => $operation !== 'create')
                    ->dehydratedWhenHidden()
                    ->disabled(fn (?PurchaseRequest $record): bool => ! self::canEditRequesterFields($record))
                    ->options(fn (?PurchaseRequest $record, Get $get): array => self::purchaseRequestTypeOptions(
                        $record,
                        $get,
                    ))
                    ->native(false),

                Toggle::make('use_per_item_accounts')
                    ->label('Gunakan rekening berbeda untuk setiap item')
                    ->extraAttributes(fn (string $operation): array => $operation === 'create'
                        ? ['class' => 'hidden']
                        : [])
                    ->helperText('Aktif: rekening diisi per item. Mati: satu rekening digunakan untuk seluruh item.')
                    ->default(false)
                    ->formatStateUsing(fn (?PurchaseRequest $record): bool => $record?->account_payment_mode === 'per_item')
                    ->live()
                    ->visible(fn (?PurchaseRequest $record): bool => Auth::user()?->canUsePerItemPaymentAccounts()
                        || $record?->account_payment_mode === 'per_item')
                    ->disabled(fn (?PurchaseRequest $record): bool => ! self::canEditRequesterFields($record)
                        || ! Auth::user()?->canUsePerItemPaymentAccounts())
                    ->dehydrated()
                    ->dehydratedWhenHidden()
                    ->afterStateUpdated(function (bool $state, Get $get, Set $set): void {
                        if ($state) {
                            foreach (['pay_to', 'bank_merchant_name', 'account_number'] as $field) {
                                $set($field, null);
                            }

                            return;
                        }

                        foreach ($get('items') ?? [] as $key => $item) {
                            foreach (['pay_to', 'bank_merchant_name', 'account_number'] as $field) {
                                $set("items.{$key}.{$field}", null);
                            }
                        }
                    })
                    ->columnSpanFull(),
                Grid::make(3)
                    ->extraAttributes(fn (string $operation): array => $operation === 'create'
                        ? ['class' => 'hidden']
                        : [])
                    ->schema([
                        TextInput::make('pay_to')
                            ->label('Pay To')
                            ->visible(fn (Get $get, ?PurchaseRequest $record): bool => ! self::usesPerItemPaymentAccounts($get, $record))
                            ->required(fn (Get $get, ?PurchaseRequest $record): bool => ! self::usesPerItemPaymentAccounts($get, $record))
                            ->disabled(fn (?PurchaseRequest $record): bool => ! self::canEditRequesterFields($record))
                            ->columnSpan(1),
                        TextInput::make('bank_merchant_name')
                            ->label('Bank / Merchant')
                            ->visible(fn (Get $get, ?PurchaseRequest $record): bool => ! self::usesPerItemPaymentAccounts($get, $record))
                            ->required(fn (Get $get, ?PurchaseRequest $record): bool => ! self::usesPerItemPaymentAccounts($get, $record))
                            ->disabled(fn (?PurchaseRequest $record): bool => ! self::canEditRequesterFields($record))
                            ->columnSpan(1),
                        TextInput::make('account_number')
                            ->label('Bank / Merchant Account Number')
                            ->visible(fn (Get $get, ?PurchaseRequest $record): bool => ! self::usesPerItemPaymentAccounts($get, $record))
                            ->required(fn (Get $get, ?PurchaseRequest $record): bool => ! self::usesPerItemPaymentAccounts($get, $record))
                            ->disabled(fn (?PurchaseRequest $record): bool => ! self::canEditRequesterFields($record))
                            ->columnSpan(1),
                    ])
                    ->columnSpanFull(),

                Textarea::make('comment')
                    ->label('Comment')
                    ->extraAttributes(fn (string $operation): array => $operation === 'create'
                        ? ['class' => 'hidden']
                        : [])
                    ->rows(3)
                    ->nullable()
                    ->disabled(fn (?PurchaseRequest $record): bool => ! self::canEditRequesterFields($record))
                    ->columnSpanFull(),

                Section::make('Lampiran')
                    ->description('Berisi lampiran gambar dan PDF.')
                    ->collapsible()
                    ->visible(fn (?PurchaseRequest $record): bool => $record === null
                        || self::canEditRequesterFields($record)
                        || filled($record->attachments))
                    ->schema([
                        FileUpload::make('image_attachments')
                            ->label('Lampiran Gambar')
                            ->helperText('Unggah JPG atau PNG; maksimal 2 MB per file.')
                            ->multiple()
                            ->disk('local')
                            ->visibility('private')
                            ->directory(fn (): string => 'purchase-request-attachments/'.Auth::id())
                            ->acceptedFileTypes(['image/jpeg', 'image/png'])
                            ->maxSize(10240)
                            ->openable()
                            ->downloadable()
                            ->previewable()
                            ->formatStateUsing(fn (?PurchaseRequest $record): array => self::attachmentPathsByExtensions(
                                $record?->attachments ?? [],
                                self::IMAGE_ATTACHMENT_EXTENSIONS,
                            ))
                            ->preventFilePathTampering(
                                allowFilePathUsing: fn (string $file, ?PurchaseRequest $record): bool => self::isAllowedAttachmentPath(
                                    $file,
                                    $record,
                                    self::IMAGE_ATTACHMENT_EXTENSIONS,
                                ),
                            )
                            ->disabled(fn (?PurchaseRequest $record): bool => ! self::canEditRequesterFields($record)),
                        FileUpload::make('pdf_attachments')
                            ->label('Lampiran Dokumen PDF')
                            ->helperText('Unggah PDF; maksimal 2 MB per file.')
                            ->multiple()
                            ->disk('local')
                            ->visibility('private')
                            ->directory(fn (): string => 'purchase-request-attachments/'.Auth::id())
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240)
                            ->openable()
                            ->downloadable()
                            ->previewable()
                            ->formatStateUsing(fn (?PurchaseRequest $record): array => self::attachmentPathsByExtensions(
                                $record?->attachments ?? [],
                                self::PDF_ATTACHMENT_EXTENSIONS,
                            ))
                            ->preventFilePathTampering(
                                allowFilePathUsing: fn (string $file, ?PurchaseRequest $record): bool => self::isAllowedAttachmentPath(
                                    $file,
                                    $record,
                                    self::PDF_ATTACHMENT_EXTENSIONS,
                                ),
                            )
                            ->disabled(fn (?PurchaseRequest $record): bool => ! self::canEditRequesterFields($record)),
                        Hidden::make('purchase_plan_ids')
                            ->default([])
                            ->visible(fn (string $operation): bool => $operation === 'create'),
                    ])
                    ->columnSpanFull(),

                Section::make('Lampiran Referensi')
                    ->description('Dokumen dari referensi item akan ditampilkan di sini')
                    ->collapsible()
                    ->visible(fn (string $operation): bool => $operation === 'create')
                    ->schema([
                        ViewField::make('reference_attachment_previews')
                            ->hiddenLabel()
                            ->dehydrated(false)
                            ->view('filament.forms.components.purchase-request-reference-attachments')
                            ->viewData(fn (Get $get): array => [
                                'referenceAttachments' => self::referenceAttachmentRecords(
                                    self::selectedCompany(null, $get),
                                    $get('items'),
                                ),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Repeater::make('items')
                    ->relationship()
                    ->mutateRelationshipDataBeforeCreateUsing(
                        static fn (array $data): array => self::normalizeRelationshipItemReference($data),
                    )
                    ->mutateRelationshipDataBeforeSaveUsing(
                        static fn (array $data): array => self::normalizeRelationshipItemReference($data),
                    )
                    ->label('Items')
                    ->extraAttributes(fn (string $operation): array => $operation === 'create'
                        ? ['class' => 'hidden']
                        : [])
                    ->addActionLabel('Add Item')
                    ->addAction(
                        fn (Action $action): Action => $action
                            ->button()
                            ->color('primary')
                    )
                    ->reorderable(false)
                    ->minItems(1)
                    ->defaultItems(1)
                    ->addable(fn (?Model $record): bool => self::canEditRequesterFields($record))
                    ->deletable(fn (?Model $record): bool => self::canEditRequesterFields($record))
                    ->deleteAction(
                        fn (Action $action): Action => $action
                            ->visible(fn (Repeater $component): bool => count($component->getRawState() ?? []) > 1)
                    )
                    ->live()
                    ->schema([
                        Grid::make(6)
                            ->schema([
                                TextInput::make('item_required_name')
                                    ->label('Purchase Item Name')
                                    ->required()
                                    ->disabled(fn (?Model $record): bool => ! self::canEditRequesterFields($record))
                                    ->maxLength(255)
                                    ->columnSpan(2),
                                TextInput::make('supplier_name')
                                    ->label('Supplier')
                                    ->disabled(fn (?Model $record): bool => ! self::canEditRequesterFields($record))
                                    ->maxLength(255),
                                TextInput::make('unit_price')
                                    ->label('Unit Price')
                                    ->required()
                                    ->disabled(fn (?Model $record): bool => ! self::canEditRequesterFields($record))
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->live(onBlur: false)
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        self::updateItemTotal($get, $set);
                                    })
                                    ->columnSpan(1),

                                TextInput::make('quantity')
                                    ->label('Quantity')
                                    ->required()
                                    ->disabled(fn (?Model $record): bool => ! self::canEditRequesterFields($record))
                                    ->numeric()
                                    ->minValue(1)
                                    ->default(1)
                                    ->live(onBlur: false)
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        self::updateItemTotal($get, $set);
                                    })
                                    ->columnSpan(1),
                                TextInput::make('unit')
                                    ->label('Unit')
                                    ->disabled(fn (?Model $record): bool => ! self::canEditRequesterFields($record))
                                    ->maxLength(50),
                                TextInput::make('tax_amount')
                                    ->label('PPN')
                                    ->disabled(fn (?Model $record): bool => ! self::canEditRequesterFields($record))
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->live(onBlur: false)
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        self::updateItemTotal($get, $set);
                                    }),
                                TextInput::make('pph_amount')
                                    ->label('PPh')
                                    ->disabled(fn (?Model $record): bool => ! self::canEditRequesterFields($record))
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
                                    ->dehydrated()
                                    ->columnSpan(1),
                                Hidden::make('shipping_cost'),
                                Select::make('reference')
                                    ->label('Referensi')
                                    ->options(fn (Get $get): array => self::referenceOptions($get('../../company')))
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->formatStateUsing(static function (mixed $state): array {
                                        $references = is_array($state)
                                            ? array_values($state)
                                            : array_values(array_filter(array_map('trim', explode(' — ', (string) $state))));

                                        return array_map(
                                            static fn (mixed $reference): mixed => is_string($reference)
                                                && str_starts_with($reference, 'product-comparison:')
                                                ? 'commercial-bid-tabulation:'.substr($reference, strlen('product-comparison:'))
                                                : $reference,
                                            $references,
                                        );
                                    })
                                    ->disabled(fn (?Model $record): bool => ! self::canEditRequesterFields($record))
                                    ->columnSpanFull(),
                            ]),
                        Textarea::make('description')
                            ->label('Keterangan')
                            ->rows(2)
                            ->nullable()
                            ->disabled(fn (?Model $record): bool => ! self::canEditRequesterFields($record))
                            ->columnSpanFull(),
                        Grid::make(3)
                            ->visible(fn (Get $get, ?Model $record): bool => self::usesPerItemPaymentAccounts($get, $record, '../../use_per_item_accounts'))
                            ->schema([
                                TextInput::make('pay_to')
                                    ->label('Pay To')
                                    ->required(fn (Get $get, ?Model $record): bool => self::usesPerItemPaymentAccounts($get, $record, '../../use_per_item_accounts'))
                                    ->disabled(fn (?Model $record): bool => ! self::canEditRequesterFields($record)
                                        || ! Auth::user()?->canUsePerItemPaymentAccounts()),
                                TextInput::make('bank_merchant_name')
                                    ->label('Bank / Merchant')
                                    ->required(fn (Get $get, ?Model $record): bool => self::usesPerItemPaymentAccounts($get, $record, '../../use_per_item_accounts'))
                                    ->disabled(fn (?Model $record): bool => ! self::canEditRequesterFields($record)
                                        || ! Auth::user()?->canUsePerItemPaymentAccounts()),
                                TextInput::make('account_number')
                                    ->label('Bank / Merchant Account Number')
                                    ->required(fn (Get $get, ?Model $record): bool => self::usesPerItemPaymentAccounts($get, $record, '../../use_per_item_accounts'))
                                    ->disabled(fn (?Model $record): bool => ! self::canEditRequesterFields($record)
                                        || ! Auth::user()?->canUsePerItemPaymentAccounts()),
                            ]),
                    ])
                    ->columnSpanFull(),

                Grid::make(1)
                    ->extraAttributes(fn (string $operation): array => $operation === 'create'
                        ? ['class' => 'hidden']
                        : [])
                    ->schema([
                        TextEntry::make('total_required_cost_label')
                            ->hiddenLabel()
                            ->weight('bold')
                            ->size('lg')
                            ->state('Total Required Cost')
                            ->alignEnd(),
                        TextEntry::make('items_total')
                            ->hiddenLabel()
                            ->weight('bold')
                            ->size('lg')
                            ->state(fn (Get $get): string => PurchasePlan::formatRupiah(
                                PurchasePlan::calculateItemsTotalCost($get('items')),
                            ))
                            ->alignEnd(),
                    ])
                    ->columnSpanFull(),

                self::signatureSection(),
            ]);
    }

    public static function signatureSection(): Section
    {
        return Section::make('Signatures')
            ->schema(function (Get $get, ?PurchaseRequest $record = null): array {
                $record = $record?->exists ? $record : null;
                $positions = self::signingPositionsFor($record, $get);
                $requestedById = $record?->requested_by ?? $get('requested_by');
                $company = self::selectedCompany($record, $get);
                $division = $record?->division ?? $get('division');

                return [
                    Grid::make()
                        ->columns(1)
                        ->extraAttributes([
                            'class' => 'purchase-request-signatures-grid gap-y-8',
                        ])
                        ->schema(array_map(
                            static fn (array $row): Grid => Grid::make()
                                ->columns([
                                    'default' => 1,
                                    'sm' => min(2, count($row)),
                                    'lg' => min(3, count($row)),
                                    'xl' => count($row),
                                ])
                                ->extraAttributes([
                                    'class' => 'purchase-request-signatures-row',
                                    'data-signature-count' => (string) count($row),
                                ])
                                ->columnSpanFull()
                                ->schema(array_map(
                                    fn (SignaturePosition $position): SignaturePad => self::signaturePad(
                                        $position,
                                        $requestedById,
                                        $record,
                                        $company,
                                        $division,
                                    ),
                                    $row,
                                )),
                            self::signatureRowsFor($positions),
                        )),
                ];
            })
            ->columnSpanFull();
    }

    /**
     * @param  array<int, SignaturePosition>  $positions
     * @return array<int, array<int, SignaturePosition>>
     */
    private static function signatureRowsFor(array $positions): array
    {
        $positionCount = count($positions);

        if ($positionCount === 0) {
            return [];
        }

        if ($positionCount <= 5) {
            return [$positions];
        }

        return array_chunk($positions, (int) ceil($positionCount / 2));
    }

    /**
     * Determine whether the current user is permitted to edit the requester form fields.
     * Approvers (Finance, Accounting, Accounting SPV, Director) can NEVER modify requester form fields.
     * Only the original requester (submitter) can edit, and only when creating or when status is rejected (revision).
     */
    public static function canEditRequesterFields(?Model $record): bool
    {
        if ($record instanceof PurchaseRequestItem) {
            $record = $record->purchaseRequest;
        }

        // On create page (record does not exist yet):
        if (! ($record instanceof PurchaseRequest) || ! $record->exists) {
            return true;
        }

        $currentUser = Auth::user();

        if ($currentUser === null) {
            return false;
        }

        // Is the user the original submitter?
        $isSubmitter = (int) $currentUser->id === (int) $record->requested_by;

        // Approvers can NEVER edit requester fields:
        if (! $isSubmitter) {
            return false;
        }

        // Submitter can only edit when the document needs revision (status is rejected):
        return $record->status === PurchaseRequestStatus::Rejected
            && $currentUser->canCreatePurchaseRequestsFor((string) $record->company);
    }

    private static function usesPerItemPaymentAccounts(
        Get $get,
        ?Model $record,
        string $statePath = 'use_per_item_accounts',
    ): bool {
        $request = $record instanceof PurchaseRequestItem
            ? $record->purchaseRequest
            : $record;

        if (Auth::user()?->canUsePerItemPaymentAccounts()) {
            $state = $get($statePath);

            if ($state !== null) {
                return (bool) $state;
            }
        }

        return $request instanceof PurchaseRequest && $request->account_payment_mode === 'per_item';
    }

    /**
     * Build the signature pad for the given position.
     */
    private static function signaturePad(
        SignaturePosition $position,
        mixed $requestedById,
        ?PurchaseRequest $record,
        string $company,
        ?string $division,
    ): SignaturePad {
        return SignaturePad::make($position->signatureField())
            ->label(fn (): string => self::signatureLabel(
                $position,
                $requestedById,
                $record,
                $company,
                $division,
            ))
            ->exportBackgroundColor('#fff')
            ->undoable(false)
            ->live()
            ->extraAttributes([
                // Mencegah scroll/zoom halaman saat jari menyentuh area canvas
                'style' => 'touch-action: none; -ms-touch-action: none;',
            ])
            ->extraFieldWrapperAttributes([
                'class' => 'signature-pad-centered rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900',
            ])
            ->disabled(fn (Get $get, ?PurchaseRequest $record = null): bool => ! self::canSignPosition($position, $get, $record))
            ->helperText(fn (Get $get, ?PurchaseRequest $record = null): string => self::signatureHint($position, $get, $record))
            ->belowContent([
                Placeholder::make($position->value.'_signer_name')
                    ->hiddenLabel()
                    ->content(fn (): string => self::signerName(
                        $position,
                        $requestedById,
                        $record,
                        $company,
                        $division,
                    ))
                    ->extraAttributes([
                        'class' => 'signature-pad-signer-name text-center font-semibold text-gray-950 dark:text-white',
                    ]),
                Action::make('use_profile_'.$position->value)
                    ->label('Tempel Otomatis')
                    ->tooltip('Gunakan tanda tangan profil '.$position->getLabel())
                    ->visible(fn (Get $get, ?PurchaseRequest $record = null): bool => self::canSignPosition($position, $get, $record))
                    ->disabled(fn (Get $get, ?PurchaseRequest $record = null): bool => ! self::canSignPosition($position, $get, $record))
                    ->action(function (Set $set, Get $get, ?PurchaseRequest $record = null) use ($position): void {
                        if (! self::canSignPosition($position, $get, $record)) {
                            return;
                        }

                        $user = self::findUserForPosition(
                            $position,
                            $requestedById,
                            $record,
                            $company,
                            $division,
                        );
                        $dataUrl = $user?->getSignatureDataUrl();

                        if (! $dataUrl) {
                            Notification::make()
                                ->title('Tanda tangan profil belum tersedia')
                                ->body('Belum ada tanda tangan profil untuk posisi '.$position->getLabel().'. Silakan gambar manual di canvas atau unggah tanda tangan pada profil.')
                                ->warning()
                                ->send();

                            return;
                        }

                        $set($position->signatureField(), $dataUrl);

                        Notification::make()
                            ->title('Tanda tangan profil dimuat')
                            ->body('Tanda tangan '.$position->getLabel().' berhasil dimuat dari profil '.($user->name ?? $user->email).'.')
                            ->success()
                            ->send();
                    }),
                Action::make('clear_manual_'.$position->value)
                    ->label('Manual')
                    ->icon('heroicon-m-pencil-square')
                    ->tooltip('Tanda tangan manual pada canvas')
                    ->visible(fn (Get $get, ?PurchaseRequest $record = null): bool => self::canSignPosition($position, $get, $record))
                    ->disabled(fn (Get $get, ?PurchaseRequest $record = null): bool => ! self::canSignPosition($position, $get, $record))
                    ->modalHeading('Tanda Tangan Manual - '.$position->getLabel())
                    ->modalDescription('Silakan tanda tangan pada area canvas besar di bawah ini.')
                    ->modalWidth('2xl')
                    ->modalSubmitActionLabel('Simpan Tanda Tangan')
                    ->form([
                        SignaturePad::make('manual_signature')
                            ->hiddenLabel()
                            ->exportBackgroundColor('#fff')
                            ->undoable(false)
                            ->extraAttributes([
                                'class' => '[&_canvas]:!h-80',
                                'style' => 'touch-action: none; -ms-touch-action: none;',
                            ])
                            ->default(fn (Get $get) => $get($position->signatureField()))
                            ->required(),
                    ])
                    ->action(function (array $data, Set $set, Get $get, ?PurchaseRequest $record = null) use ($position): void {
                        if (! self::canSignPosition($position, $get, $record)) {
                            return;
                        }

                        $set($position->signatureField(), $data['manual_signature']);

                        Notification::make()
                            ->title('Tanda tangan manual disimpan')
                            ->body('Tanda tangan '.$position->getLabel().' berhasil disimpan.')
                            ->success()
                            ->send();
                    })
                    ->extraModalFooterActions([
                        Action::make('clear_signature_'.$position->value)
                            ->label('Kosongkan')
                            ->color('danger')
                            ->cancelParentActions()
                            ->action(function (Set $set) use ($position): void {
                                $set($position->signatureField(), null);

                                Notification::make()
                                    ->title('Canvas dikosongkan')
                                    ->body('Tanda tangan '.$position->getLabel().' berhasil dikosongkan.')
                                    ->info()
                                    ->send();
                            }),
                    ]),
            ]);
    }

    public static function signerName(
        SignaturePosition $position,
        mixed $requestedById,
        ?PurchaseRequest $record = null,
        ?string $company = null,
        ?string $division = null,
    ): string {
        if ($position === SignaturePosition::User) {
            $requesterId = $record?->requested_by ?? $requestedById;
            $requesterName = filled($requesterId)
                ? User::with('employee')->find($requesterId)?->name
                : null;

            return $requesterName
                ?? ($record === null ? Auth::user()?->name : null)
                ?? 'Nama belum tersedia';
        }

        $step = self::approvalStepFor($position, $record, $requestedById, $company, $division);

        return $step === null
            ? 'Nama belum tersedia'
            : PurchaseRequestDocumentSetting::signerNameForStep($step, $company) ?? 'Nama belum tersedia';
    }

    /**
     * @return array{stage: string, approver_type: string, position: ?string, division: ?string, company?: ?string, signer_name: ?string}|null
     */
    private static function approvalStepFor(
        SignaturePosition $position,
        ?PurchaseRequest $record = null,
        mixed $requestedById = null,
        ?string $company = null,
        ?string $division = null,
    ): ?array {
        if ($record?->exists) {
            return $record->approvalStep($position);
        }

        $requestedBy = $requestedById
            ? User::with('employee')->find($requestedById)
            : Auth::user();
        $company ??= $requestedBy?->company;
        $division ??= $requestedBy?->division;

        if (! $company || ! $division) {
            return null;
        }

        return PurchaseRequestDocumentSetting::approvalStepFor($company, $division, $position);
    }

    private static function signatureLabel(
        SignaturePosition $position,
        mixed $requestedById,
        ?PurchaseRequest $record,
        ?string $company,
        ?string $division,
    ): string {
        if ($position === SignaturePosition::User) {
            return $position->getLabel();
        }

        $step = self::approvalStepFor($position, $record, $requestedById, $company, $division);

        if (! filled($step['company'] ?? null)) {
            return $position->getLabel();
        }

        return implode('.', array_filter([
            $step['division'] ?? null,
            $step['position'] ?? null,
            $step['company'],
        ]));
    }

    private static function userMatchesPosition(
        ?User $user,
        SignaturePosition $position,
        ?PurchaseRequest $record = null,
        mixed $requestedById = null,
        ?string $company = null,
        ?string $division = null,
    ): bool {
        if ($user === null) {
            return false;
        }

        $step = self::approvalStepFor($position, $record, $requestedById, $company, $division);

        return $step !== null && PurchaseRequestDocumentSetting::stepMatchesUser(
            $step,
            $user,
            $company,
        );
    }

    /**
     * Find the user associated with the given signature position.
     */
    public static function findUserForPosition(
        SignaturePosition $position,
        mixed $requestedById = null,
        ?PurchaseRequest $record = null,
        ?string $company = null,
        ?string $division = null,
    ): ?User {
        $requester = $record?->requestedBy
            ?? ($requestedById && (int) $requestedById !== (int) Auth::id()
                ? User::with('employee')->find($requestedById)
                : Auth::user());
        $company = $record?->approval_flow === 'lba'
            ? 'lba'
            : ($record?->company ?? $company ?? $requester?->company);
        $division ??= $record?->division ?? $requester?->division;
        $step = self::approvalStepFor($position, $record, $requestedById, $company, $division);

        if ($position === SignaturePosition::User && filled($requestedById)) {
            $user = User::with('employee')->find($requestedById);

            if ($user && filled($user->signature_path)) {
                return $user;
            }
        }

        $authUser = Auth::user();
        if (self::userMatchesPosition($authUser, $position, $record, $requestedById, $company, $division)
            && filled($authUser->signature_path)) {
            return $authUser;
        }

        if ($position === SignaturePosition::User && filled($requestedById)) {
            return User::with('employee')->find($requestedById);
        }

        if ($step === null || $step['approver_type'] === 'requester') {
            return null;
        }

        $users = self::usersForApprovalStep($step, $company);
        $userWithSignature = (clone $users)
            ->whereNotNull('signature_path')
            ->orderBy('id')
            ->first();

        if ($userWithSignature !== null) {
            return $userWithSignature;
        }

        if (self::userMatchesPosition($authUser, $position, $record, $requestedById, $company, $division)) {
            return $authUser;
        }

        return $users->orderBy('id')->first();
    }

    /**
     * @param  array<string, mixed>  $step
     * @return Builder<User>
     */
    private static function usersForApprovalStep(array $step, ?string $company = null): Builder
    {
        $query = User::query()->with('employee');
        $expectedCompany = ($step['approver_type'] ?? null) === 'name'
            ? ($step['company'] ?? null)
            : ($step['company'] ?? $company);

        if (($step['approver_type'] ?? null) === 'name') {
            return $query->whereHas('employee', fn (Builder $employeeQuery): Builder => $employeeQuery
                ->where('name', 'like', ($step['signer_name'] ?? '').'%')
                ->when($expectedCompany !== null, fn (Builder $employeeQuery): Builder => $employeeQuery->where('company', $expectedCompany)));
        }

        if (($step['approver_type'] ?? null) === 'position') {
            return $query->whereHas('employee', fn (Builder $employeeQuery): Builder => $employeeQuery
                ->where('position', $step['position'] ?? null)
                ->when($step['division'] ?? null, fn (Builder $employeeQuery, string $division): Builder => $employeeQuery->where('division', $division))
                ->when($expectedCompany !== null, fn (Builder $employeeQuery): Builder => $employeeQuery->where('company', $expectedCompany)));
        }

        if (($step['approver_type'] ?? null) === 'division') {
            return $query->whereHas('employee', fn (Builder $employeeQuery): Builder => $employeeQuery
                ->where('division', $step['division'] ?? null)
                ->when($expectedCompany !== null, fn (Builder $employeeQuery): Builder => $employeeQuery->where('company', $expectedCompany)));
        }

        return $query->whereKey(null);
    }

    /**
     * Determine whether the current user can sign the given position.
     */
    public static function canSignPosition(SignaturePosition $position, Get $get, ?PurchaseRequest $record = null): bool
    {
        $user = Auth::user();
        $company = self::selectedCompany($record, $get);
        $hasCompanyPermission = $position === SignaturePosition::User
            ? $user?->canCreatePurchaseRequestsFor($company)
            : $user?->canSignPurchaseRequestsFor($company);

        if (! $hasCompanyPermission) {
            return false;
        }

        // 1. If already signed and persisted in the record, it cannot be changed.
        if (filled($record?->getAttribute($position->signatureField()))) {
            return false;
        }

        // 2. If record is rejected, signing is locked until resubmitted.
        if ($record !== null && $record->status === PurchaseRequestStatus::Rejected) {
            return false;
        }

        if ($record !== null && $record->exists) {
            if (! in_array($position, $record->signingPositions(), true)) {
                return false;
            }

            if ($position === SignaturePosition::User) {
                $firstApprovalPosition = $record->signingPositions()[1] ?? null;
                $firstApprovalStatus = $firstApprovalPosition === null
                    ? null
                    : PurchaseRequestStatus::forSignaturePosition($firstApprovalPosition);

                if ($firstApprovalStatus === null || $record->status !== $firstApprovalStatus) {
                    return false;
                }
            } elseif ($record->currentSignaturePosition() !== $position) {
                return false;
            }
        }

        // 3. On create page (record does not exist yet):
        // Only User position can be signed. Finance, Accounting SPV, Reviewer, Direktur cannot sign on create.
        if ($record === null || ! $record->exists) {
            if ($position !== SignaturePosition::User) {
                return false;
            }

            return $user !== null && (int) $get('requested_by') === (int) $user->id;
        }

        // 4. On existing record:
        // User signature cannot be signed/changed if already persisted.
        if ($position === SignaturePosition::User) {
            return blank($record->getAttribute($position->signatureField()))
                && $user !== null
                && (int) $record->requested_by === (int) $user->id;
        }

        // 5. For approval positions (Finance, Accounting SPV, Reviewer, Director):
        // Current user must match this position or be staff/admin.
        if (! self::userMatchesPosition($user, $position, $record) && ! $user?->isStaff()) {
            return false;
        }

        // 6. The previous position in sequence must have already signed.
        $positions = $record->signingPositions();
        $positionIndex = array_search($position, $positions, true);
        $previousPosition = $positionIndex === false || $positionIndex === 0
            ? null
            : $positions[$positionIndex - 1];

        return $previousPosition === null || filled($get($previousPosition->signatureField()) ?? $record->getAttribute($previousPosition->signatureField()));
    }

    /**
     * Get the helper text explaining the state of a signature pad.
     */
    private static function signatureHint(SignaturePosition $position, Get $get, ?PurchaseRequest $record = null): string
    {
        if (filled($record?->getAttribute($position->signatureField())) || filled($get($position->signatureField()))) {
            return 'Signed';
        }

        if ($record !== null && $record->status === PurchaseRequestStatus::Rejected) {
            return 'Permintaan ditolak - menunggu perbaikan pemohon.';
        }

        if ($record === null || ! $record->exists) {
            if ($position !== SignaturePosition::User) {
                $positions = self::signingPositionsFor($record, $get);
                $positionIndex = array_search($position, $positions, true);
                $previousPosition = $positionIndex === false || $positionIndex === 0
                    ? null
                    : $positions[$positionIndex - 1];

                return 'Waiting for the '.$previousPosition?->getLabel().' signature.';
            }

            if (! self::canSignPosition($position, $get, $record)) {
                return 'Akses dibatasi untuk '.$position->getLabel();
            }

            return 'Sign here.';
        }

        $user = Auth::user();
        $company = self::selectedCompany($record, $get);
        $hasCompanyPermission = $position === SignaturePosition::User
            ? $user?->canCreatePurchaseRequestsFor($company)
            : $user?->canSignPurchaseRequestsFor($company);

        if (! $hasCompanyPermission) {
            return 'Akses perusahaan dibatasi.';
        }

        if (! self::userMatchesPosition($user, $position, $record) && ! ($user?->isStaff() && $position === SignaturePosition::User)) {
            return 'Akses dibatasi untuk '.$position->getLabel();
        }

        $positions = $record->signingPositions();
        $positionIndex = array_search($position, $positions, true);
        $previousPosition = $positionIndex === false || $positionIndex === 0
            ? null
            : $positions[$positionIndex - 1];

        if ($previousPosition !== null && blank($get($previousPosition->signatureField()) ?? $record->getAttribute($previousPosition->signatureField()))) {
            return 'Waiting for the '.$previousPosition->getLabel().' signature.';
        }

        return 'Sign here.';
    }

    /**
     * Update the item total based on the unit price and quantity.
     */
    public static function updateItemTotal(Get $get, Set $set): void
    {
        $set('total_cost', PurchaseRequestItem::calculateTotalCost([
            'unit_price' => $get('unit_price'),
            'quantity' => $get('quantity'),
            'shipping_cost' => $get('shipping_cost'),
            'tax_amount' => $get('tax_amount'),
            'pph_amount' => $get('pph_amount'),
        ]));
    }

    /**
     * Combine the separate upload fields into the model's existing attachment list.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function mergeAttachmentUploadFields(array $data): array
    {
        $imageAttachments = self::normalizeAttachmentPaths($data['image_attachments'] ?? []);
        $pdfAttachments = self::normalizeAttachmentPaths($data['pdf_attachments'] ?? []);

        unset($data['image_attachments'], $data['pdf_attachments']);

        $data['attachments'] = array_values(array_unique([
            ...$imageAttachments,
            ...$pdfAttachments,
        ]));

        return $data;
    }

    /**
     * @param  array<int, string>  $extensions
     * @return array<int, string>
     */
    private static function attachmentPathsByExtensions(mixed $paths, array $extensions): array
    {
        $paths = is_array($paths) ? $paths : (is_string($paths) ? [$paths] : []);

        return array_values(array_filter(
            $paths,
            static fn (mixed $path): bool => is_string($path)
                && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $extensions, true),
        ));
    }

    /**
     * @return array<int, string>
     */
    private static function normalizeAttachmentPaths(mixed $paths): array
    {
        $paths = is_array($paths) ? $paths : (is_string($paths) ? [$paths] : []);

        return array_values(array_filter(
            $paths,
            static fn (mixed $path): bool => is_string($path) && filled($path),
        ));
    }

    /**
     * @param  array<int, string>  $extensions
     */
    private static function isAllowedAttachmentPath(
        string $file,
        ?PurchaseRequest $record,
        array $extensions,
    ): bool {
        return str_starts_with(
            $file,
            'purchase-request-attachments/'.($record?->requested_by ?? Auth::id()).'/',
        ) && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), $extensions, true);
    }

    /**
     * @return array<string, mixed>
     */
    private static function purchaseRequestSheetViewData(Get $get, ?PurchaseRequest $record): array
    {
        $company = self::selectedCompany($record, $get);
        $requestedById = is_numeric($get('requested_by')) ? (int) $get('requested_by') : null;
        $division = $record?->division ?? $get('division');
        $division = is_string($division) ? $division : null;
        $setting = self::currentDocumentSetting($requestedById, $company, $division);

        return [
            'company' => $company,
            'documentRows' => [
                [
                    'label' => 'Doc. Number',
                    'value' => filled($get('document_number'))
                        ? (string) $get('document_number')
                        : ($setting?->document_number ?? '-'),
                ],
                [
                    'label' => 'Rev. Number',
                    'value' => filled($get('revision_number'))
                        ? (string) $get('revision_number')
                        : ($setting?->revision_number ?? '-'),
                ],
                [
                    'label' => 'Issue Date',
                    'value' => filled($get('issue_date'))
                        ? (string) $get('issue_date')
                        : today()->toDateString(),
                ],
                [
                    'label' => 'Effective Date',
                    'value' => filled($get('effective_date'))
                        ? (string) $get('effective_date')
                        : ($setting?->effective_date?->toDateString() ?? '-'),
                ],
                [
                    'label' => 'Number',
                    'value' => filled($get('purchase_request_number'))
                        ? (string) $get('purchase_request_number')
                        : ($setting?->formatPurchaseRequestNumber() ?? 'Belum diatur'),
                ],
            ],
            'referenceOptions' => self::referenceOptions($company),
            'purchaseTypeOptions' => self::purchaseRequestTypeOptions($record, $get),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeItemReferences(array $data): array
    {
        foreach ($data['items'] ?? [] as $key => $item) {
            if (! is_array($item)) {
                continue;
            }

            $references = $item['reference'] ?? [];

            if (is_array($references)) {
                $data['items'][$key]['reference'] = self::normalizeReferenceState($references);
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function normalizeRelationshipItemReference(array $data): array
    {
        if (array_key_exists('reference', $data)) {
            $data['reference'] = self::normalizeReferenceState($data['reference']);
        }

        return $data;
    }

    private static function normalizeReferenceState(mixed $state): ?string
    {
        if (is_string($state)) {
            return $state;
        }

        if (! is_array($state)) {
            return null;
        }

        $references = array_values(array_filter(
            array_map(static fn (mixed $reference): string => is_string($reference) ? trim($reference) : '', $state),
            static fn (string $reference): bool => $reference !== '',
        ));

        return $references === [] ? null : implode(' — ', $references);
    }

    /**
     * @return array<int, array{key: string, type: string, label: string, record: Model}>
     */
    private static function referenceAttachmentRecords(mixed $company, mixed $items): array
    {
        if (! in_array($company, ['lbi', 'lba'], true) || ! is_array($items)) {
            return [];
        }

        $selectedByType = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $itemReferences = $item['reference'] ?? [];
            $itemReferences = is_array($itemReferences)
                ? $itemReferences
                : (is_string($itemReferences) ? explode(' — ', $itemReferences) : []);

            foreach ($itemReferences as $selectedReference) {
                if (! is_string($selectedReference) || ! str_contains($selectedReference, ':')) {
                    continue;
                }

                [$type, $id] = explode(':', $selectedReference, 2);

                if ($type === 'product-comparison') {
                    $type = 'commercial-bid-tabulation';
                }

                if (! in_array($type, ['ship-certificate', 'inspection-report', 'commercial-bid-tabulation', 'purchase-plan', 'petty-cash'], true)
                    || ! ctype_digit($id)
                    || (int) $id < 1) {
                    continue;
                }

                $selectedByType[$type][$selectedReference] = (int) $id;
            }
        }

        $recordsByType = [];

        if (isset($selectedByType['ship-certificate'])) {
            $recordsByType['ship-certificate'] = ShipCertificate::query()
                ->where('company', $company)
                ->whereIn('id', array_values($selectedByType['ship-certificate']))
                ->get()
                ->keyBy(fn (ShipCertificate $record): int => (int) $record->getKey());
        }

        if (isset($selectedByType['inspection-report'])) {
            $recordsByType['inspection-report'] = InspectionReport::query()
                ->whereIn('id', array_values($selectedByType['inspection-report']))
                ->get()
                ->keyBy(fn (InspectionReport $record): int => (int) $record->getKey());
        }

        if (isset($selectedByType['commercial-bid-tabulation'])) {
            $recordsByType['commercial-bid-tabulation'] = CommercialBidTabulation::query()
                ->where('company', $company)
                ->whereIn('id', array_values($selectedByType['commercial-bid-tabulation']))
                ->with('purchasePlanItem.purchasePlan')
                ->get()
                ->keyBy(fn (CommercialBidTabulation $record): int => (int) $record->getKey());
        }

        if (isset($selectedByType['purchase-plan'])) {
            $recordsByType['purchase-plan'] = PurchasePlan::query()
                ->where('company', $company)
                ->whereIn('id', array_values($selectedByType['purchase-plan']))
                ->with(['items', 'presidentDirectorSignedBy', 'rejectedBy'])
                ->get()
                ->keyBy(fn (PurchasePlan $record): int => (int) $record->getKey());
        }

        if (isset($selectedByType['petty-cash'])) {
            $recordsByType['petty-cash'] = PettyCash::query()
                ->whereIn('id', array_values($selectedByType['petty-cash']))
                ->get()
                ->keyBy(fn (PettyCash $record): int => (int) $record->getKey());
        }

        $attachments = [];

        foreach ($selectedByType as $type => $references) {
            foreach ($references as $key => $id) {
                $record = $recordsByType[$type]->get($id) ?? null;

                if (! $record instanceof Model) {
                    continue;
                }

                $attachments[] = [
                    'key' => $key,
                    'type' => $type,
                    'label' => self::referenceAttachmentLabel($type, $record, $key),
                    'record' => $record,
                ];
            }
        }

        return $attachments;
    }

    private static function referenceAttachmentLabel(string $type, Model $record, string $fallback): string
    {
        return match (true) {
            $type === 'ship-certificate' && $record instanceof ShipCertificate => 'Sertifikat Kapal — '.$record->ship_name.' — '.$record->ship_type,
            $type === 'inspection-report' && $record instanceof InspectionReport => 'Laporan Inspeksi — '.($record->inspection_number ?: '#'.$record->getKey()).' — '.($record->title ?: '-'),
            $type === 'commercial-bid-tabulation' && $record instanceof CommercialBidTabulation => 'Commercial Bid Tabulation — '.($record->title ?: '#'.$record->getKey()),
            $type === 'purchase-plan' && $record instanceof PurchasePlan => 'Purchase / Service Order — '.($record->order_number ?: '#'.$record->getKey()).' — '.($record->purchase_item_name ?: '-'),
            $type === 'petty-cash' && $record instanceof PettyCash => 'Kas Kecil — #'.($record->number ?: $record->getKey()).' — '.($record->description ?: '-'),
            default => $fallback,
        };
    }

    /**
     * @return array<string, string>
     */
    private static function referenceOptions(mixed $company): array
    {
        $options = [];

        if (! in_array($company, ['lbi', 'lba'], true)) {
            return $options;
        }

        ShipCertificate::query()
            ->where('company', $company)
            ->latest('id')
            ->get()
            ->each(function (ShipCertificate $certificate) use (&$options): void {
                $options['ship-certificate:'.$certificate->getKey()] = 'Sertifikat Kapal — '.$certificate->ship_name.' — '.$certificate->ship_type;
            });

        InspectionReport::query()
            ->latest('id')
            ->get()
            ->each(function (InspectionReport $report) use (&$options): void {
                $options['inspection-report:'.$report->getKey()] = 'Laporan Inspeksi — '.($report->inspection_number ?: '#'.$report->getKey()).' — '.($report->title ?: '-');
            });

        CommercialBidTabulation::query()
            ->where('company', $company)
            ->latest('id')
            ->get()
            ->each(function (CommercialBidTabulation $commercialBidTabulation) use (&$options): void {
                $options['commercial-bid-tabulation:'.$commercialBidTabulation->getKey()] = 'Commercial Bid Tabulation — '.($commercialBidTabulation->title ?: '#'.$commercialBidTabulation->getKey());
            });

        PurchasePlan::query()
            ->where('company', $company)
            ->latest('id')
            ->get()
            ->each(function (PurchasePlan $plan) use (&$options): void {
                $options['purchase-plan:'.$plan->getKey()] = 'Purchase / Service Order — '.($plan->order_number ?: '#'.$plan->getKey()).' — '.($plan->purchase_item_name ?: '-');
            });

        PettyCash::query()
            ->latest('id')
            ->get()
            ->each(function (PettyCash $pettyCash) use (&$options): void {
                $options['petty-cash:'.$pettyCash->getKey()] = 'Kas Kecil — #'.($pettyCash->number ?: $pettyCash->getKey()).' — '.($pettyCash->description ?: '-');
            });

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private static function purchaseRequestTypeOptions(?PurchaseRequest $record, Get $get): array
    {
        $requestedBy = $get('requested_by')
            ? User::find($get('requested_by'))
            : null;
        $company = self::selectedCompany($record, $get);
        $division = $record?->division
            ?? $get('division')
            ?? $requestedBy?->division
            ?? Auth::user()?->division;

        $options = $division
            ? PurchaseRequestType::optionsForDivision($division, $company)
            : [];

        if (empty($options)) {
            $options = PurchaseRequestType::optionsForDivision('default', $company);
        }

        if ($record?->purchase_tipe && ! isset($options[$record->purchase_tipe])) {
            $options[$record->purchase_tipe] = $record->purchase_tipe;
        }

        return $options;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function commercialBidTabulationData(mixed $company): array
    {
        if (! in_array($company, ['lbi', 'lba'], true)) {
            return [];
        }

        return CommercialBidTabulation::query()
            ->where('company', $company)
            ->with('purchasePlanItem.purchasePlan')
            ->latest('id')
            ->get()
            ->filter(fn (CommercialBidTabulation $commercialBidTabulation): bool => $commercialBidTabulation->isReadyForPurchaseRequest())
            ->mapWithKeys(function (CommercialBidTabulation $commercialBidTabulation): array {
                $state = self::purchaseRequestCommercialBidTabulationState($commercialBidTabulation);

                return $state === null ? [] : [$commercialBidTabulation->getKey() => $state];
            })
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function purchaseRequestCommercialBidTabulationState(CommercialBidTabulation $commercialBidTabulation): ?array
    {
        $selectedOffer = $commercialBidTabulation->selectedOffer();
        $purchasePlanItem = $commercialBidTabulation->purchasePlanItem;

        if ($selectedOffer === null || $purchasePlanItem === null) {
            return null;
        }

        $quantity = max(1, (int) ($purchasePlanItem->quantity ?? 1));
        $unitPrice = (float) $selectedOffer['unit_price'];
        $shippingCost = (float) ($selectedOffer['shipping_cost'] ?? 0);
        $taxAmount = (float) ($selectedOffer['tax_amount'] ?? 0);

        return [
            'item_required_name' => $purchasePlanItem->item_name,
            'supplier_name' => (string) $selectedOffer['supplier_name'],
            'unit' => $purchasePlanItem->unit,
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'shipping_cost' => $shippingCost,
            'tax_amount' => $taxAmount,
            'reference' => implode(' — ', array_filter([
                $commercialBidTabulation->title,
                filled($selectedOffer['quote_number'] ?? null) ? 'Quote '.$selectedOffer['quote_number'] : null,
            ])),
            'total_cost' => PurchaseRequestItem::calculateTotalCost([
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'shipping_cost' => $shippingCost,
                'tax_amount' => $taxAmount,
                'pph_amount' => 0,
            ]),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function commercialBidTabulationOptions(mixed $company): array
    {
        if (! in_array($company, ['lbi', 'lba'], true)) {
            return [];
        }

        return CommercialBidTabulation::query()
            ->where('company', $company)
            ->with('purchasePlanItem.purchasePlan')
            ->latest('id')
            ->get()
            ->filter(fn (CommercialBidTabulation $commercialBidTabulation): bool => $commercialBidTabulation->isReadyForPurchaseRequest())
            ->mapWithKeys(function (CommercialBidTabulation $commercialBidTabulation): array {
                $selectedOffer = $commercialBidTabulation->selectedOffer();
                $purchasePlanItem = $commercialBidTabulation->purchasePlanItem;

                if ($selectedOffer === null || $purchasePlanItem === null) {
                    return [];
                }

                $label = implode(' — ', array_filter([
                    $commercialBidTabulation->title,
                    $purchasePlanItem->item_name,
                    $selectedOffer['supplier_name'] ?? null,
                    filled($selectedOffer['quote_number'] ?? null) ? 'Quote '.$selectedOffer['quote_number'] : null,
                ]));

                return [$commercialBidTabulation->getKey() => $label];
            })
            ->all();
    }

    private static function fillItemFromCommercialBidTabulation(mixed $commercialBidTabulationId, Get $get, Set $set): void
    {
        if (! is_numeric($commercialBidTabulationId)) {
            return;
        }

        $company = $get('../../company');

        if (! in_array($company, ['lbi', 'lba'], true)) {
            return;
        }

        $commercialBidTabulation = CommercialBidTabulation::query()
            ->where('company', $company)
            ->with('purchasePlanItem.purchasePlan')
            ->find((int) $commercialBidTabulationId);

        if ($commercialBidTabulation === null || ! $commercialBidTabulation->isReadyForPurchaseRequest()) {
            return;
        }

        $state = self::purchaseRequestCommercialBidTabulationState($commercialBidTabulation);

        if ($state === null) {
            return;
        }

        $set('item_required_name', $state['item_required_name']);
        $set('supplier_name', $state['supplier_name']);
        $set('unit', $state['unit']);
        $set('unit_price', $state['unit_price']);
        $set('quantity', $state['quantity']);
        $set('shipping_cost', $state['shipping_cost']);
        $set('tax_amount', $state['tax_amount']);
        $set('reference', $state['reference']);
        $set('total_cost', PurchaseRequestItem::calculateTotalCost([
            'unit_price' => $state['unit_price'],
            'quantity' => $state['quantity'],
            'shipping_cost' => $state['shipping_cost'],
            'tax_amount' => $state['tax_amount'],
            'pph_amount' => $get('pph_amount'),
        ]));
    }

    public static function divisionLabels(): array
    {
        return [
            'finance' => 'Finance',
            'accounting' => 'Accounting',
            'hr' => 'HR',
            'ga' => 'GA',
            'it' => 'IT',
            'legal' => 'Legal',
            'marketing' => 'Marketing',
            'sales' => 'Sales',
            'secretary' => 'Secretary',
            'personal_assistant' => 'Personal Assistant',
            'logistic' => 'Logistic',
            'hse' => 'HSE',
            'operational' => 'Operational',
            'operational_fleet' => 'Operational Fleet',
            'crewing' => 'Crewing',
            'ops_crw' => 'Operations and Crewing',
            'procurement' => 'Procurement',
            'auditor' => 'Auditor',
            'technical' => 'Technical',
            'bod' => 'BOD',
        ];
    }

    private static function purchaseRequestDivisionOptions(?PurchaseRequest $record = null, mixed $requestedById = null): array
    {
        if ($record?->division) {
            $label = self::divisionLabels()[$record->division] ?? str($record->division)->upper()->value();

            return [$record->division => $label];
        }

        $user = $requestedById ? User::with('employee')->find($requestedById) : Auth::user();
        if (! $user) {
            return [];
        }

        $divisions = $user->allDivisions();
        $labels = self::divisionLabels();

        $options = [];
        foreach ($divisions as $div) {
            $options[$div] = $labels[$div] ?? str($div)->upper()->value();
        }

        return $options;
    }

    private static function defaultPurchaseRequestDivision(?PurchaseRequest $record = null, mixed $requestedById = null): ?string
    {
        if ($record?->division) {
            return $record->division;
        }

        $user = $requestedById ? User::with('employee')->find($requestedById) : Auth::user();

        return $user?->division ?? ($user?->allDivisions()[0] ?? null);
    }

    private static function currentDocumentSetting(?int $requestedById = null, ?string $company = null, ?string $division = null): ?PurchaseRequestDocumentSetting
    {
        $requestedBy = $requestedById ? User::find($requestedById) : null;
        $division ??= $requestedBy?->division ?? Auth::user()?->division;
        $company ??= self::defaultPurchaseRequestCompany($division)
            ?? $requestedBy?->company
            ?? Auth::user()?->company;

        if (! $division || ! $company) {
            return null;
        }

        return PurchaseRequestDocumentSetting::query()
            ->where('company', $company)
            ->where('division', $division)
            ->first();
    }

    /**
     * Get the signing sequence for the current form record or requester.
     *
     * @return array<int, SignaturePosition>
     */
    private static function signingPositionsFor(?PurchaseRequest $record, Get $get): array
    {
        if ($record?->exists) {
            return $record->signingPositions();
        }

        $requestedById = $record?->requested_by ?? $get('requested_by');
        $requester = $record?->requestedBy
            ?? ($requestedById && (int) $requestedById !== (int) Auth::id()
                ? User::with('employee')->find($requestedById)
                : Auth::user());
        $company = self::selectedCompany($record, $get);
        $division = $record?->division ?? $get('division') ?? $requester?->division ?? '';

        return PurchaseRequestDocumentSetting::signingPositionsFor($company, $division);
    }

    private static function previewPurchaseRequestNumber(?int $requestedById = null, ?string $company = null, ?string $division = null): ?string
    {
        return self::currentDocumentSetting($requestedById, $company, $division)?->formatPurchaseRequestNumber();
    }

    /**
     * @return array<string, string>
     */
    private static function purchaseRequestCompanyOptions(?string $division = null): array
    {
        $user = Auth::user();
        $targetDivision = $division ?? $user?->division;

        return collect([
            'lbi' => 'LBI - PT Lautan Berkah Internasional',
            'lba' => 'LBA - PT Lautan Berkah Amanah',
        ])
            ->filter(fn (string $label, string $company): bool => $user !== null
                && $user->canCreatePurchaseRequestsFor($company)
                && ($company !== 'lba' || ($targetDivision && PurchaseRequestDocumentSetting::signingPositionsFor('lba', (string) $targetDivision) !== [])))
            ->all();
    }

    private static function defaultPurchaseRequestCompany(?string $division = null): ?string
    {
        $companies = array_keys(self::purchaseRequestCompanyOptions($division));
        $userCompany = Auth::user()?->company;

        if (in_array($userCompany, $companies, true)) {
            return $userCompany;
        }

        return $companies[0] ?? null;
    }

    private static function selectedCompany(?PurchaseRequest $record, Get $get): string
    {
        if (in_array($record?->company, ['lbi', 'lba'], true)) {
            return $record->company;
        }

        $selectedCompany = $get('company');

        if (in_array($selectedCompany, ['lbi', 'lba'], true)) {
            return $selectedCompany;
        }

        return self::defaultPurchaseRequestCompany($get('division'))
            ?? Auth::user()?->company
            ?? 'lbi';
    }
}
