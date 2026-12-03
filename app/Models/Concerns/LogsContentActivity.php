<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/** İçerik değişikliklerini "kim, neyi, ne zaman" olarak kaydeder. */
trait LogsContentActivity
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logUnguarded()
            ->logExcept(['updated_at', 'created_at', 'extracted_text'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('icerik');
    }
}
