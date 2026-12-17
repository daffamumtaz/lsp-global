<?php

namespace App\Providers\Filament;

use App\Filament\GalleryQuickCreatePlugin;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\EditAccount;
use App\Filament\Resources\Assessors\AssessorResource;
use App\Filament\Resources\CertificationSchemes\CertificationSchemeResource;
use App\Filament\Resources\GalleryItems\GalleryItemResource;
use App\Filament\Resources\Tuks\TukResource;
use App\Http\Middleware\EnforceSingleSession;
use App\Models\SitePage;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Theme;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use JohnRivera7\FilamentWidgetGrid\FilamentWidgetGridPlugin;
use Leek\FilamentRightClick\FilamentRightClickPlugin;
use Martin6363\SidebarResize\SidebarResizePlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->profile(EditAccount::class)
            ->databaseTransactions()
            ->brandName(fn (): string => SitePage::identityContent()['brand_name'])
            ->brandLogo(fn (): string => filled($path = SitePage::identityContent()['logo_path']) ? Storage::disk('public')->url($path) : asset('admin-logo.png'))
            ->darkModeBrandLogo(fn (): string => asset('admin-logo-dark.png'))
            ->favicon(static function (): string {
                $path = SitePage::identityContent()['admin_favicon_path'];
                if (filled($path)) {
                    $url = Storage::disk('public')->url($path);
                    $version = Storage::disk('public')->exists($path) ? Storage::disk('public')->lastModified($path) : null;

                    return $version ? "{$url}?v={$version}" : $url;
                }

                $local = public_path('admin-favicon.png');

                return asset('admin-favicon.png').(is_file($local) ? '?v='.filemtime($local) : '');
            })
            ->brandLogoHeight('44px')
            ->sidebarWidth('272px')
            ->sidebarFullyCollapsibleOnDesktop()
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.single-session-modal'))
            ->theme(Theme::make('app')->html(static fn (): string => asset('css/filament/admin/theme.css').'?v='.(is_file(public_path('css/filament/admin/theme.css')) ? filemtime(public_path('css/filament/admin/theme.css')) : '1')))
            ->navigationGroups(['Administrasi', 'Konten Website', 'Data Sertifikasi'])
            ->userMenuItems([Action::make('website')->label('Buka website')->icon('heroicon-o-arrow-top-right-on-square')->url(static fn (): string => route('public.home'))->openUrlInNewTab()])
            ->plugins([
                GalleryQuickCreatePlugin::make()->label('Tambah')->includes([CertificationSchemeResource::class, GalleryItemResource::class, TukResource::class, AssessorResource::class])->sortBy('navigation')->alwaysShowModal()->modalWidths('5xl'),
                SidebarResizePlugin::make()->minWidth(80)->maxWidth(440),
                FilamentRightClickPlugin::make(),
                FilamentWidgetGridPlugin::make()->columns(12)->templates(false)
                    ->canCustomize(fn (): bool => Gate::allows('manage-admin'))
                    ->canManageDefaults(fn (): bool => false)
                    ->canShareTemplates(fn (): bool => false)
                    ->canViewWidget(fn (string $widget): bool => Gate::allows('manage-admin') && in_array($widget, Dashboard::WIDGETS, true)),
            ])
            ->dragAndScroll()
            ->colors([
                'primary' => array_replace(Color::hex('#2896d3'), [600 => '#2896d3', 700 => '#1576b5']),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                EnforceSingleSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
