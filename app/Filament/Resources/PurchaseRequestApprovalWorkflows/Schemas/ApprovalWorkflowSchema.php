<?php

namespace App\Filament\Resources\PurchaseRequestApprovalWorkflows\Schemas;

use App\Enums\SignaturePosition;
use App\Models\Employee;
use App\Models\PurchaseRequestDocumentSetting;
use App\Rules\ValidApprovalSteps;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;

class ApprovalWorkflowSchema
{
    public static function make(string $name = 'approval_steps'): Repeater
    {
        return Repeater::make($name)
            ->label('Approval Workflow')
            ->default(fn (Get $get): array => PurchaseRequestDocumentSetting::defaultApprovalStepsFor(
                (string) $get('company'),
                (string) $get('division'),
            ))
            ->minItems(2)
            ->reorderable()
            ->rules([
                new ValidApprovalSteps,
            ])
            ->schema(self::stepSchema())
            ->columnSpanFull()
            ->required();
    }

    /**
     * @return array<int, mixed>
     */
    public static function stepSchema(): array
    {
        return [
            Select::make('stage')
                ->label('Approval Stage')
                ->options(SignaturePosition::options())
                ->required(),
            Select::make('approver_type')
                ->label('Approver Rule')
                ->options([
                    'requester' => 'Request creator',
                    'position' => 'Employee position',
                    'division' => 'Employee division (any position)',
                    'name' => 'Employee name',
                ])
                ->live()
                ->required(),
            Select::make('position')
                ->label('Employee Position')
                ->options(fn (): array => Employee::query()
                    ->whereNotNull('position')
                    ->distinct()
                    ->orderBy('position')
                    ->pluck('position', 'position')
                    ->all())
                ->visible(fn (Get $get): bool => $get('approver_type') === 'position')
                ->required(fn (Get $get): bool => $get('approver_type') === 'position'),
            Select::make('company')
                ->label('Employee Company')
                ->options([
                    'lbi' => 'LBI',
                    'lba' => 'LBA',
                ])
                ->default(fn (): ?string => auth()->user()?->company ?? 'lbi')
                ->visible(fn (Get $get): bool => in_array($get('approver_type'), ['position', 'division'], true))
                ->required(fn (Get $get): bool => in_array($get('approver_type'), ['position', 'division'], true)),
            Select::make('division')
                ->label('Employee Division')
                ->options(PurchaseRequestDocumentSetting::DIVISIONS)
                ->visible(fn (Get $get): bool => in_array($get('approver_type'), ['position', 'division'], true))
                ->required(fn (Get $get): bool => $get('approver_type') === 'division'),
            TextInput::make('signer_name')
                ->label('Employee Name')
                ->visible(fn (Get $get): bool => $get('approver_type') === 'name')
                ->required(fn (Get $get): bool => $get('approver_type') === 'name')
                ->maxLength(255),
        ];
    }
}
