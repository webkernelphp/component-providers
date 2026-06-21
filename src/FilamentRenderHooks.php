<?php declare(strict_types=1);

namespace Webkernel\Providers;

use Filament\Forms\View\FormsIconAlias;
use Filament\Support\Facades\FilamentView;
use Filament\Support\Facades\FilamentIcon;
use Filament\View\PanelsIconAlias;
use Filament\View\PanelsRenderHook;
use Filament\View\PanelsRenderHook as Hook;
use Webkernel\View\RenderHooks;
//use Webkernel\Base\QuickTouch\QuickTouch;

/**
 * Manages render hooks for Filament panels including layout CSS, auth pages,
 * icons, form hooks, and user privilege banners.
 */
class FilamentRenderHooks
{
    /**
     * Boot all render hooks and initialize components.
     */
    public function boot(): void
    {
        $this->registerLayoutCss();
        $this->registerAuthPageCss();
        $this->registerIcons();
        $this->registerAuthFormHooks();

        // --- Add a banner to the top of the page for priviledged users. -----
      //  $this->registerPrivilegesUsersBanners();

        // --- Boot QuickTouch component (render-hook + view data) ------------
       // QuickTouch::bootQuickTouch();
    }

    /**
     * Register render hooks for privilege user banners displayed at top of page.
     * Shows warnings for missing owner and external collaborator sessions.
     */
    private function registerPrivilegesUsersBanners(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::TOPBAR_BEFORE,
            function (): string {
                $users   = webkernel()->users();
                $current = $users->current();

                if ($current === null) {
                    return '';
                }
                $callouts = [];
                if (!$users->hasOwner()) {
                    $callouts[] = [
                        'id'           => 'wkt-no-owner',
                        'type'         => 'danger',
                        'title'        => 'This instance has no owner',
                        'action_icon'  => 'user',
                        'action_label' => 'Invite the owner',
                        'action_url'   => url('filament.admin.pages.settings'),
                        'closeable'    => false,
                        'rounded'      => false,
                        'logo_url'     => webkernelBrandingUrl('webkernel-favicon'),
                    ];
                }

                if ($current->isExternal()) {
                    $name  = filament()->auth()->user()->name;
                    $level = $current->getPrivilegeLevel()?->label() ?? 'External';
                    $callouts[] = [
                        'id'        => 'wkt-external-' . $current->getKey(),
                        'type'      => 'warning',
                        'title'     => 'External collaborator session.',
                        'message'   => "Logged in as {$name} ({$level}). Some actions may be restricted.",
                        'closeable' => false,
                    ];
                }
                if (empty($callouts)) {
                    return '';
                }
                return view('webkernel::elements.callout', [
                    'callouts' => $callouts,
                ])->render();
            }
        );
    }

    /**
     * Register layout CSS hook for body start.
     * Handles sidebar collapsibility styling for desktop views.
     */
    private function registerLayoutCss(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_START,
            fn(): string => view('webkernel::panels.layout.css', [
                'sidebarKeepsBackground' => filament()->isSidebarCollapsibleOnDesktop(),
            ])->render(),
        );
    }

    /**
     * Register auth page CSS hook for styles after head.
     * Injects background images for login, register, and password reset pages.
     * Uses custom render hooks to allow per-app overrides.
     */
    private function registerAuthPageCss(): void
    {
        $authPaths = ['login', 'register', 'password-reset'];

        if (!str(request()->path())->contains($authPaths)) {
            return;
        }

        FilamentView::registerRenderHook(
            PanelsRenderHook::STYLES_AFTER,
            function (): string {
                $bgLight = (string) FilamentView::renderHook(RenderHooks::AUTH_BG_LIGHT);
                $bgDark  = (string) FilamentView::renderHook(RenderHooks::AUTH_BG_DARK);

                if (trim($bgLight) === '') {
                    $bgLight = webkernel_branding_url('webkernel-bg-login-light');
                }
                if (trim($bgDark) === '') {
                    $bgDark = webkernel_branding_url('webkernel-bg-login-dark');
                }

                return view('webkernel::panels.auth.css', [
                    'bgLight' => $bgLight,
                    'bgDark'  => $bgDark,
                ])->render();
            },
        );
    }

    /**
     * Register Filament icon aliases for panels and forms.
     * Maps semantic aliases to icon names.
     */
    private function registerIcons(): void
    {
        if (!class_exists(FilamentIcon::class)) {
            return;
        }

        FilamentIcon::register([
            PanelsIconAlias::GLOBAL_SEARCH_FIELD                       => 'search',
            PanelsIconAlias::TOPBAR_OPEN_DATABASE_NOTIFICATIONS_BUTTON => 'bell',
            FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_CLONE          => 'clipboard',
            FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_DELETE         => 'trash-2',
            PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON                   => 'panel-right-open',
            PanelsIconAlias::SIDEBAR_EXPAND_BUTTON                     => 'panel-left-open',
        ]);
    }

    /**
     * Register theme switcher component after auth forms.
     * Applies to login, register, and password reset forms.
     */
    private function registerAuthFormHooks(): void
    {
        collect([
            Hook::AUTH_LOGIN_FORM_AFTER,
            Hook::AUTH_REGISTER_FORM_AFTER,
            Hook::AUTH_PASSWORD_RESET_RESET_FORM_AFTER,
            Hook::AUTH_PASSWORD_RESET_REQUEST_FORM_AFTER,
        ])->each(fn (string $hook) => FilamentView::registerRenderHook(
            $hook,
            fn (): string => static::renderAuthRegisterFormAfter(),
        ));
    }

    /**
     * Render theme switcher component for auth forms.
     * Wraps switcher with inline styles and max-width constraint.
     */
    public static function renderAuthRegisterFormAfter(): string
    {
        $renderSwitcher = view('filament-panels::components.theme-switcher.index')->render();
        return "<div style='margin-top: 0rem; padding: 0 1rem; max-width: 384px; margin-inline: auto;'>{$renderSwitcher}</div>";
    }
}
