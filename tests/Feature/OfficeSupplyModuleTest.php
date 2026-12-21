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
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class OfficeSupplyModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_an_item_redirects_to_the_list_before_a_new_item_is_entered(): void
    {
        $admin = User::factory()->admin()->create();
        $first = OfficeSupply::factory()->create([
            'name' => '003 M',
            'opening_stock' => 5,
        ]);
        $second = OfficeSupply::factory()->create([
            'name' => '003 C',
            'opening_stock' => 7,
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateOfficeSupply::class)
            ->set('data.items', [
                Str::uuid()->toString() => [
                    'office_supply_id' => $first->id,
                    'opening_stock' => 2,
                    'purchased_quantity' => 3,
                    'unit' => 'pcs',
                    'storage_location' => 'Main store',
                ],
                Str::uuid()->toString() => [
                    'office_supply_id' => $second->id,
                    'opening_stock' => 1,
                    'purchased_quantity' => 0,
                    'unit' => 'pcs',
                    'storage_location' => 'Main store',
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(OfficeSupplyResource::getUrl('index'));

        $this->assertDatabaseCount('office_supplies', 2);
        $this->assertSame(10, $first->fresh()->availableQuantity());
        $this->assertSame(8, $second->fresh()->availableQuantity());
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

        $component = Livewire::test(CreateOfficeSupplyIssue::class);
        $itemKey = array_key_first($component->instance()->data['items']);
        $this->assertSame($admin->name, $component->instance()->data['items'][$itemKey]['user_name']);

        $component->set('data.items', [
            Str::uuid()->toString() => [
                'office_supply_id' => $officeSupply->id,
                'quantity' => 4,
                    'reason' => 'Printer paper refill',
                    'location' => 'Jakarta office',
                    'company' => 'lbi',
                ],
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
            ->set('data.items', [
                Str::uuid()->toString() => [
                    'office_supply_id' => $officeSupply->id,
                    'quantity' => 9,
                    'reason' => 'Extra paper',
                    'location' => 'Jakarta office',
                    'company' => 'lbi',
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['items.0.quantity']);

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
            ->set('data.items', [
                Str::uuid()->toString() => [
                    'office_supply_id' => $officeSupply->id,
                    'quantity' => 2,
                    'location' => 'Jakarta office',
                    'notes' => 'For the meeting room',
                ],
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
        $this->assertSame($employee->name, $ownRequest->user_name);

        Livewire::test(ListOfficeSupplyRequests::class)
            ->assertCanSeeTableRecords([$ownRequest])
            ->assertCanNotSeeTableRecords([$otherRequest]);
    }

    public function test_staff_can_approve_requests_partially_and_in_bulk(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();
        $officeSupply = OfficeSupply::factory()->create([
            'opening_stock' => 20,
        ]);
        $partialRequest = OfficeSupplyRequest::factory()
            ->for($officeSupply)
            ->for($employee, 'requester')
            ->create(['quantity' => 5]);
        $bulkRequest = OfficeSupplyRequest::factory()
            ->for($officeSupply)
            ->for($employee, 'requester')
            ->create(['quantity' => 3]);
        $rejectedRequest = OfficeSupplyRequest::factory()
            ->for($officeSupply)
            ->for($employee, 'requester')
            ->create(['quantity' => 2]);

        $this->actingAs($admin);

        Livewire::test(ListOfficeSupplyRequests::class)
            ->callTableAction('approve', $partialRequest, data: ['approved_quantity' => 2])
            ->assertHasNoErrors()
            ->callTableBulkAction('approve_selected', [$bulkRequest])
            ->assertHasNoErrors()
            ->callTableBulkAction('reject_selected', [$rejectedRequest])
            ->assertHasNoErrors();

        $this->assertSame(2, $partialRequest->fresh()->approved_quantity);
        $this->assertSame(3, $bulkRequest->fresh()->approved_quantity);
        $this->assertSame(OfficeSupplyRequest::STATUS_REJECTED, $rejectedRequest->fresh()->status);
        $this->assertSame(15, $officeSupply->fresh()->availableQuantity());
        $this->assertDatabaseHas('office_supply_issues', [
            'office_supply_request_id' => $partialRequest->id,
            'quantity' => 2,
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

        $component = Livewire::test(EditOfficeSupply::class, ['record' => $officeSupply->getRouteKey()]);
        $itemKey = array_key_first($component->instance()->data['items']);

        $component->set("data.items.{$itemKey}.opening_stock", 2)
            ->set("data.items.{$itemKey}.purchased_quantity", 0)
            ->set("data.items.{$itemKey}.office_supply_id", $officeSupply->id)
            ->set("data.items.{$itemKey}.storage_location", $officeSupply->storage_location)
            ->set("data.items.{$itemKey}.unit", $officeSupply->unit)
            ->call('save')
            ->assertHasFormErrors(['items.0.opening_stock']);

        $this->assertSame(10, $officeSupply->fresh()->opening_stock);
    }

    public function test_new_supply_can_be_created_from_the_create_form(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $component = Livewire::test(CreateOfficeSupply::class);
        $itemKey = array_key_first($component->instance()->data['items']);

        $component->callFormComponentAction(
            "items.{$itemKey}.office_supply_id",
            'createOption',
            data: [
                'name' => 'Sticky notes',
            ],
        )
            ->assertHasNoActionErrors();

        $supply = OfficeSupply::query()->where('name', 'Sticky notes')->sole();

        $component->assertSchemaComponentStateSet("items.{$itemKey}.office_supply_id", $supply->getKey());

        $this->assertSame(0, $supply->availableQuantity());
    }

    public function test_new_supply_can_be_created_from_the_request_form_without_adding_stock(): void
    {
        $this->actingAs(User::factory()->create());

        $component = Livewire::test(CreateOfficeSupplyRequest::class);
        $itemKey = array_key_first($component->instance()->data['items']);

        $component->callFormComponentAction(
            "items.{$itemKey}.office_supply_id",
            'createOption',
            data: [
                'name' => 'Correction tape',
            ],
        )
            ->assertHasNoActionErrors();

        $supply = OfficeSupply::query()->where('name', 'Correction tape')->sole();

        $component->set("data.items.{$itemKey}.quantity", 4)
            ->set("data.items.{$itemKey}.location", 'Jakarta office')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(0, $supply->fresh()->availableQuantity());
        $this->assertDatabaseHas('office_supply_requests', [
            'office_supply_id' => $supply->id,
            'quantity' => 4,
        ]);
    }

    public function test_issue_form_only_accepts_supplies_from_the_database(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $component = Livewire::test(CreateOfficeSupplyIssue::class);
        $itemKey = array_key_first($component->instance()->data['items']);

        $component->assertFormComponentActionDoesNotExist("items.{$itemKey}.office_supply_id", 'createOption');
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
            ->callTableAction('approve', $request, data: ['approved_quantity' => 2])
            ->assertHasErrors(['record']);

        $request->refresh();

        $this->assertSame(OfficeSupplyRequest::STATUS_PENDING, $request->status);
        $this->assertSame(1, $officeSupply->fresh()->availableQuantity());
        $this->assertDatabaseMissing('office_supply_issues', [
            'office_supply_request_id' => $request->id,
        ]);
    }
}
