# TunaCosplay

Situs galeri cosplay. Terdiri dari dua bagian:

| Folder | Isi | Teknologi |
|---|---|---|
| `api/` | REST API dan panel admin (`/tuna-console`) | Laravel 13, Filament 5 |
| `web/` | Tampilan pengunjung | Next.js 16, React 19, Tailwind CSS 4 |

## Kebutuhan

- PHP 8.3 atau lebih baru dan Composer
- Node.js 20.9 atau lebih baru

## Menjalankan API

```bash
cd api
composer install
cp .env.example .env        # Windows CMD: copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan tuna:admin email@anda.com
php artisan serve
```

API berjalan di http://127.0.0.1:8000 dan panel admin di http://127.0.0.1:8000/tuna-console.

Database bawaan adalah SQLite. Untuk antrean (queue), jalankan di terminal lain:

```bash
php artisan queue:work
```

Token Telegram dan API key DoodStream diisi di `api/.env` (`TELEGRAM_BOT_TOKEN`, `DOODSTREAM_API_KEY`).

## Menjalankan Web

```bash
cd web
npm install
npm run dev
```

Buka http://localhost:3000. Jika API berada di alamat lain, set `API_URL` di `web/.env.local`.
