{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
@foreach ($entries as $e)
@php($alts = collect($locales)->mapWithKeys(fn ($l) => [$l => route("{$l}.{$e['route']}", $e['param'] ?? [])]))
@foreach ($alts as $l => $loc)
  <url>
    <loc>{{ $loc }}</loc>
@if ($e['lastmod'])
    <lastmod>{{ $e['lastmod'] }}</lastmod>
@endif
@if ($alts->count() > 1)
@foreach ($alts as $al => $aloc)
    <xhtml:link rel="alternate" hreflang="{{ $al }}" href="{{ $aloc }}"/>
@endforeach
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ $alts[\App\Support\Locale::DEFAULT] }}"/>
@endif
@foreach ($e['images'] as $img)
    <image:image><image:loc>{{ $img }}</image:loc></image:image>
@endforeach
  </url>
@endforeach
@endforeach
</urlset>
