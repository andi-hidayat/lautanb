<?php

namespace App\Models;

use App\Enums\SignaturePosition;
use App\Services\Approval\ApprovalRouteRegistry;
use App\Services\Approval\ApprovalStepNormalizer;
use App\Services\Approval\ApprovalStepResolver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'company',
    'division',
    'approval_steps',
])]
class PurchaseRequestApprovalWorkflow extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approval_steps' => 'array',
        ];
    }

    /**
     * @return array<int, array{stage: string, approver_type: string, position: ?string, division: ?string, company?: ?string, signer_name: ?string, legacy_stage?: string}>
     */
    public function approvalSteps(): array
    {
        $steps = $this->getAttribute('approval_steps');

        if (! is_array($steps) || $steps === []) {
            return ApprovalRouteRegistry::defaultStepsFor((string) $this->company, (string) $this->division);
        }

        return ApprovalStepNormalizer::normalize($steps, (string) $this->company);
    }

    /**
     * @return array<int, SignaturePosition>
     */
    public function signingPositions(): array
    {
        return ApprovalStepResolver::positionsFromSteps($this->approvalSteps());
    }

    /**
     * Get the configured employee name for an approval stage.
     */
    public function signerName(SignaturePosition $position): ?string
    {
        foreach ($this->approvalSteps() as $step) {
            if (($step['stage'] ?? null) === $position->value) {
                return ApprovalStepResolver::signerNameForStep($step, (string) $this->company);
            }
        }

        return null;
    }
}
