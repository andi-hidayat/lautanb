<?php

namespace App\Filament\Resources\PurchaseRequestApprovalWorkflows\Pages;

use App\Filament\Resources\PurchaseRequestApprovalWorkflows\PurchaseRequestApprovalWorkflowResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPurchaseRequestApprovalWorkflows extends ListRecords
{
    protected static string $resource = PurchaseRequestApprovalWorkflowResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
