<?php

namespace App\Filament\Pages;

use App\Services\TelegramSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * @property-read Schema $form
 */
class TelegramConnection extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?string $navigationLabel = 'Koneksi Telegram';

    protected static ?string $title = 'Koneksi Telegram';

    protected static ?int $navigationSort = 11;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill($this->formState());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Bot')->schema([
                Repeater::make('bots')->hiddenLabel()->columns(2)->defaultItems(0)->addActionLabel('Tambah bot')->live()->schema([
                    Hidden::make('id')->default(fn (): string => (string) Str::uuid()),
                    TextInput::make('label')->label('Nama bot')->required()->maxLength(50),
                    TextInput::make('token')->label('Token dari BotFather')->password()->autocomplete('new-password')
                        ->placeholder('Kosongkan bila tidak diganti')->regex('/^\d+:[A-Za-z0-9_-]+$/'),
                ]),
                Select::make('active_bot')->label('Bot yang dipakai')
                    ->options(fn (Get $get): array => collect($get('bots'))->filter(fn (array $bot) => filled($bot['id'] ?? null))
                        ->mapWithKeys(fn (array $bot) => [$bot['id'] => $bot['label'] ?: 'Tanpa nama'])->all()),
            ]),
            Section::make('Channel')->description('Post terbit dikirim ke semua channel yang aktif.')->schema([
                Repeater::make('channels')->hiddenLabel()->columns(3)->defaultItems(0)->addActionLabel('Tambah channel')->schema([
                    TextInput::make('id')->label('ID atau @username')->required()->regex('/^(-?\d+|@[A-Za-z0-9_]{4,})$/'),
                    TextInput::make('label')->label('Nama')->maxLength(50),
                    Toggle::make('active')->label('Aktif')->default(true)->inline(false),
                ]),
            ]),
            Section::make('Isi pesan')->columns(3)->schema([
                TextInput::make('post_label')->label('Label pesan')->maxLength(50),
                TextInput::make('shop_url')->label('Link etalase toko')->url()->startsWith(['https://']),
                TextInput::make('site_url')->label('Alamat situs publik')->url(),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Simpan')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        app(TelegramSettings::class)->save($this->form->getState());
        $this->form->fill($this->formState());

        Notification::make()->success()->title('Koneksi disimpan')->send();
    }

    /** Memeriksa bot yang dipakai dan tiap channel aktif, tanpa mengirim pesan. */
    public function ping(): void
    {
        $settings = app(TelegramSettings::class);
        $token = $settings->token();
        if (! $token) {
            Notification::make()->danger()->title('Belum ada token bot')->body('Isi token lalu tekan Simpan.')->send();

            return;
        }

        $started = microtime(true);
        try {
            $call = function (string $method, array $query = []) use ($token): array {
                $response = Http::timeout(10)->get("https://api.telegram.org/bot{$token}/{$method}", $query);
                if (! $response->json('ok')) {
                    throw new \RuntimeException($response->json('description') ?: "Permintaan {$method} ditolak");
                }

                return $response->json('result');
            };
            $bot = $call('getMe');
            $channels = array_map(function (string $id) use ($call): string {
                $chat = $call('getChat', ['chat_id' => $id]);

                return $chat['title'] ?? $chat['username'] ?? $id;
            }, $settings->channelIds());
        } catch (\Throwable $e) {
            // Pesan dari HTTP client memuat URL berisi token.
            $reason = $e instanceof \RuntimeException && ! str_contains($e->getMessage(), $token) ? $e->getMessage() : 'Telegram tidak bisa dihubungi.';
            Notification::make()->danger()->title('Telegram gagal tersambung')->body($reason)->persistent()->send();

            return;
        }

        $latency = (int) round((microtime(true) - $started) * 1000);
        Notification::make()->success()->title('Telegram tersambung')
            ->body('@'.($bot['username'] ?? 'bot').', channel: '.(implode(', ', $channels) ?: 'belum ada')." ({$latency} ms)")
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ping')->label('Tes koneksi')->color('gray')->action(fn () => $this->ping()),
        ];
    }

    /** @return array<string, mixed> */
    private function formState(): array
    {
        $settings = app(TelegramSettings::class)->get();
        $settings['bots'] = array_map(fn (array $bot): array => ['token' => ''] + $bot, $settings['bots']);

        return $settings;
    }
}
