<?php

namespace App\Http\Controllers;

use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Support\Seo;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ArchiveController extends Controller
{
    public function __construct(protected Seo $seo) {}

    /** Ziyaretçinin görebildiği albümler (yönetici hepsini görür) */
    protected function albums()
    {
        return ArchiveCollection::query()->when(! auth()->check(), fn ($q) => $q->public());
    }

    /** Arşiv: başlık, kapak fotoğrafı ve albümlerin "içindekiler"i */
    public function index()
    {
        $this->seo->set(__('site.archive'), __('site.archive_page.lede'));

        $visible = fn ($q) => $q->when(! auth()->check(), fn ($w) => $w->where('archive_items.visibility', 'public'));

        $albums = $this->albums()->with(['media', 'coverItem.media'])
            ->withCount(['items' => $visible])
            ->withMin(['items as first_date' => $visible], 'date')->withMax(['items as last_date' => $visible], 'date')
            ->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (ArchiveCollection $a) => $a->items_count > 0)->values()
            ->each(fn (ArchiveCollection $a) => $a->setRelation('preview', $a->visibleItems()->with('media')->limit(5)->get()));

        // girişteki fotoğraf: "ana sayfada öne çıkar" denen bir fotoğraf; yoksa ilk albümden, kapağı olmayan
        // bir fotoğraf (aşağıda albüm kapağı olarak tekrar görünmesin)
        $covers = $albums->map(fn (ArchiveCollection $a) => $a->cover_item_id ?: $a->preview->first(fn ($i) => $i->previewUrl('large'))?->id)->filter();
        $featured = ArchiveItem::onSite()->where('is_featured', true)->with(['media', 'collections'])
            ->latest('updated_at')->get()->sortBy(fn (ArchiveItem $i) => $covers->contains($i->id) ? 1 : 0)
            ->first(fn (ArchiveItem $i) => $i->previewUrl('large'));
        $featured ??= $albums->first()?->preview->first(fn (ArchiveItem $i) => ! $covers->contains($i->id) && $i->previewUrl('large'));
        $heroAlbum = $featured?->collections->first(fn ($c) => $c->visibility === 'public') ?? $albums->first();

        return view('pages.archive.index', [
            'albums' => $albums,
            'total' => (int) $albums->sum('items_count'),
            'span' => ArchiveCollection::spanOf([$albums->min('first_date'), $albums->max('last_date')]),
            'hero' => $featured
                ? ['src' => $featured->previewUrl('large'), 'caption' => $featured->t('title') ?: $featured->dateLabel(), 'ratio' => $featured->ratio()]
                : ($heroAlbum ? ['src' => $heroAlbum->coverUrl('large'), 'caption' => $heroAlbum->t('title'), 'ratio' => $heroAlbum->coverItem?->ratio() ?? 0.8] : null),
            'heroUrl' => $heroAlbum?->url(),
        ]);
    }

    /** Albüm: hikâyesi ve fotoğrafları (galeri + büyük görüntüleyici) */
    public function collection(Request $request, ArchiveCollection $collection)
    {
        abort_unless($collection->canBeViewed($request->query('k')), 404);
        $token = $collection->visibility === 'unlisted' && ! auth()->check() ? (string) $request->query('k') : null;

        $items = $collection->visibleItems()->with('media')->paginate(60)->withQueryString();
        $dates = $collection->visibleItems()->whereNotNull('archive_items.date')->where('archive_items.date_precision', '!=', 'unknown')->pluck('archive_items.date');
        $cover = $collection->coverUrl('large', $token);

        $this->seo->set($collection->t('title'), strip_tags((string) $collection->t('description')) ?: __('site.archive_page.lede'),
            $collection->visibility === 'public' ? $cover : null);
        $this->seo->noindex = $collection->visibility !== 'public';

        $others = $collection->visibility === 'public'
            ? $this->albums()->whereKeyNot($collection->id)->with(['media', 'coverItem.media'])
                ->withCount(['items' => fn ($q) => $q->when(! auth()->check(), fn ($w) => $w->where('archive_items.visibility', 'public'))])
                ->orderBy('sort')->get()->filter(fn ($a) => $a->items_count > 0)->take(3)->values()
            : collect();

        return view('pages.archive.collection', [
            'album' => $collection,
            'items' => $items,
            'span' => ArchiveCollection::spanOf($dates),
            'cover' => $cover,
            'token' => $token,
            'others' => $others,
        ]);
    }

    /** Tek kayıt: paylaşılabilir sayfa (albümdeki sırasıyla önceki / sonraki) */
    public function show(Request $request, ArchiveItem $item)
    {
        $token = $request->query('k');
        $item->load(['media', 'collections', 'people', 'tags']);
        abort_unless($item->canBeViewed($token), 404);

        $album = $item->collections->first(fn (ArchiveCollection $a) => $a->canBeViewed($token));
        $token = $album?->visibility === 'unlisted' && ! auth()->check() ? (string) $token : null;

        $order = $album ? $album->visibleItems()->pluck('archive_items.id')->values() : collect([$item->id]);
        $pos = $order->search($item->id);
        $around = $pos === false ? collect() : ArchiveItem::with('media')->findMany(array_filter([$order->get($pos - 1), $order->get($pos + 1)]))->keyBy('id');

        $this->seo->set($item->t('title') ?: ($album?->t('title') ?? __('site.archive')), strip_tags((string) $item->t('description')));
        $this->seo->image = $item->isOnSite() ? $item->previewUrl('large') : null;
        $this->seo->noindex = ! $item->isOnSite();

        return view('pages.archive.show', [
            'item' => $item,
            'album' => $album,
            'token' => $token,
            'position' => $pos === false ? null : $pos + 1,
            'count' => $order->count(),
            'prev' => $pos !== false && $pos > 0 ? $around->get($order->get($pos - 1)) : null,
            'next' => $pos !== false ? $around->get($order->get($pos + 1)) : null,
        ]);
    }

    /** Arşiv dosyasını görünürlük kontrolüyle sunar. */
    public function file(Request $request, string $media, ?string $conversion = null)
    {
        $media = Media::where('uuid', $media)->firstOrFail();
        $item = $media->model;
        abort_unless($item instanceof ArchiveItem && $item->canBeViewed($request->query('k')), 404);

        $path = $conversion && $media->hasGeneratedConversion($conversion) ? $media->getPath($conversion) : $media->getPath();
        abort_unless(is_file($path), 404);

        $open = $item->isOnSite();
        $headers = ['Cache-Control' => $open ? 'public, max-age=604800' : 'private, no-store'];

        if ($request->boolean('download')) {
            return response()->download($path, $media->file_name, $headers);
        }

        return response()->file($path, $headers + ['X-Robots-Tag' => $open ? 'all' : 'noindex']);
    }
}
