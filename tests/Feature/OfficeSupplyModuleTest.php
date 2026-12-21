<?php

namespace Tests\Feature;

use App\Filament\Resources\OfficeSupplies\OfficeSupplyResource;
use App\Filament\Resources\OfficeSupplies\Pages\CreateOfficeSupply;
use App\Filament\Resources\OfficeSupplies\Pages\EditOfficeSupply;
use App\Filament\Resources\OfficeSupplies\Pages\ListOfficeSupplies;
use App\Filament\Resources\OfficeSupplyIssues\Pages\CreateOfficeSupplyIssue;
use App\Filament\Resources\OfficeSupplyIssues\Pages\ListOfficeSupplyIssues;
use App\Filament\Resources\OfficeSupplyRequests\Pages\CreateOfficeSupplyRequest;
use App\Filament\Resources\OfficeSupplyRequests\Pages\ListOfficeSupplyRequests;
use App\Models\OfficeSupply;
use App\Models\OfficeSupplyIssue;
use App\Models\OfficeSupplyRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OfficeSupplyModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_an_item_redirects_to_the_list_before_a_new_item_is_entered(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(CreateOfficeSupply::class)
            ->fillForm([
                'name' => '003 M',
                'opening_stock' => 5,
                'purchased_quantity' => 0,
                'unit' => 'pcs',
                'storage_location' => 'Main store',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(OfficeSupplyResource::getUrl('index'));

        Livewire::test(CreateOfficeSupply::class)
            ->fillForm([
                'name' => '003 C',
                'opening_stock' => 7,
                'purchased_quantity' => 0,
                'unit' => 'pcs',
                'storage_location' => 'Main store',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseCount('office_supplies', 2);
        $this->assertDatabaseHas('office_supplies', ['name' => '003 M']);
        $this->assertDatabaseHas('office_supplies', ['name' => '003 C']);
    }

    public function test_stock_table_calculates_usage_and_remaining_stock(): void
    {
        $admin = User::factory()->admin()->create();
        $officeSupply = OfficeSupply::factory()->create([
            'opening_stock' => 15,
            'purchased_quantity' => 5,
        ]);
        $unusedSupply = OfficeSupply::factory()->create([
            'name' => 'Ballpoint pen',
            'opening_stock' => 8,
        ]);
        OfficeSupplyIssue::factory()->for($officeSupply)->create([
            'quantity' => 3,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListOfficeSupplies::class)
            ->assertCanSeeTableRecords([$officeSupply, $unusedSupply])
            ->assertTableColumnStateSet('issues_sum_quantity', 3, $officeSupply)
            ->assertTableColumnStateSet('remaining_stock', 17, $officeSupply)
            ->assertTableColumnStateSet('issues_sum_quantity', 0, $unusedSupply)
            ->assertTableColumnStateSet('remaining_stock', 8, $unusedSupply);
    }

    public function test_an_issue_deducts_stock_and_cannot_exceed_the_available_quantity(): void
    {
        $admin = User::factory()->admin()->create();
        $officeSupply = OfficeSupply::factory()->create([
            'opening_stock' => 10,
            'purchased_quantity' => 2,
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateOfficeSupplyIssue::class)
            ->fillForm([
                'office_supply_id' => $officeSupply->id,
                'quantity' => 4,
                'reason' => 'Printer paper refill',
                'user_name' => 'Ayu',
                'location' => 'Jakarta office',
                'company' => 'lbi',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(8, $officeSupply->fresh()->availableQuantity());
        $issue = OfficeSupplyIssue::query()->sole();
        $this->assertDatabaseHas('office_supply_issues', [
            'office_supply_id' => $officeSupply->id,
            'quantity' => 4,
            'reason' => 'Printer paper refill',
        ]);

        Livewire::test(ListOfficeSupplyIssues::class)
            ->assertCanSeeTableRecords([$issue])
            ->assertTableColumnStateSet('quantity', 4, $issue);

        Livewire::test(CreateOfficeSupplyIssue::class)
            ->fillForm([
                'office_supply_id' => $officeSupply->id,
                'quantity' => 9,
                'reason' => 'Extra paper',
                'user_name' => 'Ayu',
                'location' => 'Jakarta office',
                'company' => 'lbi',
            ])
            ->call('create')
            ->assertHasFormErrors(['quantity']);

        $this->assertDatabaseCount('office_supply_issues', 1);
        $this->assertSame(8, $officeSupply->fresh()->availableQuantity());
    }

    public function test_an_employee_can_submit_a_request_and_only_sees_their_own_requests(): void
    {
        $employee = User::factory()->create();
        $otherEmployee = User::factory()->create();
        $officeSupply = OfficeSupply::factory()->create();

        $this->actingAs($employee);

        Livewire::test(CreateOfficeSupplyRequest::class)
            ->fillForm([
                'office_supply_id' => $officeSupply->id,
                'quantity' => 2,
                'location' => 'Jakarta office',
                'notes' => 'For the meeting room',
                'requested_by' => $otherEmployee->id,
                'status' => OfficeSupplyRequest::STATUS_APPROVED,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $ownRequest = OfficeSupplyRequest::query()->sole();
        $otherRequest = OfficeSupplyRequest::factory()
            ->for($officeSupply)
            ->for($otherEmployee, 'requester')
            ->create();

        $this->assertSame($employee->id, $ownRequest->requested_by);
        $this->assertSame(OfficeSupplyRequest::STATUS_PENDING, $ownRequest->status);

        Livewire::test(ListOfficeSupplyRequests::class)
            ->assertCanSeeTableRecords([$ownRequest])
            ->assertCanNotSeeTableRecords([$otherRequest]);
    }

    public function test_staff_approval_deducts_stock_and_rejection_does_not(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();
        $officeSupply = OfficeSupply::factory()->create([
            'opening_stock' => 10,
        ]);
        $approvedRequest = OfficeSupplyRequest::factory()
            ->for($officeSupply)
            ->for($employee, 'requester')
            ->create(['quantity' => 3]);
        $rejectedRequest = OfficeSupplyRequest::factory()
            ->for($officeSupply)
            ->for($employee, 'requester')
            ->create(['quantity' => 2]);

        $this->actingAs($admin);

        Livewire::test(ListOfficeSupplyRequests::class)
            ->callTableAction('approve', $approvedRequest)
            ->assertHasNoErrors()
            ->callTableAction('reject', $rejectedRequest)
            ->assertHasNoErrors();

        $approvedRequest->refresh();
        $rejectedRequest->refresh();

        $this->assertSame(OfficeSupplyRequest::STATUS_APPROVED, $approvedRequest->status);
        $this->assertSame(OfficeSupplyRequest::STATUS_REJECTED, $rejectedRequest->status);
        $this->assertSame(7, $officeSupply->fresh()->availableQuantity());
        $this->assertDatabaseHas('office_supply_issues', [
            'office_supply_request_id' => $approvedRequest->id,
            'quantity' => 3,
        ]);
        $this->assertDatabaseMissing('office_supply_issues', [
            'office_supply_request_id' => $rejectedRequest->id,
        ]);
    }

    public function test_stock_cannot_be_edited_below_the_quantity_already_used(): void
    {
        $admin = User::factory()->admin()->create();
        $officeSupply = OfficeSupply::factory()->create([
            'opening_stock' => 10,
        ]);
        OfficeSupplyIssue::factory()->for($officeSupply)->create([
            'quantity' => 4,
        ]);

        $this->actingAs($admin);

        Livewire::test(EditOfficeSupply::class, ['record' => $officeSupply->getRouteKey()])
            ->fillForm([
                'opening_stock' => 2,
                'purchased_quantity' => 0,
            ])
            ->call('save')
            ->assertHasFormErrors(['opening_stock']);

        $this->assertSame(10, $officeSupply->fresh()->opening_stock);
    }

    public function test_an_employee_cannot_access_inventory_management(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ListOfficeSupplies::class)
            ->assertForbidden();

        Livewire::test(CreateOfficeSupplyIssue::class)
            ->assertForbidden();
    }

    public function test_a_request_with_insufficient_stock_remains_pending_when_approval_fails(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();
        $officeSupply = OfficeSupply::factory()->create([
            'opening_stock' => 1,
        ]);
        $request = OfficeSupplyRequest::factory()
            ->for($officeSupply)
            ->for($employee, 'requester')
            ->create(['quantity' => 2]);

        $this->actingAs($admin);

        Livewire::test(ListOfficeSupplyRequests::class)
            ->callTableAction('approve', $request)
            ->assertHasErrors(['record']);

        $request->refresh();

        $this->assertSame(OfficeSupplyRequest::STATUS_PENDING, $request->status);
        $this->assertSame(1, $officeSupply->fresh()->availableQuantity());
        $this->assertDatabaseMissing('office_supply_issues', [
            'office_supply_request_id' => $request->id,
        ]);
    }
}
