<?php

namespace App\Models;

use Database\Factories\TelegramMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelegramMessage extends Model
{
    /** @use HasFactory<TelegramMessageFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['message_id' => 'integer'];
    }
}
