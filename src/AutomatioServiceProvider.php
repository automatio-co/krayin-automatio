<?php

namespace Automatio\Krayin;

use Automatio\Krayin\Agent\Client;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AutomatioServiceProvider extends ServiceProvider
{
    /** The places of the panel: the event of the page, the kind of record and its name in the event. */
    private const PLACES = [
        'admin.leads.view.activities.before' => 'lead',
        'admin.contact.persons.view.right.before' => 'person',
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/acl.php', 'acl');
        $this->mergeConfigFrom(__DIR__.'/../config/menu.php', 'menu.admin');

        $this->app->bind(Client::class, fn () => new Client(Settings::key(), null, 'krayin-automatio/1.0.0'));
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'automatio');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'automatio');

        Route::middleware(['web', 'admin_locale', 'user'])
            ->prefix(config('app.admin_path'))
            ->group(__DIR__.'/../routes/web.php');

        foreach (self::PLACES as $event => $type) {
            Event::listen($event, function ($page) use ($type) {
                $record = $page->getParam($type);

                if ($record && bouncer()->hasPermission('automatio')) {
                    $page->addTemplate(view('automatio::panel', Panel::data($type, $record))->render());
                }
            });
        }
    }
}
