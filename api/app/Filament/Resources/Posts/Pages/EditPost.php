<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\Pages\Concerns\AddsBulkMedia;
use App\Filament\Resources\Posts\PostResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    use AddsBulkMedia;

    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->pullBulkMedia($data);
    }

    protected function afterSave(): void
    {
        $this->createBulkMedia();

        // Muat ulang form: jalur file bisa berubah (WebP) dan media baru harus muncul di daftar.
        $this->record->refresh();
        $this->fillForm();
    }
}
