<?php

namespace App\Filament\Resources\Cosplayers\Pages;

use App\Filament\Resources\Cosplayers\CosplayerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCosplayers extends ManageRecords
{
    protected static string $resource = CosplayerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
