<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Auth\LoginCodeAuthentication;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Support\Nav;
use App\Filament\Widgets\LatestMessages;
use App\Filament\Widgets\SiteContents;
use App\Filament\Widgets\TodayAgenda;
use App\Filament\Widgets\Welcome;
use App\Models\Page;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('yonetim')
            ->login(Login::class)
            // girişte e-postaya 6 haneli kod (site e-postası ayarlanıp denendiyse); kod girilen tarayıcı 30 gün hatırlanır
            ->multiFactorAuthentication([LoginCodeAuthentication::make()])
            ->passwordReset()
            ->profile(isSimple: false)
            ->brandName('Yelda Cumalıoğlu')
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.4rem')
            ->favicon(asset('favicon.svg'))
            ->colors([
                // marka bordosu (#6E1A1F) 600 tonunda: butonlar bordo zemin + beyaz yazı olur
                // (Color::hex paleti bordoyu açık tonlara yayıyor, butonlar somon pembesi çıkıyordu)
                'primary' => [
                    50 => 'oklch(0.972 0.012 22.3)',
                    100 => 'oklch(0.94 0.028 22.3)',
                    200 => 'oklch(0.885 0.055 22.3)',
                    300 => 'oklch(0.8 0.095 22.3)',
                    400 => 'oklch(0.68 0.14 22.3)',
                    500 => 'oklch(0.52 0.15 22.3)',
                    600 => 'oklch(0.361 0.117 22.3)',
                    700 => 'oklch(0.32 0.105 22.3)',
                    800 => 'oklch(0.28 0.09 22.3)',
                    900 => 'oklch(0.24 0.075 22.3)',
                    950 => 'oklch(0.18 0.055 22.3)',
                ],
                'gray' => Color::Stone,
                'warning' => Color::hex('#A8864A'),
            ])
            ->font('Inter')
            ->maxContentWidth(Width::SevenExtraLarge)
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications(false)
            ->unsavedChangesAlerts()
            ->spa()
            // menü sitenin içindekiler sırasını izler (bkz. Nav); sistem araçları en altta, kapalı
            ->navigationGroups(array_map(
                fn (string $group) => NavigationGroup::make($group)->collapsed($group === Nav::SYSTEM),
                Nav::ORDER,
            ))
            ->navigationItems([
                NavigationItem::make('Siteyi görüntüle')
                    ->url(fn () => url('/'), shouldOpenInNewTab: true)
                    ->icon('heroicon-o-globe-alt')
                    ->sort(0),
                // ana sayfanın blokları: en sık düzenlenen sayfa tek tıkla açılır
                NavigationItem::make('Ana sayfa')
                    ->icon('heroicon-o-squares-2x2')
                    ->url(fn () => ($home = Page::homePage()) ? PageResource::getUrl('edit', ['record' => $home]) : PageResource::getUrl())
                    ->isActiveWhen(fn () => PageResource::isEditingHome())
                    ->visible(fn () => PageResource::canAccess())
                    ->sort(1),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([Welcome::class, TodayAgenda::class, SiteContents::class, LatestMessages::class])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => Blade::render('<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&display=swap" rel="stylesheet"><style>.fi-simple-header-heading,.fi-header-heading{font-family:"Cormorant Garamond",serif;font-weight:500;letter-spacing:-.01em;font-size:2rem}</style>'))
            // giriş / şifre sayfaları: altın noktalardan portreli sahne ve site atmosferinde form (yalnızca oturum açılmamışken)
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => auth()->check() ? '' : Blade::render("@vite(['resources/css/admin-login.css', 'resources/js/admin-login.js'])"))
            // oturum açıkken panel düzeltmeleri (koyu tema simgesi, açık zemin logo önizlemesi)
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => auth()->check() ? Blade::render("@vite(['resources/css/admin.css', 'resources/js/admin.js'])") : '')
            // SPA koruması: panel dışına (siteye) giden bir geçiş sayfa yeniden yüklenerek yapılır. Aksi halde sitenin
            // CSS'i panelin <head>'inde kalır ve geri dönünce panel bozuk görünür (yenileyince düzelirdi).
            ->renderHook(PanelsRenderHook::BODY_END, fn () => new HtmlString('<script>(function () {
                if (window.__ycSpaGuard) return; window.__ycSpaGuard = true;
                var base = '.json_encode('/'.trim(Filament::getCurrentPanel()?->getPath() ?? 'yonetim', '/')).';
                var inPanel = function (u) { var p = u.pathname; return p === base || p.indexOf(base + "/") === 0 || p.indexOf("/livewire") === 0; };
                document.addEventListener("alpine:navigate", function (e) {
                    var u = e.detail && e.detail.url; if (!u || inPanel(u)) return;
                    e.preventDefault();
                    if (e.detail.history) window.location.reload(); else window.location.assign(u.href || String(u));
                });
            })();</script>'))
            ->renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, fn () => auth()->check() ? '' : view('filament.login-stage'))
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, fn () => view('filament.login-after'))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
