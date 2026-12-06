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

    /** Ziyaretçinin görebildiği öğeler (yönetici her şeyi görür) */
    protected function visible()
    {
        return ArchiveItem::query()->when(! auth()->check(), fn ($q) => $q->public());
    }

    public function index(Request $request)
    {
        $this->seo->set(__('site.archive'), __('site.archive_intro'));

        // çekmeceler: yalnızca içinde öğe olan türler, panelde tanımlı sırayla
        $raw = $this->visible()->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type');
        $counts = collect(ArchiveItem::TYPES)->keys()->filter(fn ($k) => $raw->has($k))->mapWithKeys(fn ($k) => [$k => (int) $raw[$k]]);
        $total = (int) $counts->sum();

        $type = $counts->has($request->string('tur')->toString()) ? $request->string('tur')->toString() : null;
        $years = $this->visible()->whereNotNull('date')->where('date_precision', '!=', 'unknown')
            ->selectRaw('YEAR(date) as y')->distinct()->orderByDesc('y')->pluck('y')->map(fn ($y) => (int) $y);
        $year = $years->contains((int) $request->input('yil')) ? (int) $request->input('yil') : null;
        $q = trim((string) $request->string('q'));

        $items = $this->visible()->with(['media', 'pressItems'])
            ->when($type, fn ($w) => $w->where('type', $type))
            ->when($year, fn ($w) => $w->whereYear('date', $year))
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->whereLocalizedLike('title', $q)
                ->orWhere(fn ($d) => $d->whereLocalizedLike('description', $q))
                ->orWhere('source', 'like', "%{$q}%")
                ->orWhere('location', 'like', "%{$q}%")
                ->orWhere('extracted_text', 'like', "%{$q}%")))
            ->orderByRaw('date is null')->orderByDesc('date')->orderByDesc('id')
            ->paginate(24)->withQueryString();

        // masadaki nesneler: öne çıkanlar, yoksa en yeni görselli öğe
        $desk = $total ? $this->visible()->with('media')->orderByDesc('is_featured')->orderByDesc('date')->limit(12)->get() : collect();

        return view('pages.archive.index', [
            'items' => $items,
            'counts' => $counts,
            'total' => $total,
            'type' => $type,
            'years' => $years,
            'year' => $year,
            'q' => $q,
            'filtered' => $type || $year || $q !== '',
            'photo' => $desk->first(fn ($i) => $i->previewUrl('medium')),
            'firstNo' => $total ? $this->visible()->min('id') : null,
            'lastNo' => $total ? $this->visible()->max('id') : null,
            'collections' => ArchiveCollection::query()->when(! auth()->check(), fn ($w) => $w->public())
                ->with('media')->withCount(['items' => fn ($w) => $w->when(! auth()->check(), fn ($v) => $v->public())])
                ->withMin('items as first_date', 'date')->withMax('items as last_date', 'date')
                ->orderBy('sort')->get()->filter(fn ($c) => $c->items_count > 0)->values(),
        ]);
    }

    public function collection(Request $request, ArchiveCollection $collection)
    {
        abort_unless($collection->canBeViewed($request->query('k')), 404);
        $this->seo->set($collection->t('title'), $collection->t('description'), $collection->imageUrl('cover', 'large'));
        $this->seo->noindex = $collection->visibility !== 'public';

        $items = $collection->items()->with(['media', 'pressItems'])
            ->when(! auth()->check() && $collection->visibility === 'public', fn ($q) => $q->public())
            ->when(! auth()->check() && $collection->visibility === 'unlisted', fn ($q) => $q->whereIn('visibility', ['public', 'unlisted']))
            ->orderByRaw('date is null')->orderBy('date')->orderBy('archive_items.id')->paginate(36);

        $dates = $items->getCollection()->pluck('date')->filter();

        return view('pages.archive.collection', [
            'collection' => $collection,
            'items' => $items,
            'cover' => $collection->imageUrl('cover', 'large') ?: $items->getCollection()->map(fn ($i) => $i->previewUrl('large'))->filter()->first(),
            'span' => $dates->isEmpty() ? null : collect([$dates->min()->year, $dates->max()->year])->unique()->join('–'),
            'token' => $request->query('k'),
        ]);
    }

    public function show(Request $request, ArchiveItem $item)
    {
        abort_unless($item->canBeViewed($request->query('k')), 404);
        $item->load(['media', 'collections', 'people', 'tags', 'pressItems' => fn ($q) => $q->published()]);
        $this->seo->set($item->t('title'), strip_tags((string) $item->t('description')));
        $this->seo->image = $item->visibility === 'public' ? $item->previewUrl('large') : null;
        $this->seo->noindex = $item->visibility !== 'public';

        // arşiv sırası (yeniden eskiye): önceki / sonraki kayıt
        $order = $this->visible()->orderByRaw('date is null')->orderByDesc('date')->orderByDesc('id')->pluck('id')->values();
        $pos = $order->search($item->id);
        $around = $pos === false ? collect() : ArchiveItem::with('media')->findMany(array_filter([$order->get($pos - 1), $order->get($pos + 1)]))->keyBy('id');

        $siblings = $this->visible()->whereKeyNot($item->id)
            ->whereHas('collections', fn ($q) => $q->whereIn('archive_collections.id', $item->collections->pluck('id')))
            ->with(['media', 'pressItems'])->orderByDesc('date')->limit(3)->get();

        return view('pages.archive.show', [
            'item' => $item,
            'newer' => $pos !== false && $pos > 0 ? $around->get($order->get($pos - 1)) : null,
            'older' => $pos !== false ? $around->get($order->get($pos + 1)) : null,
            'siblings' => $siblings,
            'token' => $request->query('k'),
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

        $headers = ['Cache-Control' => $item->visibility === 'public' ? 'public, max-age=604800' : 'private, no-store'];

        if ($request->boolean('download')) {
            return response()->download($path, $media->file_name, $headers);
        }

        return response()->file($path, $headers + ['X-Robots-Tag' => $item->visibility === 'public' ? 'all' : 'noindex']);
    }
}
