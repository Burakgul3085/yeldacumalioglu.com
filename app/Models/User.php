<?php

namespace App\Models;

use App\Support\MailSettings;
use App\Support\TrustedDevice;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasEmailAuthentication
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public const ROLES = [
        'super-admin' => 'Süper yönetici',
        'editor' => 'Editör',
        'archivist' => 'Arşiv görevlisi',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'agenda_digest' => 'boolean',
            'agenda_digest_sent_on' => 'date',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        // rolü olmayan hesap (ör. yarım kalmış kayıt) panele giremez
        return (bool) $this->is_active && $this->roles()->exists();
    }

    /**
     * Panel girişinde e-postaya kod gider: site e-postası (Gmail) ayarlanıp denendiyse herkes için açıktır.
     * Kodun girildiği tarayıcı 30 gün hatırlanır (bkz. TrustedDevice).
     */
    public function hasEmailAuthentication(): bool
    {
        return MailSettings::loginCodeEnabled() && ! TrustedDevice::isTrusted($this);
    }

    /** Kullanıcı tek tek açıp kapatamaz: site ayarına bağlıdır */
    public function toggleEmailAuthentication(bool $condition): void {}

    public function agendaEntries(): HasMany
    {
        return $this->hasMany(AgendaEntry::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super-admin');
    }
}
