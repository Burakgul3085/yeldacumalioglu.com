<?php

namespace App\Http\Controllers;

use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Support\Seo;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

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
        $this->seo->set(__('site.archive'), page_text('archive', 'lede'));

        $visible = fn ($q) => $q->when(! auth()->check(), fn ($w) => $w->where('archive_items.visibility', 'public'));

        // her albümün ilk 5 kaydı tek sorguda (albüm başına ayrı sorgu yok)
        $albums = $this->albums()->with(['media', 'coverItem.media', 'visibleItems' => fn ($q) => $q->with('media')->limit(5)])
            ->withCount(['items' => $visible])
            ->withMin(['items as first_date' => $visible], 'date')->withMax(['items as last_date' => $visible], 'date')
            ->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (ArchiveCollection $a) => $a->items_count > 0)->values()
            ->each(fn (ArchiveCollection $a) => $a->setRelation('preview', $a->visibleItems));

        // girişteki fotoğraf: "ana sayfada öne çıkar" denen bir fotoğraf; yoksa ilk albümden, kapağı olmayan
        // bir fotoğraf (aşağıda albüm kapağı olarak tekrar görünmesin)
        $covers = $albums->map(fn (ArchiveCollection $a) => $a->cover_item_id ?: $a->preview->first(fn ($i) => $i->previewUrl('large'))?->id)->filter();
        $featured = ArchiveItem::onSite()->where('is_featured', true)->with(['media', 'collections'])
            ->latest('updated_at')->get()->sortBy(fn (ArchiveItem $i) => $covers->contains($i->id) ? 1 : 0)
            ->first(fn (ArchiveItem $i) => $i->previewUrl('large'));
        $featured ??= $albums->first()?->preview->first(fn (ArchiveItem $i) => ! $covers->contains($i->id) && $i->previewUrl('large'));
        $heroAlbum = $featured?->collections->first(fn ($c) => $c->visibility === 'public') ?? $albums->first();

        // girişte üst üste duran fotoğraflar: öndeki "öne çıkan", arkadakiler albümlerden (kapaklar en sona)
        $pool = $albums->flatMap(fn (ArchiveCollection $a) => $a->preview)
            ->filter(fn (ArchiveItem $i) => $i->previewUrl('large') && $i->id !== $featured?->id)
            ->unique('id')->sortBy(fn (ArchiveItem $i) => $covers->contains($i->id) ? 1 : 0)->values();
        $stack = collect([$featured])->filter()->concat($pool)->take(3)
            ->map(fn (ArchiveItem $i) => ['src' => $i->previewUrl('large'), 'ratio' => $i->ratio(), 'caption' => $i->t('title') ?: $i->dateLabel()])
            ->values()->all();

        return view('pages.archive.index', [
            'albums' => $albums,
            'total' => (int) $albums->sum('items_count'),
            'span' => ArchiveCollection::spanOf([$albums->min('first_date'), $albums->max('last_date')]),
            'hero' => $featured
                ? ['src' => $featured->previewUrl('large'), 'caption' => $featured->t('title') ?: $featured->dateLabel(), 'ratio' => $featured->ratio()]
                : ($heroAlbum ? ['src' => $heroAlbum->coverUrl('large'), 'caption' => $heroAlbum->t('title'), 'ratio' => $heroAlbum->coverItem?->ratio() ?? 0.8] : null),
            'heroUrl' => $heroAlbum?->url(),
            'stack' => $stack,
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

        $this->seo->set($collection->t('title'), strip_tags((string) $collection->t('description')) ?: page_text('archive', 'lede'),
            $collection->visibility === 'public' ? $cover : null);
        $this->seo->noindex = $collection->visibility !== 'public';

        $others = $collection->visibility === 'public'
            ? $this->albums()->whereKeyNot($collection->id)->with(['media', 'coverItem.media'])
                ->withCount(['items' => fn ($q) => $q->when(! auth()->check(), fn ($w) => $w->where('archive_items.visibility', 'public'))])
                ->orderBy('sort')->get()->filter(fn ($a) => $a->items_count > 0)->take(3)->values()
            : collect();

        // albümün "içindekiler"deki sıra numarası (kapak rengi ve Romen rakamı her yerde aynı kalsın)
        $numbers = $this->albums()->whereHas('items', fn ($q) => $q->when(! auth()->check(), fn ($w) => $w->where('archive_items.visibility', 'public')))
            ->orderBy('sort')->orderBy('id')->pluck('id')->flip();
        $others->each(fn (ArchiveCollection $o) => $o->setAttribute('number', ($numbers[$o->id] ?? 0) + 1));

        return view('pages.archive.collection', [
            'album' => $collection,
            'items' => $items,
            'span' => ArchiveCollection::spanOf($dates),
            'cover' => $cover,
            'token' => $token,
            'others' => $others,
            'number' => ($numbers[$collection->id] ?? 0) + 1,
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
            // albümün öteki fotoğrafları: sayfanın altındaki küçük şerit
            'strip' => $album && $order->count() > 1 ? $album->visibleItems()->with('media')->limit(60)->get() : collect(),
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
        $headers = ['Cache-Control' => $open ? 'public, max-age=604800' : 'private, no-store'] + self::fileSecurityHeaders((string) $media->mime_type);

        $response = $request->boolean('download')
            ? response()->download($path, $media->file_name, $headers)
            : response()->file($path, $headers + ['X-Robots-Tag' => $open ? 'all' : 'noindex']);

        // tarayıcı dosyayı zaten aldıysa (If-Modified-Since) yeniden gönderilmez: 304, gövdesiz
        if ($open && $response->isNotModified($request)) {
            return $response;
        }

        return $this->viaServer($request, $response, $path) ?? $response;
    }

    /**
     * Güvenlik: arşiv dosyası sitenin adresinden açılır; içine betik gömülebilen türler (SVG, HTML, XML…)
     * tarayıcıda çalıştırılmaz (CSP sandbox), yalnızca güvenli türler (fotoğraf, PDF, video, ses) sayfada gösterilir.
     */
    public static function fileSecurityHeaders(string $mime): array
    {
        $mime = strtolower($mime);
        $safe = (bool) preg_match('~^(image/(jpeg|png|webp|gif|avif|heic|heif|tiff|bmp)|application/pdf|video/|audio/)~', $mime);

        return $safe
            ? ['X-Content-Type-Options' => 'nosniff']
            : ['X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:; sandbox"];
    }

    /**
     * Canlıda dosyayı nginx gönderir (X-Accel-Redirect; deploy/nginx.conf): izin yukarıda denetlendi, büyük
     * video/PDF akarken PHP işçisi meşgul kalmaz, kaldığı yerden sürdürmeyi (Range) nginx üstlenir.
     * Sunucu YC_ACCEL_ROOT bildirmiyorsa (yerel geliştirme, başka sunucu) null döner: dosya PHP'den akar.
     */
    protected function viaServer(Request $request, BinaryFileResponse $file, string $path): ?Response
    {
        $root = rtrim(str_replace('\\', '/', (string) $request->server('YC_ACCEL_ROOT')), '/').'/';
        $real = str_replace('\\', '/', (string) realpath($path));
        if ($root === '/' || $real === '' || ! str_starts_with($real, $root)) {
            return null;
        }
        $uri = '/_korumali/'.implode('/', array_map('rawurlencode', explode('/', substr($real, strlen($root)))));

        // dosya türü burada açıkça verilir (yoksa nginx'e text/html gider)
        $response = new Response('', 200, ['X-Accel-Redirect' => $uri, 'Content-Type' => $file->getFile()->getMimeType() ?: 'application/octet-stream']);
        foreach (['Content-Disposition', 'Cache-Control', 'Last-Modified', 'X-Robots-Tag', 'X-Content-Type-Options', 'Content-Security-Policy'] as $h) {
            if ($file->headers->has($h)) {
                $response->headers->set($h, $file->headers->get($h));
            }
        }

        return $response;
    }
}
