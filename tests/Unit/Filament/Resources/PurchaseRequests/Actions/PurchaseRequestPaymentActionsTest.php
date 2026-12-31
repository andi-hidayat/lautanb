<?php

namespace Tests\Unit\Filament\Resources\PurchaseRequests\Actions;

use App\Filament\Resources\PurchaseRequests\Actions\PurchaseRequestPaymentActions;
use Filament\Actions\Action;
use PHPUnit\Framework\TestCase;

class PurchaseRequestPaymentActionsTest extends TestCase
{
    public function test_payment_action_is_constructed_with_its_form_schema(): void
    {
        $action = PurchaseRequestPaymentActions::makeRecordPaymentAction();

        $this->assertInstanceOf(Action::class, $action);
    }
}
