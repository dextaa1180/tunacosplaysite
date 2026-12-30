<?php

namespace App\Filament\Resources\Cosplayers;

use App\Filament\Resources\Cosplayers\Pages\ManageCosplayers;
use App\Models\Cosplayer;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CosplayerResource extends Resource
{
    protected static ?string $model = Cosplayer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(100),
            FileUpload::make('avatar')->label('Foto profil')->image()->disk('public')->visibility('public')
                ->directory('cosplayers')->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120),
            Textarea::make('bio')->rows(3)->maxLength(1000),
            TextInput::make('social_url')->label('Tautan media sosial')->url()->startsWith(['https://']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                ImageColumn::make('avatar')->label('')->disk('public')->circular(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('posts_count')->label('Post')->counts('posts'),
            ])
            // Cosplayer yang masih punya post tidak bisa dihapus.
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (Cosplayer $record): bool => ! $record->posts()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCosplayers::route('/')];
    }
}
