<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * Karşılama bloğu: tek alanlık "portraits" (yalnızca dosya listesi) yerine her fotoğrafın
 * açıklama ve yıl taşıyabildiği "photos" listesi. Var olan fotoğraflar aynı sırayla taşınır.
 */
return new class extends Migration
{
    public function up(): void
    {
        Page::query()->each(function (Page $page) {
            $blocks = $page->blocks ?? [];
            $changed = false;
            foreach ($blocks as $i => $block) {
                if (($block['type'] ?? null) !== 'hero') {
                    continue;
                }
                $data = $block['data'] ?? [];
                $paths = collect($data['portraits'] ?? [])->push($data['portrait'] ?? null)->filter()->unique()->values();
                if (empty($data['photos']) && $paths->isNotEmpty()) {
                    $data['photos'] = $paths->map(fn ($p) => ['image' => $p, 'caption' => ['tr' => null, 'en' => null], 'year' => null])->all();
                }
                unset($data['portraits'], $data['portrait']);
                $blocks[$i]['data'] = $data;
                $changed = true;
            }
            if ($changed) {
                $page->blocks = $blocks;
                $page->saveQuietly();
            }
        });
    }

    public function down(): void
    {
        Page::query()->each(function (Page $page) {
            $blocks = $page->blocks ?? [];
            foreach ($blocks as $i => $block) {
                if (($block['type'] ?? null) === 'hero' && ! empty($block['data']['photos'])) {
                    $blocks[$i]['data']['portraits'] = collect($block['data']['photos'])->pluck('image')->filter()->values()->all();
                    unset($blocks[$i]['data']['photos']);
                }
            }
            $page->blocks = $blocks;
            $page->saveQuietly();
        });
    }
};
