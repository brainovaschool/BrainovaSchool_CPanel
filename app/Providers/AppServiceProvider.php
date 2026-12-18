<?php

namespace App\Providers;

use Illuminate\Http\Request;
use App\Models\WebsiteSetup\Page;
use App\Models\SystemNotification;
use Illuminate\Support\Facades\URL;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use App\Models\WebsiteSetup\Subscribe;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Modules\MultiBranch\Entities\Branch;
use App\Models\WebsiteSetup\PageSections;
use Illuminate\Support\Facades\RateLimiter;
use Stancl\Tenancy\Events\TenancyBootstrapped;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {

        // $this->app['events']->listen(TenancyBootstrapped::class, function ($event) {
        // view()->composer('*', function ($view) {

        //     try {

        //         $subscriber = Subscribe::count();
        //         $sections   = PageSections::with('upload')->get();

        //         $sectionArr = [];
        //         foreach($sections as $section){
        //             $sectionArr[$section->key]   = $section;
        //         }

        //         $view->with([
        //             'sections'   => $sectionArr,
        //             'subscriber' => $subscriber,
        //         ]);
        //     } catch (\Exception $e) {
        //         $view->with([
        //             'sections'   => [],
        //             'subscriber' => 0,
        //         ]);
        //     }
        // });
        // });

    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // The live server has APP_DEBUG left on in production, which makes
        // barryvdh/laravel-debugbar inject its full HTML/CSS/JS panel into
        // every response — including plain-text/JSON error messages (e.g. a
        // Gemini "AI is busy" message came back with the entire debug panel
        // appended to it). Force it off in production regardless of
        // APP_DEBUG, without touching the live .env file. This does not
        // change Laravel's own debug/error-detail behavior — only the
        // debugbar's page injection — so fixing APP_DEBUG itself in .env is
        // still worth doing separately for security (it currently exposes
        // DB queries, file paths, etc. to any visitor who triggers an error).
        if (app()->environment('production') && app()->bound('debugbar')) {
            try {
                app('debugbar')->disable();
            } catch (\Throwable $e) {
                // Never let a debug-tooling call break the actual request.
            }
        }

        RateLimiter::for('web', function (Request $request) {
            return Limit::perMinute(2)->by(optional($request->user())->id ?: $request->ip());
        });

        // AppSettingController (the real "App Settings" screen configuring the
        // mobile app's home screen) renders view('mainapp::...'), but the
        // MainApp module itself is disabled, so its own ServiceProvider never
        // registers that view namespace -- "No hint path defined for [mainapp]."
        // Registering just the namespace here (not enabling the whole module,
        // which also attaches its own global view composer) fixes the crash
        // without any of that module's other side effects.
        $this->loadViewsFrom(base_path('Modules/MainApp/Resources/views'), 'mainapp');


        if (env('APP_SAAS')):

            $this->app['events']->listen(TenancyBootstrapped::class, function ($event) {
                view()->composer('*', function ($view) {
                    $view->with($this->pageSectionsAndSubscriber());
                });
            });
        else:
            view()->composer('*', function ($view) {
                $view->with($this->pageSectionsAndSubscriber());
            });

        endif;


        view()->composer(['backend.partials.header', 'parent-panel.partials.header', 'student-panel.partials.header'], function ($view) {

            try {
                // $notifications drives the dropdown list (read ones stay,
                // styled differently); $unreadNotificationsCount — a
                // separate, cheap count query, not the size of that list —
                // drives the bell's badge number.
                $notifications = SystemNotification::recentNotifications();
                $view->with([
                    'notifications' => $notifications,
                    'unreadNotificationsCount' => \Illuminate\Support\Facades\Auth::check() ? \Illuminate\Support\Facades\Auth::user()->unreadNotifications()->count() : 0,
                ]);
            } catch (\Exception $e) {
                $view->with([
                    'notifications' => [],
                    'unreadNotificationsCount' => 0,
                ]);
            }
        });

        view()->composer(['frontend.partials.footer-content'], function ($view) {
            try {
                $footer_pages = Page::where('menu_show', 'footer')->get(['id', 'name', 'slug']);

                $view->with([
                    'footer_pages' => $footer_pages
                ]);
            } catch (\Exception $e) {
                $view->with([
                    'footer_pages' => []
                ]);
            }
        });

        view()->composer(['frontend.partials.menu'], function ($view) {
            try {
                $footer_pages = Page::where('menu_show', 'header')->get(['id', 'name', 'slug']);
                $view->with([
                    'header_pages' => $footer_pages
                ]);
            } catch (\Exception $e) {
                $view->with([
                    'header_pages' => []
                ]);
            }

            try {
                // "Homeschooling" (the full-curriculum, not-yet-launched category)
                // duplicates the grade range "Online / Homeschooling" already
                // covers in its own submenu - dropped here so the nav doesn't
                // show the same grades twice.
                $program_nav = \App\Models\WebsiteSetup\ProgramCategory::where('status', 1)
                    ->where('slug', '!=', 'homeschooling')
                    ->with(['focuses' => fn ($q) => $q->where('status', 1)->orderBy('sort_order')->orderBy('name')])
                    ->orderBy('sort_order')->orderBy('name')
                    ->get();
                $view->with(['program_nav' => $program_nav]);
            } catch (\Throwable $e) {
                $view->with(['program_nav' => collect()]);
            }
        });


        if (hasModule('MultiBranch') && Schema::hasTable('branches')) {
            view()->composer(['backend.partials.header'], function ($view) {
                $branches = Branch::pluck('name', 'id');
                $view->with(['all_branches' => $branches]);
            });
        }


        if (env('APP_HTTPS') == true) {
            URL::forceScheme('https');
        }
        Paginator::useBootstrap();
    }

    /**
     * Subscribe + page sections for global view composer. Cached once per HTTP request
     * so wildcard composers do not re-query on every nested @include.
     */
    protected function pageSectionsAndSubscriber(): array
    {
        static $payload = null;
        static $requestId = null;

        $currentId = request() ? spl_object_id(request()) : null;
        if ($requestId !== $currentId) {
            $requestId = $currentId;
            $payload = null;
        }

        if ($payload !== null) {
            return $payload;
        }

        try {
            $subscriber = Subscribe::count();
            $sections = PageSections::with('upload')->get();

            $sectionArr = [];
            foreach ($sections as $section) {
                $sectionArr[$section->key] = $section;
            }

            return $payload = [
                'sections' => $sectionArr,
                'subscriber' => $subscriber,
            ];
        } catch (\Throwable $e) {
            return $payload = [
                'sections' => [],
                'subscriber' => 0,
            ];
        }
    }

}
