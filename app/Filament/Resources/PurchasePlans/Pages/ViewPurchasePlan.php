<?php

namespace App\Filament\Resources\PurchasePlans\Pages;

use App\Filament\Resources\PurchasePlans\PurchasePlanResource;
use App\Models\PurchasePlan;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Saade\FilamentAutograph\Forms\Components\SignaturePad;

class ViewPurchasePlan extends ViewRecord
{
    protected static string $resource = PurchasePlanResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->fillForm();
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->model($this->getRecord())
            ->operation('view')
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        $record = $this->getRecord();

        return $schema->components([
            Form::make([
                Section::make('Signatures')
                    ->schema([
                        SignaturePad::make('signature')
                            ->label('Authorized')
                            ->exportBackgroundColor('#fff')
                            ->undoable(false)
                            ->live()
                            ->required()
                            ->extraFieldWrapperAttributes([
                                'class' => 'purchase-plan-signature-pad signature-pad-centered rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900',
                            ])
                            ->belowContent([
                                Placeholder::make('authorized_signer_name')
                                    ->hiddenLabel()
                                    ->content(fn (): string => Auth::user()?->name ?? 'Authorized')
                                    ->extraAttributes([
                                        'class' => 'signature-pad-signer-name font-semibold text-gray-950 dark:text-white',
                                    ]),
                                Action::make('use_profile_signature')
                                    ->label('Tempel Otomatis')
                                    ->icon('heroicon-m-pencil-square')
                                    ->tooltip('Gunakan tanda tangan yang diunggah di profil pengguna.')
                                    ->action(function (Set $set): void {
                                        $user = Auth::user();

                                        if (! $user instanceof User) {
                                            throw new AuthorizationException('Pengguna harus masuk untuk menggunakan tanda tangan profil.');
                                        }

                                        $signature = $user->getSignatureDataUrl();

                                        if (! $signature) {
                                            Notification::make()
                                                ->title('Tanda tangan profil belum tersedia')
                                                ->body('Unggah tanda tangan pada profil pengguna atau gambar langsung di kanvas.')
                                                ->warning()
                                                ->send();

                                            return;
                                        }

                                        $set('signature', $signature);

                                        Notification::make()
                                            ->title('Tanda tangan profil dimuat')
                                            ->body('Tanda tangan dari profil '.$user->name.' berhasil ditempel.')
                                            ->success()
                                            ->send();
                                    }),
                                Action::make('draw_manual')
                                    ->label('Manual')
                                    ->icon('heroicon-m-pencil-square')
                                    ->tooltip('Gambar tanda tangan pada kanvas.')
                                    ->modalHeading('Tanda Tangan Manual')
                                    ->modalDescription('Gambar tanda tangan pada area kanvas, lalu simpan.')
                                    ->modalWidth('2xl')
                                    ->modalSubmitActionLabel('Simpan Tanda Tangan')
                                    ->form([
                                        SignaturePad::make('manual_signature')
                                            ->hiddenLabel()
                                            ->exportBackgroundColor('#fff')
                                            ->undoable(false)
                                            ->default(fn (Get $get): mixed => $get('signature'))
                                            ->required()
                                            ->extraFieldWrapperAttributes([
                                                'class' => 'purchase-plan-manual-signature-pad',
                                            ]),
                                    ])
                                    ->action(function (array $data, Set $set): void {
                                        $signature = $data['manual_signature'] ?? null;

                                        if (! is_string($signature) || blank($signature)) {
                                            throw ValidationException::withMessages([
                                                'data.manual_signature' => 'Tanda tangan wajib diisi.',
                                            ]);
                                        }

                                        $set('signature', $signature);
                                    }),
                            ]),
                    ])
                    ->columnSpanFull(),
            ])
                ->visible(fn (): bool => $record->canBeSignedBy(Auth::user()))
                ->livewireSubmitHandler('approve')
                ->footer([
                    Actions::make([
                        Action::make('approve')
                            ->label('Tanda Tangan & Setujui')
                            ->icon('heroicon-o-check-circle')
                            ->color('success')
                            ->visible(fn (): bool => $record->canBeSignedBy(Auth::user()))
                            ->action(fn () => $this->approve()),
                    ])
                        ->alignment('end'),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getInfolistContentComponent(),
            $this->getFormContentComponent(),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    public function approve(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new AuthorizationException('Pengguna harus masuk untuk menandatangani Order Plan.');
        }

        $record = $this->getRecord();

        if (! $record->canBeSignedBy($user)) {
            throw new AuthorizationException('Anda tidak dapat menandatangani Order Plan ini.');
        }

        $signature = $this->data['signature'] ?? null;

        if (! is_string($signature) || blank($signature)) {
            throw ValidationException::withMessages([
                'data.signature' => 'Tanda tangan wajib diisi sebelum menyetujui Order Plan.',
            ]);
        }

        $record->signByPresidentDirector($user, $signature);

        Notification::make()
            ->title('Order Plan Berhasil Disetujui')
            ->body('Order Plan '.$record->order_number.' telah ditandatangani Presiden Direktur.')
            ->success()
            ->send();

        $this->refreshFormData(['signature']);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadPdf')
                ->label('Unduh PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->url(fn (PurchasePlan $record): string => route('purchase-plans.pdf', $record)),
            Action::make('reject')
                ->label('Tolak Order Plan')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (PurchasePlan $record): bool => $record->canBeRejectedBy(Auth::user()))
                ->modalHeading(fn (PurchasePlan $record): string => 'Tolak Order Plan - '.$record->order_number)
                ->modalDescription('Berikan alasan penolakan agar pemohon mengetahui tindak lanjut yang diperlukan.')
                ->modalSubmitActionLabel('Tolak Order Plan')
                ->form([
                    Textarea::make('rejection_reason')
                        ->label('Alasan Penolakan')
                        ->rows(4)
                        ->required(),
                ])
                ->action(function (array $data, PurchasePlan $record): void {
                    $user = Auth::user();

                    if (! $user instanceof User) {
                        throw new AuthorizationException('Pengguna harus masuk untuk menolak Order Plan.');
                    }

                    $record->rejectByPresidentDirector($user, $data['rejection_reason']);

                    Notification::make()
                        ->title('Order Plan Ditolak')
                        ->body('Order Plan '.$record->order_number.' telah ditolak.')
                        ->warning()
                        ->send();
                }),
            EditAction::make()
                ->color('danger')
                ->visible(fn (PurchasePlan $record): bool => $record->approval_status === PurchasePlan::APPROVAL_STATUS_PENDING),

            Action::make('back')
                ->label('Back')
                ->url(PurchasePlanResource::getUrl('index')),
        ];
    }
}
