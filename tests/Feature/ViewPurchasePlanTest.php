<?php

namespace Tests\Feature;

use App\Filament\Resources\PurchasePlans\Pages\ViewPurchasePlan;
use App\Filament\Resources\PurchasePlans\PurchasePlanResource;
use App\Models\Employee;
use App\Models\PurchasePlan;
use App\Models\PurchasePlanItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ViewPurchasePlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_president_director_can_sign_a_pending_plan(): void
    {
        $plan = PurchasePlan::factory()->create(['company' => 'lba']);
        $presidentDirector = $this->presidentDirector('Dewi Direktur');
        $signature = 'data:image/png;base64,c2lnbmF0dXJl';
        $this->actingAs($presidentDirector);

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->assertFormFieldVisible('signature', 'form')
            ->assertSee('Authorized')
            ->assertSeeHtml('dark:text-slate-400">Authorized</th>')
            ->assertSeeHtml('purchase-plan-signature-pad')
            ->assertSeeHtml('h-20')
            ->assertSeeInOrder(['Comment', 'Status Persetujuan', 'Signatures'])
            ->assertSeeHtml('<canvas')
            ->assertSee('Tempel Otomatis')
            ->assertSee('Manual')
            ->assertSee('Dewi Direktur')
            ->assertFormComponentActionEnabled('signature', 'use_profile_signature')
            ->assertFormComponentActionEnabled('signature', 'draw_manual')
            ->assertActionVisible('reject')
            ->set('data.signature', $signature)
            ->call('approve')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('purchase_plans', [
            'id' => $plan->id,
            'approval_status' => PurchasePlan::APPROVAL_STATUS_APPROVED,
            'president_director_signature' => $signature,
            'president_director_signed_by' => $presidentDirector->id,
        ]);
        $this->assertNotNull($plan->fresh()->president_director_signed_at);

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->assertSee('Disetujui')
            ->assertSee('Dewi Direktur')
            ->assertSee($signature)
            ->assertSeeHtml('mx-auto block h-16 max-w-48 object-contain')
            ->assertFormFieldHidden('signature', 'form')
            ->assertActionHidden('reject')
            ->assertActionHidden('edit');
        $this->assertFalse(PurchasePlanResource::canEdit($plan->fresh()));
    }

    public function test_a_president_director_can_apply_their_uploaded_profile_signature(): void
    {
        Storage::fake('local');

        $plan = PurchasePlan::factory()->create(['company' => 'lba']);
        $presidentDirector = $this->presidentDirector();
        $signaturePath = 'signatures/president-director.png';

        Storage::disk('local')->put(
            $signaturePath,
            UploadedFile::fake()->image('signature.png')->getContent(),
        );
        $presidentDirector->update(['signature_path' => $signaturePath]);
        $expectedSignature = $presidentDirector->getSignatureDataUrl();
        $this->actingAs($presidentDirector);

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->callFormComponentAction('signature', 'use_profile_signature')
            ->assertHasNoFormComponentActionErrors()
            ->assertSet('data.signature', $expectedSignature)
            ->call('approve')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('purchase_plans', [
            'id' => $plan->id,
            'approval_status' => PurchasePlan::APPROVAL_STATUS_APPROVED,
            'president_director_signature' => $expectedSignature,
            'president_director_signed_by' => $presidentDirector->id,
        ]);
    }

    public function test_a_president_director_can_draw_a_signature_in_the_manual_dialog(): void
    {
        $plan = PurchasePlan::factory()->create(['company' => 'lba']);
        $presidentDirector = $this->presidentDirector();
        $signature = 'data:image/png;base64,bWFudWFsLXNpZ25hdHVyZQ==';
        $this->actingAs($presidentDirector);

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->callFormComponentAction('signature', 'draw_manual', data: [
                'manual_signature' => $signature,
            ])
            ->assertHasNoFormComponentActionErrors()
            ->assertSet('data.signature', $signature)
            ->call('approve')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('purchase_plans', [
            'id' => $plan->id,
            'approval_status' => PurchasePlan::APPROVAL_STATUS_APPROVED,
            'president_director_signature' => $signature,
            'president_director_signed_by' => $presidentDirector->id,
        ]);
    }

    public function test_the_view_shows_all_images_before_pdf_attachments(): void
    {
        Storage::fake('local');

        $presidentDirector = $this->presidentDirector();
        $attachmentDirectory = 'purchase-plan-item-attachments/'.$presidentDirector->id;
        $legacyImagePath = $attachmentDirectory.'/kamera-lama.png';
        $imagePaths = [
            $attachmentDirectory.'/kamera-depan.png',
            $attachmentDirectory.'/kamera-belakang.png',
        ];
        $pdfPaths = [
            $attachmentDirectory.'/spesifikasi.pdf',
            $attachmentDirectory.'/manual.pdf',
        ];

        Storage::disk('local')->put(
            $legacyImagePath,
            UploadedFile::fake()->image('kamera-lama.png')->getContent(),
        );

        foreach ($imagePaths as $imagePath) {
            Storage::disk('local')->put(
                $imagePath,
                UploadedFile::fake()->image(basename($imagePath))->getContent(),
            );
        }

        foreach ($pdfPaths as $pdfPath) {
            Storage::disk('local')->put($pdfPath, UploadedFile::fake()->create('lampiran.pdf', 100, 'application/pdf')->getContent());
        }

        $plan = PurchasePlan::factory()
            ->has(PurchasePlanItem::factory()->state([
                'item_name' => 'Kamera CCTV',
                'attachment' => $legacyImagePath,
                'image_attachments' => $imagePaths,
                'pdf_attachments' => $pdfPaths,
            ]), 'items')
            ->create(['company' => 'lba']);

        $this->actingAs($presidentDirector);

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->assertSeeInOrder([
                'Order Items',
                'Lampiran Gambar',
                'Kamera CCTV',
                'kamera-lama.png',
                'kamera-depan.png',
                'kamera-belakang.png',
                'Lampiran Dokumen PDF',
                'spesifikasi.pdf',
                'manual.pdf',
            ])
            ->assertSee('Lihat PDF:')
            ->assertSee('Putar ke landscape')
            ->assertSee('Buka di tab baru')
            ->assertSee('<purchase-request-pdf-preview', escape: false)
            ->assertSee('data-action="rotate"', escape: false);
    }

    public function test_the_attachments_section_starts_collapsed_and_can_be_expanded(): void
    {
        Storage::fake('local');

        $presidentDirector = $this->presidentDirector();
        $attachmentPath = 'purchase-plan-item-attachments/'.$presidentDirector->id.'/manual.pdf';
        Storage::disk('local')->put(
            $attachmentPath,
            UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf')->getContent(),
        );

        $plan = PurchasePlan::factory()
            ->has(PurchasePlanItem::factory()->state([
                'item_name' => 'Manual Perangkat',
                'pdf_attachments' => [$attachmentPath],
            ]), 'items')
            ->create(['company' => 'lba']);
        $this->actingAs($presidentDirector);

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->assertSee('Lampiran')
            ->assertSeeHtml('fi-section-collapse-btn')
            ->assertSeeHtml('aria-expanded="false"');
    }

    public function test_a_president_director_can_reject_a_pending_plan_with_a_reason(): void
    {
        $plan = PurchasePlan::factory()->create();
        $presidentDirector = $this->presidentDirector();
        $this->actingAs($presidentDirector);

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->assertActionVisible('reject')
            ->callAction('reject', data: ['rejection_reason' => 'Harga perlu direvisi.'])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('purchase_plans', [
            'id' => $plan->id,
            'approval_status' => PurchasePlan::APPROVAL_STATUS_REJECTED,
            'rejection_reason' => 'Harga perlu direvisi.',
            'rejected_by' => $presidentDirector->id,
        ]);
        $this->assertNotNull($plan->fresh()->rejected_at);

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->assertSee('Ditolak')
            ->assertSee('Harga perlu direvisi.')
            ->assertFormFieldHidden('signature', 'form')
            ->assertActionHidden('reject')
            ->assertActionHidden('edit');
    }

    public function test_a_non_president_director_cannot_sign_or_reject_a_plan(): void
    {
        $plan = PurchasePlan::factory()->create();
        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'position' => 'staff',
        ]);
        $user = User::factory()->create(['employee_id' => $employee->id]);
        $this->actingAs($user);

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->assertFormFieldHidden('signature', 'form')
            ->assertActionHidden('reject');

        $this->assertFalse($plan->canBeSignedBy($user));
        $this->assertFalse($plan->canBeRejectedBy($user));
        $this->assertThrows(
            fn () => $plan->signByPresidentDirector($user, 'data:image/png;base64,c2lnbmF0dXJl'),
            AuthorizationException::class,
        );
        $this->assertThrows(
            fn () => $plan->rejectByPresidentDirector($user, 'Tidak disetujui.'),
            AuthorizationException::class,
        );
        $this->assertDatabaseHas('purchase_plans', [
            'id' => $plan->id,
            'approval_status' => PurchasePlan::APPROVAL_STATUS_PENDING,
        ]);
    }

    private function presidentDirector(string $name = 'Presiden Direktur'): User
    {
        $employee = Employee::factory()->create([
            'name' => $name,
            'company' => 'lbi',
            'position' => 'president_director',
        ]);

        return User::factory()->create([
            'employee_id' => $employee->id,
            'can_create_pr_lbi' => false,
            'can_sign_pr_lbi' => false,
        ]);
    }
}
