<?php

namespace Tests\Feature;

use App\Filament\Pages\TelegramConnection;
use App\Models\User;
use App\Services\TelegramSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class TelegramConnectionPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.telegram.token' => null, 'services.telegram.channel' => null]);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
    }

    private function fill(string $token): void
    {
        Livewire::test(TelegramConnection::class)
            ->fillForm([
                'bots' => [['id' => 'b1', 'label' => 'Utama', 'token' => $token]],
                'active_bot' => 'b1',
                'channels' => [['id' => '-1001', 'label' => 'Kanal', 'active' => true]],
                'post_label' => 'BARU',
                'shop_url' => 'https://shop.test',
                'site_url' => 'https://tuna.test',
            ])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_settings_are_saved_with_the_token_encrypted_and_never_shown_again(): void
    {
        $this->fill('111:rahasia');

        $this->assertSame('111:rahasia', app(TelegramSettings::class)->token());
        $this->assertStringNotContainsString('rahasia', DB::table('settings')->value('value'));
        $page = Livewire::test(TelegramConnection::class);
        $this->assertStringNotContainsString('rahasia', json_encode($page->get('data')));

        $this->fill('');

        $this->assertSame('111:rahasia', app(TelegramSettings::class)->token());
    }

    public function test_connection_check_asks_telegram_about_the_bot_and_channel(): void
    {
        $this->fill('111:rahasia');
        Http::preventStrayRequests();
        Http::fake([
            '*/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'tuna_bot']]),
            '*/getChat*' => Http::response(['ok' => true, 'result' => ['title' => 'Kanal Tuna']]),
        ]);

        Livewire::test(TelegramConnection::class)->callAction('ping')->assertNotified('Telegram tersambung');

        Http::assertSentCount(2);
    }
}
