<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    protected $guarded = [];

    /** Nilai dienkripsi karena bisa memuat token bot. */
    protected function casts(): array
    {
        return ['value' => 'encrypted:array'];
    }
}
