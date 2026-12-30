<?php

namespace App\Filament\Widgets\Monitoring;

use App\Services\Analytics;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TopContent extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Paling diminati, 30 hari terakhir')
            ->records(fn (): array => app(Analytics::class)->topContent())
            ->columns([
                TextColumn::make('title')->label('Judul')->wrap(),
                TextColumn::make('cosplayer')->label('Cosplayer'),
                TextColumn::make('views')->label('Dilihat'),
                TextColumn::make('downloads')->label('Unduhan'),
            ])
            ->emptyStateHeading('Belum ada data')
            ->paginated(false);
    }
}
