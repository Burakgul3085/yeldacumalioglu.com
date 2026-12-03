<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\LogsContentActivity;
use Illuminate\Database\Eloquent\Model;

class Quote extends Model
{
    use HasLocalizedFields, LogsContentActivity;

    protected $guarded = ['id'];

    protected array $localized = ['text'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort');
    }

    public function citation(): string
    {
        return collect([$this->source, $this->year])->filter()->join(' · ');
    }
}
