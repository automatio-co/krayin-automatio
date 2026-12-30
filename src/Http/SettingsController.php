<?php

namespace Automatio\Krayin\Http;

use Automatio\Krayin\Agent\AutomatioException;
use Automatio\Krayin\Agent\Client;
use Automatio\Krayin\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SettingsController extends Controller
{
    public function index(): View
    {
        $this->allow();

        return view('automatio::settings', ['ready' => Settings::key() !== '', 'keysUrl' => Client::KEYS_URL]);
    }

    /** Tests the key before it is kept. The test is free. */
    public function store(Request $request): RedirectResponse
    {
        $this->allow();
        $key = trim((string) $request->input('api_key'));

        if ($key === '') {
            return back()->with('error', trans('automatio::app.settings.empty'));
        }

        try {
            $about = (new Client($key, null, 'krayin-automatio/1.0.0'))->key();
        } catch (AutomatioException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (($about['capabilities']['agent']['granted'] ?? true) === false) {
            return back()->with('error', trans('automatio::app.settings.no-agent'));
        }

        Settings::save($key);

        return back()->with('success', trans('automatio::app.settings.saved'));
    }

    public function destroy(): RedirectResponse
    {
        $this->allow();
        Settings::forget();

        return back()->with('success', trans('automatio::app.settings.removed'));
    }

    private function allow(): void
    {
        abort_unless(bouncer()->hasPermission('settings.other_settings.automatio'), 403);
    }
}
