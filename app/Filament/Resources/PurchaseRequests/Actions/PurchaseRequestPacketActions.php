<?php

namespace App\Filament\Resources\PurchaseRequests\Actions;

use App\Actions\PurchaseRequests\GeneratePurchaseRequestPacket;
use App\Models\PurchaseRequest;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class PurchaseRequestPacketActions
{
    public static function makeDownloadAction(): Action
    {
        return Action::make('downloadPacket')
            ->label('Unduh PDF')
            ->icon('heroicon-o-document-arrow-down')
            ->url(fn (PurchaseRequest $record): string => route('purchase-requests.packet', $record))
            ->visible(fn (PurchaseRequest $record): bool => $record->isFullyApprovedByPresidentDirector()
                && is_string($record->packet_pdf_path)
                && Storage::disk('local')->exists($record->packet_pdf_path));
    }

    public static function makeGenerateAction(): Action
    {
        return Action::make('generatePacket')
            ->label('Buat Ulang PDF')
            ->icon('heroicon-o-arrow-path')
            ->visible(fn (PurchaseRequest $record): bool => $record->isFullyApprovedByPresidentDirector())
            ->action(function (PurchaseRequest $record, GeneratePurchaseRequestPacket $generator): void {
                $generator->handle($record, force: true);

                Notification::make()
                    ->title('PDF Berhasil Dibuat Ulang')
                    ->body('Dokumen permintaan pembelian terbaru siap diunduh.')
                    ->success()
                    ->send();
            });
    }
}
