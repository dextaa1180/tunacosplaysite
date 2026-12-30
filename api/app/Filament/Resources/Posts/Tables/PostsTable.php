<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Models\Post;
use App\Services\TelegramSettings;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('thumbnail')->label('')->disk('public')->imageHeight(56),
                TextColumn::make('title')->label('Judul')->searchable()->wrap(),
                TextColumn::make('cosplayer.name')->label('Cosplayer')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Kategori')->toggleable(),
                TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => ['published' => 'success', 'draft' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('total_views')->label('Dilihat')->sortable(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Arsip']),
                SelectFilter::make('cosplayer')->relationship('cosplayer', 'name')->searchable()->preload(),
            ])
            ->recordActions([
                Action::make('view')->label('Lihat')->color('gray')
                    ->url(fn (Post $record): string => app(TelegramSettings::class)->get()['site_url']."/post/{$record->slug}", shouldOpenInNewTab: true)
                    ->visible(fn (Post $record): bool => $record->status === 'published'),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
