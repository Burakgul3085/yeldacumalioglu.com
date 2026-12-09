<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class MenuItem extends Model
{
    use HasLocalizedFields;

    protected $guarded = ['id'];

    protected array $localized = ['label'];

    protected $casts = ['new_tab' => 'boolean', 'is_active' => 'boolean'];

    public const LOCATIONS = [
        'header' => 'Üst menü',
        'footer' => 'Alt menü (İçindekiler’e eklenir)',
        'social' => 'Sosyal medya',
    ];

    /** Ön yüzde bağlanabilecek sabit sayfalar */
    public const ROUTES = [
        'home' => 'Ana sayfa',
        'about' => 'Portre (biyografi)',
        'imprints.index' => 'Yayınevleri',
        'writings.index' => 'Kalemimden',
        'archive.index' => 'Arşiv',
        'press.index' => 'Basında',
        'events.index' => 'Etkinlikler',
        'contact' => 'İletişim',
        'search' => 'Arama',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->where('is_active', true)->orderBy('sort');
    }

    public function page()
    {
        return $this->belongsTo(Page::class);
    }

    public function href(): string
    {
        return match ($this->link_type) {
            'page' => $this->page ? lroute('page', $this->page->slug) : '#',
            'url' => (string) $this->url,
            default => $this->route_name ? rescue(fn () => lroute($this->route_name), '#', false) : '#',
        };
    }

    public function isCurrent(): bool
    {
        if ($this->link_type !== 'route' || ! $this->route_name) {
            return false;
        }
        $current = preg_replace('/^(tr|en)\./', '', (string) request()->route()?->getName());
        $base = str_replace('.index', '', $this->route_name);

        return $current === $this->route_name || str_starts_with($current, $base.'.');
    }

    public static function tree(string $location)
    {
        // Model nesneleri önbelleğe serileştirilmez (cache.serializable_classes=false); istek başına bir kez sorgulanır.
        return once(fn () => static::withoutEmptySections(static::query()
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort'), 'children.page', 'page'])
            ->where('location', $location)->whereNull('parent_id')->where('is_active', true)
            ->orderBy('sort')->get()));
    }

    /**
     * Sitenin "İçindekiler"i: üst menü + alt menü tek liste, iletişim en sonda.
     * Aynı sayfaya giden ikinci bağlantı tekrar edilmez (üst menüdeki önceliklidir).
     * Site alt bilgisi ve panel ana sayfası aynı listeyi kullanır; numaralar ikisinde de aynıdır.
     */
    public static function toc()
    {
        $header = static::tree('header');
        $isContact = fn (self $i) => $i->link_type === 'route' && $i->route_name === 'contact';
        $headerHrefs = $header->map(fn (self $i) => $i->href());

        return $header->reject($isContact)
            ->concat(static::tree('footer')->reject(fn (self $i) => $headerHrefs->contains($i->href())))
            ->concat($header->filter($isContact))
            ->unique(fn (self $i) => $i->href())->values();
    }

    public const ROMANS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII', 'XIII', 'XIV', 'XV', 'XVI'];

    /** Arşivde yayımlanmış albüm yokken "Arşiv" bağlantısı menüde gösterilmez. */
    protected static function withoutEmptySections($items)
    {
        if (ArchiveCollection::hasPublicContent()) {
            return $items;
        }
        $hide = fn (self $m) => $m->link_type === 'route' && $m->route_name === 'archive.index';
        $items->each(fn (self $m) => $m->setRelation('children', $m->children->reject($hide)->values()));

        return $items->reject($hide)->values();
    }

    protected static function booted(): void
    {
        $flush = function () {
            foreach (array_keys(self::LOCATIONS) as $loc) {
                Cache::forget("menu.{$loc}");
            }
        };
        static::saved($flush);
        static::deleted($flush);
    }
}
