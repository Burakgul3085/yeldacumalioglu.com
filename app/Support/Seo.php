<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Sayfa başına SEO bilgisi. Denetleyiciler doldurur, şablon <head> içinde yazar.
 */
class Seo
{
    public ?string $title = null;

    public ?string $description = null;

    public ?string $image = null;

    public string $type = 'website';

    public array $schema = [];

    public bool $noindex = false;

    public function set(?string $title = null, ?string $description = null, ?string $image = null, ?array $seo = null): self
    {
        $this->title = tr($seo['title'] ?? null) ?: $title;
        $this->description = tr($seo['description'] ?? null) ?: ($description ? Str::limit(trim(strip_tags($description)), 160) : null);
        $this->image = ! empty($seo['image']) ? storage_url($seo['image']) : ($image ?? $this->image);

        return $this;
    }

    public function schema(array $data): self
    {
        $this->schema[] = ['@context' => 'https://schema.org'] + $data;

        return $this;
    }

    public function fullTitle(): string
    {
        $site = setting('general.site_name', 'Yelda Cumalıoğlu');
        $default = tr(setting('seo.title')) ?: $site;

        return $this->title ? "{$this->title} — {$site}" : $default;
    }

    public function metaDescription(): ?string
    {
        return $this->description ?: tr(setting('seo.description'));
    }

    public function imageUrl(): ?string
    {
        return $this->image ?: storage_url(setting('media.og_image')) ?: storage_url(setting('media.portrait'));
    }

    public function robots(): string
    {
        return ($this->noindex || ! setting('seo.indexable', true)) ? 'noindex, nofollow' : 'index, follow';
    }
}
