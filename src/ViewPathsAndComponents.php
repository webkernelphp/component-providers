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
        $webkernelViewsPath      = webkernel_package('codebase', 'includes/resources/views');
        $webkernelComponentsPath = webkernel_package('codebase', 'includes/resources/views/components');

        app('view')->addNamespace('webkernel', $webkernelViewsPath);

        // --- Blade Components Namespace ---
        // (no Webkernel\View\Components classes yet; keep for forward compat)
        // Blade::componentNamespace('Webkernel\\View\\Components', 'webkernel');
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
        $this->app->bind('view.finder', fn($app): \Webkernel\Providers\IndexAwareViewFinder => new IndexAwareViewFinder(
            $app['files'],
            $app['config']['view.paths']
        ));

        // --- Blaze Optimization (only for existing component paths) ---
        if ($this->app->bound('blaze') && is_dir($webkernelComponentsPath)) {
            Blaze::optimize()
                ->in($webkernelComponentsPath, compile: true, memo: false, fold: false);
        }

       // Blaze::debug();
    }
}
