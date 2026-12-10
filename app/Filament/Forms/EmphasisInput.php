<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\Textarea;
use Illuminate\Support\Js;

/**
 * Başlık / cümle kutusu: kelime seçilip "Vurgula"ya basılınca italik ve renkli görünür.
 *
 * Paneli kullanan kişi hiçbir işaret yazmaz; veri eskisi gibi *yıldız* biçiminde saklanır
 * (sitedeki emphasis(), e-postalar ve giriş ekranı aynı biçimi okur — onlarda hiçbir şey değişmez).
 * Kutu yalnızca italik vurguyu bilir: kalın, renk, boyut, bağlantı yoktur; yapıştırılan biçim atılır.
 */
class EmphasisInput extends Textarea
{
    protected bool $isMultiline = false;

    protected bool $isGold = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hint('Vurgu: kelimeyi seçip ✦ Vurgula’ya basın');
    }

    /** Uzun cümleler için: kutu birkaç satır yüksekliğinde olur, Enter yeni satır açar. */
    public function multiline(bool $condition = true): static
    {
        $this->isMultiline = $condition;

        return $this;
    }

    /** Sitede vurgu altın renkte çıkıyorsa (Sözler) kutuda da altın görünsün. */
    public function gold(bool $condition = true): static
    {
        $this->isGold = $condition;

        return $this;
    }

    public function isMultiline(): bool
    {
        return $this->isMultiline;
    }

    /** *yıldız* → <em> (sitedeki emphasis() ile aynı kural) */
    public static function starsToHtml(?string $text): string
    {
        $html = preg_replace('/\*(.+?)\*/u', '<em>$1</em>', e((string) $text));

        // satır sonu yalnızca <br> olur (kutu boşlukları korur; nl2br satırı iki kez kırardı)
        return str_replace(["\r\n", "\n"], '<br>', (string) $html);
    }

    public function toEmbeddedHtml(): string
    {
        $isDisabled = $this->isDisabled() || $this->isReadOnly();
        $statePath = $this->getStatePath();
        $placeholder = $this->getPlaceholder();
        $multiline = $this->isMultiline();
        $id = $this->getId();

        ob_start(); ?>

        <div class="yc-emph <?= $multiline ? 'is-multiline' : '' ?> <?= $this->isGold ? 'is-gold' : '' ?>"
             x-data="window.ycEmphasis({
                state: $wire.$entangle(<?= e(Js::from($statePath)) ?>),
                multiline: <?= Js::from($multiline) ?>,
                maxLength: <?= Js::from($this->getMaxLength()) ?>,
             })"
             wire:ignore.self>
            <?php if (! $isDisabled) { ?>
                <div class="yc-emph-bar" role="toolbar" aria-label="Biçim">
                    <button type="button" class="yc-emph-btn" x-on:mousedown.prevent x-on:click="toggle()"
                            x-bind:class="{ 'is-on': active }" x-bind:aria-pressed="active ? 'true' : 'false'"
                            title="Seçili kelimeyi vurgula (Ctrl + I)">
                        <span aria-hidden="true">✦</span> Vurgula
                    </button>
                    <span class="yc-emph-tip" x-show="tip" x-cloak x-text="tip"></span>
                </div>
            <?php } ?>
            <div class="yc-emph-box">
                <div class="yc-emph-ph" aria-hidden="true" x-show="empty" x-cloak><?= filled($placeholder) ? static::starsToHtml($placeholder) : '' ?></div>
                <div x-ref="editor" wire:ignore
                     id="<?= e($id) ?>"
                     class="yc-emph-editor"
                     role="textbox"
                     aria-multiline="<?= $multiline ? 'true' : 'false' ?>"
                     <?php if ($this->getLabel()) { ?>aria-label="<?= e(strip_tags((string) $this->getLabel())) ?>"<?php } ?>
                     contenteditable="<?= $isDisabled ? 'false' : 'true' ?>"
                     spellcheck="true"
                     x-on:input="sync()"
                     x-on:beforeinput="beforeInput($event)"
                     x-on:keydown="keydown($event)"
                     x-on:paste.prevent="paste($event)"
                     x-on:drop.prevent
                     x-on:keyup="refresh()" x-on:mouseup="refresh()" x-on:focus="refresh()" x-on:blur="active = false; tip = ''"
                ><?= static::starsToHtml($this->getState()) ?></div>
            </div>
        </div>

        <?php $slotHtml = ob_get_clean();

        return $this->wrapEmbeddedHtml(
            $this->wrapInputHtml($slotHtml, attributes: $this->getExtraAttributeBag()->class(['fi-fo-textarea', 'yc-emph-wrap'])),
            extraWrapperAttributes: ['class' => 'fi-fo-textarea-wrp'],
        );
    }
}
