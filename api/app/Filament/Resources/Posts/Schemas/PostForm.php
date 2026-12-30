<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Models\Post;
use App\Services\VideoEmbed;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostForm
{
    private const IMAGES = ['image/jpeg', 'image/png', 'image/webp'];

    private const VIDEOS = ['video/mp4', 'video/webm'];

    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Informasi')->columns(2)->schema([
                TextInput::make('title')->label('Judul')->required()->maxLength(200)->columnSpanFull(),
                TextInput::make('slug')->label('Alamat (slug)')->maxLength(200)->alphaDash()
                    ->helperText('Kosongkan untuk dibuat otomatis dari judul.')->columnSpanFull(),
                Select::make('cosplayer_id')->label('Cosplayer')->relationship('cosplayer', 'name')
                    ->searchable()->preload()->required()
                    ->createOptionForm([TextInput::make('name')->label('Nama')->required()->maxLength(100)]),
                Select::make('category_id')->label('Kategori')->relationship('category', 'name')->preload()
                    ->createOptionForm([TextInput::make('name')->label('Nama')->required()->maxLength(100)]),
                TextInput::make('character')->label('Karakter')->maxLength(100),
                TextInput::make('series')->label('Seri (game atau anime)')->maxLength(100),
                TagsInput::make('tags')->label('Tag')
                    ->suggestions(fn (): array => Post::latest()->limit(50)->pluck('tags')->flatten()->filter()->unique()->take(10)->values()->all()),
                Select::make('status')->options(['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Arsip'])
                    ->default('draft')->required(),
                Textarea::make('description')->label('Deskripsi')->rows(3)->maxLength(2000)->columnSpanFull(),
            ]),
            Section::make('Sampul')->columns(2)->schema([
                self::image('thumbnail', 'Poster (tegak, 2:3)', 'posts/thumbnails')->required(),
                self::image('hero_image', 'Gambar lebar untuk halaman detail', 'posts/heroes'),
            ]),
            Section::make('Pratinjau foto dan video')->schema([
                FileUpload::make('bulk_media')->label('Unggah banyak file sekaligus')->multiple()->appendFiles()->reorderable()
                    ->disk('public')->visibility('public')->directory('posts/media')
                    ->acceptedFileTypes([...self::IMAGES, ...self::VIDEOS])->maxSize(61440)->maxParallelUploads(2)
                    ->helperText('File masuk ke daftar di bawah setelah disimpan.'),
                Repeater::make('media')->hiddenLabel()->relationship('media')->orderColumn('sort_order')
                    ->defaultItems(0)->addActionLabel('Tambah media')->columns(2)->collapsible()
                    ->schema([
                        Select::make('type')->label('Jenis')->options(['image' => 'Foto', 'video' => 'Video'])
                            ->default('image')->required()->live(),
                        TextInput::make('alt')->label('Keterangan')->maxLength(200),
                        FileUpload::make('path')->label('File')->disk('public')->visibility('public')
                            ->directory('posts/media')->acceptedFileTypes([...self::IMAGES, ...self::VIDEOS])
                            ->maxSize(61440)->requiredWithout('url'),
                        TextInput::make('url')->label('Atau tautan video, mp4, atau kode <iframe>')->maxLength(2000)->requiredWithout('path')
                            ->mutateStateForValidationUsing(self::videoUrl(...))
                            ->dehydrateStateUsing(self::videoUrl(...))
                            ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (VideoEmbed::normalize($value) === '') {
                                    $fail('Tautan video tidak dikenali. Tempel alamat embed https, file .mp4, atau kode <iframe>.');
                                }
                            }),
                        self::image('poster', 'Gambar sampul video', 'posts/posters')
                            ->visible(fn ($get): bool => $get('type') === 'video'),
                    ]),
            ]),
            Section::make('Unduhan')->columns(2)->schema([
                TextInput::make('photo_count')->label('Jumlah foto di set lengkap')->integer()->minValue(0)->default(0)->required(),
                TextInput::make('video_count')->label('Jumlah video')->integer()->minValue(0)->default(0)->required(),
                TextInput::make('file_size')->label('Ukuran file')->placeholder('1.2 GB')->maxLength(30),
                TextInput::make('unzip_password')->label('Password arsip')->maxLength(100),
                Repeater::make('downloadLinks')->label('Tautan unduhan')->relationship('downloadLinks')
                    ->defaultItems(0)->addActionLabel('Tambah tautan')->columns(2)->columnSpanFull()
                    ->schema([
                        Select::make('provider')->label('Layanan')->required()->distinct()->options([
                            'mediafire' => 'MediaFire', 'telegram' => 'Telegram', 'terabox' => 'TeraBox', 'gofile' => 'Gofile',
                        ]),
                        TextInput::make('url')->label('Tautan')->url()->startsWith(['https://'])->required()->maxLength(2000),
                    ]),
            ]),
        ]);
    }

    private static function videoUrl(?string $state): ?string
    {
        return filled($state) ? (VideoEmbed::normalize($state) ?: $state) : $state;
    }

    private static function image(string $name, string $label, string $directory): FileUpload
    {
        return FileUpload::make($name)->label($label)->image()->disk('public')->visibility('public')
            ->directory($directory)->acceptedFileTypes(self::IMAGES)->maxSize(10240);
    }
}
