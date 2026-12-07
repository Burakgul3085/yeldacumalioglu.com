<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasVisibility;
use App\Models\Concerns\HasWebMedia;
use App\Models\Concerns\LogsContentActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;

/** Albüm: Yelda Hanım'ın hayatından bir bölüm; içindeki kayıtlar sürükleyerek sıralanır. */
class ArchiveCollection extends Model implements HasMedia
{
    use HasLocalizedFields, HasSlug, HasVisibility, HasWebMedia, LogsContentActivity;

    protected $guarded = ['id'];

    protected array $localized = ['title', 'description'];

    protected static function booted(): void
    {
        // albüm silinince yalnızca bu albümde duran kayıtlar da (dosyalarıyla) silinir
        static::deleting(function (self $album) {
            $album->items()->withCount('collections')->get()
                ->each(fn (ArchiveItem $item) => $item->collections_count <= 1 ? $item->delete() : null);
        });
    }

    public function registerMediaCollections(): void
    {
        // eski sürümden kalan yüklenmiş kapaklar için; yeni kapak albümdeki bir fotoğraftan seçilir
        $this->addMediaCollection('cover')->singleFile();
    }

    public function items()
    {
        return $this->belongsToMany(ArchiveItem::class, 'archive_collection_item')->withPivot('sort');
    }

    public function coverItem()
    {
        return $this->belongsTo(ArchiveItem::class, 'cover_item_id');
    }

    /** Sitede gösterilecek kayıtlar, albümdeki sırasıyla */
    public function visibleItems()
    {
        return $this->items()
            ->when(! auth()->check(), fn ($q) => $q->where('archive_items.visibility', '!=', 'private'))
            ->orderBy('archive_collection_item.sort')->orderByRaw('archive_items.date is null')
            ->orderBy('archive_items.date')->orderBy('archive_items.id');
    }

    /** Kapak: seçilen fotoğraf → eski yüklenmiş kapak → albümün ilk fotoğrafı */
    public function coverUrl(string $conversion = 'large', ?string $token = null): ?string
    {
        if ($this->coverItem && ($url = $this->coverItem->previewUrl($conversion, $token))) {
            return $url;
        }
        if ($url = $this->imageUrl('cover', $conversion)) {
            return $url;
        }
        $items = $this->relationLoaded('items') ? $this->items : $this->visibleItems()->with('media')->limit(12)->get();

        return $items->map(fn (ArchiveItem $i) => $i->previewUrl($conversion, $token))->filter()->first();
    }

    /** Kapak fotoğrafı ve oranı (fotoğraf kırpılmadan kendi oranında gösterilsin diye) */
    public function coverPhoto(string $conversion = 'large', ?string $token = null): ?array
    {
        if ($this->coverItem && ($url = $this->coverItem->previewUrl($conversion, $token))) {
            return ['src' => $url, 'ratio' => $this->coverItem->ratio()];
        }
        $items = $this->relationLoaded('preview') ? $this->preview
            : ($this->relationLoaded('items') ? $this->items : $this->visibleItems()->with('media')->limit(12)->get());
        $first = $items->first(fn (ArchiveItem $i) => $i->previewUrl($conversion, $token));
        if (! $this->coverItem && ($url = $this->imageUrl('cover', $conversion))) {
            $m = $this->getFirstMedia('cover');
            $w = (int) ($m?->getCustomProperty('width') ?? 0);
            $h = (int) ($m?->getCustomProperty('height') ?? 0);

            return ['src' => $url, 'ratio' => $w > 0 && $h > 0 ? round($w / $h, 4) : 0.8];
        }

        return $first ? ['src' => $first->previewUrl($conversion, $token), 'ratio' => $first->ratio()] : null;
    }

    /** "2005–2013" gibi yıl aralığı (verilen kayıtlardan) */
    public static function spanOf(iterable $dates): ?string
    {
        $years = collect($dates)->filter()->map(fn ($d) => Carbon::parse($d)->year);

        return $years->isEmpty() ? null : collect([$years->min(), $years->max()])->unique()->join('–');
    }

    /** Arşivde ziyaretçinin görebileceği en az bir albüm (ve içinde en az bir kayıt) var mı? */
    public static function hasPublicContent(): bool
    {
        return static::public()
            ->whereHas('items', fn ($q) => $q->where('archive_items.visibility', 'public'))->exists();
    }

    /** Ziyaretçi için albüm sayfası adresi (gizli bağlantılı albümde anahtarla) */
    public function url(?string $token = null): string
    {
        return lroute('archive.collection', array_filter(['collection' => $this->slug, 'k' => $token]));
    }
}
