<?php

namespace App\Filament\Resources\InspectionReports\Schemas;

use App\Actions\InspectionReports\GenerateInspectionReportNumber;
use App\Models\InspectionReport;
use App\Models\InspectionReportDocumentSetting;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\User;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Saade\FilamentAutograph\Forms\Components\SignaturePad;

class InspectionReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Placeholder::make('company_logo')
                    ->hiddenLabel()
                    ->content(function (Get $get): HtmlString {
                        $company = $get('company')
                            ?? Auth::user()?->employee?->company
                            ?? self::defaultInspectionReportCompany();
                        $companyNameSuffix = $company === 'lba' ? 'AMANAH' : 'INTERNASIONAL';
                        $companyName = 'PT LAUTAN BERKAH '.$companyNameSuffix;
                        $escapedCompanyName = e($companyName);
                        $escapedCompanyNameSuffix = e($companyNameSuffix);
                        $escapedLogoUrl = e(asset('images/company-logo.png'));

                        return new HtmlString('
                            <div style="display: flex; flex-direction: column; align-items: center; text-align: center; padding-top: 2px;">
                                <img src="'.$escapedLogoUrl.'" style="height: 80px; width: auto; max-width: 100%; object-fit: contain; margin-bottom: 8px;" alt="Logo '.$escapedCompanyName.'">
                                <span style="font-weight: 700; font-size: 13px; line-height: 1.25; letter-spacing: 0.05em; text-transform: uppercase;" class="text-gray-900 dark:text-white">PT LAUTAN BERKAH</span>
                                <span style="font-weight: 700; font-size: 13px; line-height: 1.25; letter-spacing: 0.05em; text-transform: uppercase;" class="text-gray-900 dark:text-white">'.$escapedCompanyNameSuffix.'</span>
                            </div>
                        ');
                    })
                    ->columnSpanFull(),

                Section::make()
                    ->columns()
                    ->columnStart(1)
                    ->components([
                        Select::make('document_report_type')
                            ->label('Tipe Laporan')
                            ->options([
                                'berita_acara' => 'Berita Acara',
                                'damage_report' => 'Laporan Kerusakan',
                                'add_stock' => 'Tambah Stok',
                            ])
                            ->columnSpanFull(),
                    ]),
                ToggleButtons::make('company')
                    ->label('Ajukan Sebagai Perusahaan:')
                    ->options(fn (): array => self::inspectionReportCompanyOptions())
                    ->default(fn (): ?string => self::defaultInspectionReportCompany())
                    ->required(fn (string $operation): bool => $operation === 'create'
                    && count(self::inspectionReportCompanyOptions()) > 1)
                    ->inline()
                    ->live()
                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
                    ->dehydratedWhenHidden()
                    ->icons([
                        'lbi' => 'heroicon-m-building-office',
                        'lba' => 'heroicon-m-building-office-2',
                    ])
                    ->colors([
                        'lbi' => 'info',
                        'lba' => 'success',
                    ])
                    ->disabled(fn (string $operation): bool => $operation !== 'create')
                    ->visible(fn (string $operation): bool => $operation === 'create'
                    && count(self::inspectionReportCompanyOptions()) > 1)
                    ->columnSpanFull()
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state, GenerateInspectionReportNumber $numberGenerator): void {
                        $company = $state ?? self::defaultInspectionReportCompany();
                        $division = $get('division');

                        if (! is_string($division) || ! array_key_exists($division, self::inspectionReportDivisionOptions($company))) {
                            $division = self::defaultInspectionReportDivision($company);
                            $set('division', $division);
                        }

                        $set('inspection_number', self::previewInspectionNumber(
                            $numberGenerator,
                            $company,
                            $division,
                        ));
                    }),

                ToggleButtons::make('division')
                    ->label('Ajukan Sebagai Divisi:')
                    ->options(fn (Get $get): array => self::inspectionReportDivisionOptions($get('company')))
                    ->default(fn (Get $get): ?string => self::defaultInspectionReportDivision($get('company')))
                    ->required(fn (string $operation, Get $get): bool => $operation === 'create'
                    && count(self::inspectionReportDivisionOptions($get('company'))) > 1)
                    ->inline()
                    ->live()
                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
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
                    ->disabled(fn (string $operation): bool => $operation !== 'create')
                    ->visible(fn (string $operation, Get $get): bool => $operation === 'create'
                    && count(self::inspectionReportDivisionOptions($get('company'))) > 1)
                    ->columnSpanFull()
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state, GenerateInspectionReportNumber $numberGenerator): void {
                        $set('inspection_number', self::previewInspectionNumber(
                            $numberGenerator,
                            $get('company'),
                            $state,
                        ));
                    }),

                Section::make()
                    ->columns(2)
                    ->columnStart(2)
                    ->components([

                        TextInput::make('issue_date')
                            ->label('Tanggal Terbit Laporan')
                            ->readOnly()
                            ->dehydrated()
                            ->default(fn (?InspectionReport $record = null): ?string => $record === null
                                ? now()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d H:i:s')
                                : null)
                            ->extraAttributes([
                                'wire:ignore' => true,
                            ])
                            ->extraInputAttributes([
                                'x-data' => "realtimeClock('data.issue_date')",
                            ]),

                        TextInput::make('inspection_number')
                            ->label(' Report Number')
                            ->disabled()
                            ->dehydrated()
                            ->prefix('Number')
                            ->placeholder(function (): string {
                                $employee = Auth::user()?->employee;

                                return blank($employee?->company)
                                    || blank($employee?->division)
                                    || blank($employee?->position)
                                    ? 'Perusahaan, divisi, atau jabatan belum disetel'
                                    : 'Pengaturan nomor belum tersedia';
                            })
                            ->default(function (Get $get, GenerateInspectionReportNumber $numberGenerator): ?string {
                                $creator = Auth::user();

                                return $creator instanceof User
                                    ? self::previewInspectionNumber(
                                        $numberGenerator,
                                        $get('company') ?? self::defaultInspectionReportCompany(),
                                        $get('division') ?? self::defaultInspectionReportDivision(),
                                        $creator,
                                    )
                                    : null;
                            }),
                    ]),

                TextInput::make('title')
                    ->label('Judul Laporan')
                    ->maxLength(255)
                    ->columnSpanFull(),

                Textarea::make('description')
                    ->label('Deskripsi')
                    ->maxLength(255)
                    ->rows(10)
                    ->columnSpanFull(),

                Section::make('Lampiran')
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->schema([
                        RichEditor::make('attachment')
                            ->label('Lampiran')
                            ->hiddenLabel()
                            ->columnSpanFull()
                            ->disableToolbarButtons([
                                // 'blockquote',
                                // 'strike',
                                // 'attachFiles',
                            ]),
                    ]),

                Section::make('Tanda Tangan')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        SignaturePad::make('creator_signature')
                            ->label('Pembuat')
                            ->default(fn (): ?string => Auth::user()?->getSignatureDataUrl())
                            ->exportBackgroundColor('#fff')
                            ->undoable(false)
                            ->required()
                            ->belowContent([
                                Placeholder::make('creator_name')
                                    ->hiddenLabel()
                                    ->content(fn (): string => Auth::user()?->name ?? '-')
                                    ->extraAttributes([
                                        'class' => 'text-center font-semibold text-gray-950 dark:text-white',
                                    ]),
                            ]),

                        SignaturePad::make('supervisor_signature')
                            ->label('Penandatangan (Atasan)')
                            ->default(null)
                            ->exportBackgroundColor('#fff')
                            ->undoable(false)
                            ->disabled()
                            ->belowContent([
                                Placeholder::make('supervisor_name')
                                    ->hiddenLabel()
                                    ->content('Atasan belum ditetapkan')
                                    ->extraAttributes([
                                        'class' => 'text-center font-semibold text-gray-950 dark:text-white',
                                    ]),
                            ]),
                    ]),

            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function inspectionReportCompanyOptions(): array
    {
        $employee = Auth::user()?->employee;

        if (! $employee || blank($employee->position)) {
            return [];
        }

        $configuredCompanies = InspectionReportDocumentSetting::query()
            ->where('position', $employee->position)
            ->whereIn('company', $employee->allCompanies())
            ->whereIn('division', $employee->allDivisions())
            ->distinct()
            ->pluck('company')
            ->all();

        return array_intersect_key([
            'lbi' => 'LBI - PT Lautan Berkah Internasional',
            'lba' => 'LBA - PT Lautan Berkah Amanah',
        ], array_flip($configuredCompanies));
    }

    /**
     * @return array<string, string>
     */
    private static function inspectionReportDivisionOptions(?string $company = null): array
    {
        $employee = Auth::user()?->employee;
        $company ??= $employee?->company;

        if (
            ! $employee
            || blank($employee->position)
            || blank($company)
            || ! $employee->belongsToCompany($company)
        ) {
            return [];
        }

        $configuredDivisions = InspectionReportDocumentSetting::query()
            ->where('company', $company)
            ->where('position', $employee->position)
            ->whereIn('division', $employee->allDivisions())
            ->distinct()
            ->pluck('division')
            ->all();

        return array_intersect_key(
            PurchaseRequestDocumentSetting::DIVISIONS,
            array_flip($configuredDivisions),
        );
    }

    private static function defaultInspectionReportCompany(): ?string
    {
        $employee = Auth::user()?->employee;
        $companies = array_keys(self::inspectionReportCompanyOptions());

        if (in_array($employee?->company, $companies, true)) {
            return $employee->company;
        }

        return $companies[0] ?? null;
    }

    private static function defaultInspectionReportDivision(?string $company = null): ?string
    {
        $employee = Auth::user()?->employee;
        $divisions = array_keys(self::inspectionReportDivisionOptions($company));

        if (in_array($employee?->division, $divisions, true)) {
            return $employee->division;
        }

        return $divisions[0] ?? null;
    }

    private static function previewInspectionNumber(
        GenerateInspectionReportNumber $numberGenerator,
        ?string $company = null,
        ?string $division = null,
        ?User $creator = null,
    ): ?string {
        $creator ??= Auth::user();

        return $creator instanceof User
            ? $numberGenerator->preview($creator, $company, $division)
            : null;
    }
}
