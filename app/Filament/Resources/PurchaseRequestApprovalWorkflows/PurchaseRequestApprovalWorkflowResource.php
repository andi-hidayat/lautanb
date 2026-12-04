<?php

namespace App\Filament\Resources\PurchaseRequestApprovalWorkflows;

use App\Filament\Resources\PurchaseRequestApprovalWorkflows\Pages\CreatePurchaseRequestApprovalWorkflow;
use App\Filament\Resources\PurchaseRequestApprovalWorkflows\Pages\EditPurchaseRequestApprovalWorkflow;
use App\Filament\Resources\PurchaseRequestApprovalWorkflows\Pages\ListPurchaseRequestApprovalWorkflows;
use App\Filament\Resources\PurchaseRequestApprovalWorkflows\Schemas\PurchaseRequestApprovalWorkflowForm;
use App\Filament\Resources\PurchaseRequestApprovalWorkflows\Tables\PurchaseRequestApprovalWorkflowsTable;
use App\Models\PurchaseRequestApprovalWorkflow;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PurchaseRequestApprovalWorkflowResource extends Resource
{
    protected static ?string $model = PurchaseRequestApprovalWorkflow::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'PR Approval Workflow';

    protected static ?string $modelLabel = 'PR Approval Workflow';

    protected static ?string $pluralModelLabel = 'PR Approval Workflows';

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isStaff();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return auth()->user()?->company === 'lba' ? 'LBA' : 'LBI';
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function form(Schema $schema): Schema
    {
        return PurchaseRequestApprovalWorkflowForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PurchaseRequestApprovalWorkflowsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchaseRequestApprovalWorkflows::route('/'),
            'create' => CreatePurchaseRequestApprovalWorkflow::route('/create'),
            'edit' => EditPurchaseRequestApprovalWorkflow::route('/{record}/edit'),
        ];
    }
}
