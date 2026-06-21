<?php declare(strict_types=1);
namespace Webkernel\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Livewire\Blaze\Blaze;

class ViewPathsAndComponents
{
    public function __construct(protected Application $app) {}

    public function boot(): void
    {
        // --- Load Views ---
        $quickTouchViewsPath     = WEBKERNEL_PATH . '/Base/QuickTouch';
        $webkernelViewsPath      = webkernel_package('codebase', 'includes/resources/views');
        $webkernelComponentsPath = webkernel_package('codebase', 'includes/resources/views/components');
        $svgExportPath           = WEBKERNEL_UPPERPATH . '/resources/export-svg';

        app('view')->addNamespace('webkernel', $webkernelViewsPath);
        app('view')->addNamespace('webkernel-quick-touch', $quickTouchViewsPath);

        // --- Blade Components Namespace ---
        Blade::componentNamespace('Webkernel\\View\\Components', 'webkernel');
        Blade::anonymousComponentPath($webkernelComponentsPath, 'webkernel');


        // --- Global fallback: try "prefix::name.index" if view doesn't exist ---
        View::composer('*', function ($view): void {
            $name = $view->getName();
            if (!view()->exists($name)) {
                $indexName = $name . '.index';
                if (view()->exists($indexName)) {
                    $view->name($indexName);
                }
            }
        });

        // --- Custom View Finder ---
        $this->app->bind('view.finder', fn(array $app): \Webkernel\Providers\IndexAwareViewFinder => new IndexAwareViewFinder(
            $app['files'],
            $app['config']['view.paths']
        ));

        // --- Blaze Optimization ---
        if ($this->app->bound('blaze')) {
            Blaze::optimize()
                ->in($svgExportPath, compile: true, memo: false, fold: false)
                ->in($webkernelComponentsPath, compile: true, memo: false, fold: false);
        }

       // Blaze::debug();
    }
}
