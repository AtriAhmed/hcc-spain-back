<?php

namespace App\Models;

use App\Support\EmailTemplateCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class EmailSetting extends Model
{
    protected $fillable = ['id', 'settings', 'version'];

    protected $casts = ['settings' => 'array', 'version' => 'integer'];

    public static function snapshot(): array
    {
        $record = Schema::hasTable('email_settings') ? self::find(1) : null;

        $settings = $record ? $record->settings : EmailTemplateCatalog::defaults();

        return ['settings' => $settings, 'version' => $record ? $record->version : 0];
    }
}
