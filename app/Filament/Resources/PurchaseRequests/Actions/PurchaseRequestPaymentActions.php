<?php

namespace App\Filament\Resources\PurchaseRequests\Actions;

use App\Actions\PurchaseRequests\RecordPurchaseRequestPayment;
use App\Enums\PurchaseRequestStatus;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestPayment;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class PurchaseRequestPaymentActions
{
    public static function makeViewProofAction(): Action
    {
        return Action::make('viewPaymentProof')
            ->label('Lihat Bukti')
            ->icon('heroicon-o-eye')
            ->modalHeading('Bukti pembayaran PERDA')
            ->modalWidth('7xl')
            ->modalContent(function (PurchaseRequest $record): View {
                $proofPath = $record->payment->proof_path;

                return view('filament.actions.purchase-request-payment-proof', [
                    'proofUrl' => $record->payment->proofUrl(),
                    'isImage' => in_array(strtolower(pathinfo($proofPath, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true),
                ]);
            })
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->visible(function (PurchaseRequest $record): bool {
                $user = Auth::user();

                return $record->payment !== null
                    && $user instanceof User
                    && ($user->isStaff() || $user->canAccessPurchaseRequestsFor((string) $record->company));
            });
    }

    public static function makeRecordPaymentAction(): Action
    {
        return Action::make('recordPayment')
            ->label('Catat Pembayaran')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->schema([
                Placeholder::make('amount')
                    ->label('Nilai pelunasan')
                    ->content(fn (PurchaseRequest $record): string => PurchaseRequest::formatRupiah((float) $record->total_cost)),
                DatePicker::make('paid_at')
                    ->label('Tanggal pembayaran')
                    ->default(now())
                    ->maxDate(now())
                    ->required(),
                Select::make('payment_method')
                    ->label('Metode pembayaran')
                    ->options(PurchaseRequestPayment::PAYMENT_METHODS)
                    ->required(),
                FileUpload::make('proof_path')
                    ->label('Bukti pembayaran')
                    ->helperText('Unggah bukti transfer atau pembayaran dalam format PDF, JPG, atau PNG. Maksimal 10 MB.')
                    ->disk('local')
                    ->visibility('private')
                    ->directory(fn (PurchaseRequest $record): string => 'purchase-request-payment-proofs/'.$record->getKey())
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                    ->maxSize(10240)
                    ->preventFilePathTampering()
                    ->required(),
            ])
            ->modalHeading('Catat Pembayaran PERDA')
            ->modalSubmitActionLabel('Simpan Pembayaran')
            ->disabled(fn (PurchaseRequest $record): bool => $record->total_cost === null || (float) $record->total_cost <= 0)
            ->tooltip(fn (PurchaseRequest $record): ?string => $record->total_cost === null || (float) $record->total_cost <= 0
                ? 'Total biaya PERDA harus lebih besar dari nol.'
                : null)
            ->visible(function (PurchaseRequest $record): bool {
                $user = Auth::user();

                return $record->status === PurchaseRequestStatus::Approved
                    && $user instanceof User
                    && ($user->isStaff() || $user->canAccessPurchaseRequestsFor((string) $record->company));
            })
            ->action(function (
                PurchaseRequest $record,
                array $data,
                RecordPurchaseRequestPayment $recorder,
            ): void {
                $user = Auth::user();

                if (! $user instanceof User) {
                    throw new AuthorizationException('Pengguna yang masuk diperlukan untuk mencatat pembayaran.');
                }

                $recorder->handle($record, $user, $data);

                Notification::make()
                    ->success()
                    ->title('Pembayaran PERDA berhasil dicatat.')
                    ->send();
            });
    }
}
