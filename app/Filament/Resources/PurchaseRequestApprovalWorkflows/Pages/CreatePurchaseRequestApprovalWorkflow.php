<?php

namespace App\Filament\Resources\PurchaseRequestApprovalWorkflows\Pages;

use App\Filament\Resources\PurchaseRequestApprovalWorkflows\PurchaseRequestApprovalWorkflowResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseRequestApprovalWorkflow extends CreateRecord
{
    protected static string $resource = PurchaseRequestApprovalWorkflowResource::class;

    protected static bool $canCreateAnother = false;
}
