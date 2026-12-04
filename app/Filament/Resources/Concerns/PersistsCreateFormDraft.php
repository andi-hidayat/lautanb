<?php

namespace App\Filament\Resources\Concerns;

use Filament\Notifications\Notification;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;

trait PersistsCreateFormDraft
{
    public function saveCreateFormDraft(): void
    {
        $formState = $this->form->getRawState();
        $draft = [
            'form' => $this->withoutUploadedFiles($formState),
            'has_uploads' => $this->hasUploadedFiles($formState),
        ];

        session()->put($this->createFormDraftKey(), Crypt::encrypt($draft));
    }

    protected function restoreCreateFormDraft(): void
    {
        $encryptedDraft = session()->get($this->createFormDraftKey());

        if (! is_string($encryptedDraft)) {
            return;
        }

        try {
            $draft = Crypt::decrypt($encryptedDraft);
        } catch (DecryptException) {
            session()->forget($this->createFormDraftKey());

            return;
        }

        if (! is_array($draft['form'] ?? null)) {
            session()->forget($this->createFormDraftKey());

            return;
        }

        $this->form->fill($draft['form']);

        if ($draft['has_uploads'] ?? false) {
            Notification::make()
                ->title('Lampiran perlu diunggah ulang')
                ->body('Untuk keamanan browser, file lampiran tidak dapat dipulihkan setelah halaman dimuat ulang.')
                ->warning()
                ->send();
        }
    }

    protected function clearCreateFormDraft(): void
    {
        session()->forget($this->createFormDraftKey());
    }

    /**
     * @param  array<string|int, mixed>  $data
     * @return array<string|int, mixed>
     */
    private function withoutUploadedFiles(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array($key, ['attachment', 'attachments', 'image_attachments', 'pdf_attachments'], true)) {
                unset($data[$key]);

                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->withoutUploadedFiles($value);

                continue;
            }

            if (is_object($value) || is_resource($value)) {
                unset($data[$key]);
            }
        }

        return $data;
    }

    /**
     * @param  array<string|int, mixed>  $data
     */
    private function hasUploadedFiles(array $data): bool
    {
        foreach ($data as $key => $value) {
            if (
                in_array($key, ['attachment', 'attachments', 'image_attachments', 'pdf_attachments'], true)
                && filled($value)
            ) {
                return true;
            }

            if (is_array($value) && $this->hasUploadedFiles($value)) {
                return true;
            }
        }

        return false;
    }

    private function createFormDraftKey(): string
    {
        $userId = Auth::id();

        abort_unless($userId !== null, 403);

        return 'filament.create-form-drafts.'.$userId.'.'.static::class;
    }
}
