<?php

namespace App\Filament\Resources\Posts\Pages\Concerns;

/** Mengubah hasil "unggah banyak file sekaligus" menjadi baris media, sesuai urutan unggahan. */
trait AddsBulkMedia
{
    /** @var list<string> */
    private array $bulkMedia = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function pullBulkMedia(array $data): array
    {
        $this->bulkMedia = array_values($data['bulk_media'] ?? []);
        unset($data['bulk_media']);

        return $data;
    }

    protected function createBulkMedia(): void
    {
        $order = (int) $this->record->media()->max('sort_order');

        foreach ($this->bulkMedia as $path) {
            $isVideo = in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp4', 'webm'], true);
            $this->record->media()->create(['type' => $isVideo ? 'video' : 'image', 'path' => $path, 'sort_order' => ++$order]);
        }
    }
}
