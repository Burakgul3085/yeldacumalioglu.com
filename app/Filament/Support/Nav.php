<?php

namespace App\Filament\Support;

/**
 * Panel menüsü sitenin içindekiler sırasını izler: her grup sitedeki bir bölümdür.
 * Grup adları yalnızca burada tanımlanır; kaynaklar ve sayfalar bu sabitleri kullanır.
 */
final class Nav
{
    public const PORTRE = 'Portre';

    public const IMPRINTS = 'Yayınevleri';

    public const WRITINGS = 'Kalemimden';

    public const ARCHIVE = 'Arşiv';

    public const PRESS = 'Basında';

    public const EVENTS = 'Etkinlikler';

    public const CONTACT = 'İletişim';

    public const SITE = 'Site geneli';

    public const SYSTEM = 'Sistem';

    /** Menüde görünme sırası. */
    public const ORDER = [self::PORTRE, self::IMPRINTS, self::WRITINGS, self::ARCHIVE, self::PRESS, self::EVENTS, self::CONTACT, self::SITE, self::SYSTEM];
}
