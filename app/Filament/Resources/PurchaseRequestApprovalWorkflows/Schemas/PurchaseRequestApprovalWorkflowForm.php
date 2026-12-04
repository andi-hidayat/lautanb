<?php

namespace App\Filament\Resources\PurchaseRequestApprovalWorkflows\Schemas;

use App\Models\PurchaseRequestDocumentSetting;
use App\Services\Approval\ApprovalRouteRegistry;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class PurchaseRequestApprovalWorkflowForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('company')
                    ->label('Company')
                    ->options([
                        'lbi' => 'LBI - PT Lautan Berkah Internasional',
                        'lba' => 'LBA - PT Lautan Berkah Amanah',
                    ])
                    ->default(fn (): ?string => auth()->user()?->company ?? 'lbi')
                    ->live()
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                        $set('approval_steps', ApprovalRouteRegistry::defaultStepsFor(
                            $state ?? 'lbi',
                            (string) $get('division'),
                        ));
                    })
                    ->required(),
                Select::make('division')
                    ->label('Division')
                    ->options(PurchaseRequestDocumentSetting::DIVISIONS)
                    ->live()
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                        $set('approval_steps', ApprovalRouteRegistry::defaultStepsFor(
                            (string) $get('company'),
                            (string) $state,
                        ));
                    })
                    ->required()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('company', $get('company')),
                    ),
                ApprovalWorkflowSchema::make(),
            ]);
    }
}
