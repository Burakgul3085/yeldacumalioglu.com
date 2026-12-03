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

    public function index(Request $request)
    {
        $this->seo->set(__('site.archive'), __('site.archive_intro'));

        $items = ArchiveItem::query()
            ->when(! auth()->check(), fn ($q) => $q->public())
            ->with('media')
            ->when($request->filled('tur') && array_key_exists($request->string('tur')->toString(), ArchiveItem::TYPES), fn ($q) => $q->where('type', $request->string('tur')))
            ->when($request->filled('yil'), fn ($q) => $q->whereYear('date', (int) $request->input('yil')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->whereLocalizedLike('title', (string) $request->string('q'))
                ->orWhere('extracted_text', 'like', '%'.$request->string('q').'%')))
            ->orderByRaw('date is null')->orderByDesc('date')->orderByDesc('id')
            ->paginate(24)->withQueryString();

        $years = ArchiveItem::query()->when(! auth()->check(), fn ($q) => $q->public())->whereNotNull('date')
            ->selectRaw('YEAR(date) as y')->distinct()->orderByDesc('y')->pluck('y');

        return view('pages.archive.index', [
            'items' => $items,
            'years' => $years,
            'collections' => ArchiveCollection::query()->when(! auth()->check(), fn ($q) => $q->public())
                ->with('media')->withCount('items')->orderBy('sort')->get(),
        ]);
    }

    public function collection(Request $request, ArchiveCollection $collection)
    {
        abort_unless($collection->canBeViewed($request->query('k')), 404);
        $this->seo->set($collection->t('title'), $collection->t('description'), $collection->imageUrl('cover', 'large'));
        $this->seo->noindex = $collection->visibility !== 'public';

        $items = $collection->items()->with('media')
            ->when(! auth()->check() && $collection->visibility === 'public', fn ($q) => $q->public())
            ->when(! auth()->check() && $collection->visibility === 'unlisted', fn ($q) => $q->whereIn('visibility', ['public', 'unlisted']))
            ->orderByRaw('date is null')->orderBy('date')->paginate(36);

        return view('pages.archive.collection', ['collection' => $collection, 'items' => $items, 'token' => $request->query('k')]);
    }

    public function show(Request $request, ArchiveItem $item)
    {
        abort_unless($item->canBeViewed($request->query('k')), 404);
        $item->load(['media', 'collections', 'people', 'tags']);
        $this->seo->set($item->t('title'), $item->t('description'));
        $this->seo->image = $item->visibility === 'public' ? $item->previewUrl('large') : null;
        $this->seo->noindex = $item->visibility !== 'public';

        $siblings = ArchiveItem::public()->whereKeyNot($item->id)
            ->whereHas('collections', fn ($q) => $q->whereIn('archive_collections.id', $item->collections->pluck('id')))
            ->with('media')->inRandomOrder()->limit(4)->get();

        return view('pages.archive.show', ['item' => $item, 'siblings' => $siblings, 'token' => $request->query('k')]);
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
