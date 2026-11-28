<?php

namespace App\Http\Controllers;

use App\Models\EmailSetting;
use App\Services\EmailTemplateRenderer;
use App\Support\EmailSettingsValidation;
use App\Support\EmailTemplateCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmailSettingsController extends Controller
{
    private function authorizeSettings(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && (int) $user->role === 1, 403, 'You do not have permission to manage email settings.');
    }

    public function index(Request $request)
    {
        $this->authorizeSettings($request);
        $events = [];
        foreach (EmailTemplateCatalog::events() as $key => $event) {
            $events[$key] = ['name' => $event['name'], 'audiences' => array_values(array_filter(['internal', 'client'], fn ($a) => isset($event[$a]))), 'variables' => EmailTemplateCatalog::variables($key)];
        }

        return response()->json(EmailSetting::snapshot() + [
            'defaults' => EmailTemplateCatalog::defaults(), 'events' => $events,
            'labels' => ['es' => EmailTemplateCatalog::labels('es'), 'en' => EmailTemplateCatalog::labels('en')],
        ]);
    }

    public function update(Request $request)
    {
        $this->authorizeSettings($request);
        $request->validate(['settings' => 'required|array', 'version' => 'required|integer|min:0']);
        $settings = EmailSettingsValidation::validate($request->input('settings'));
        DB::transaction(function () use ($request, $settings) {
            $record = EmailSetting::where('id', 1)->lockForUpdate()->first();
            $version = $record ? $record->version : 0;
            abort_if($version !== $request->integer('version'), 409, 'Email settings were changed by someone else. Reload the saved settings before saving again.');
            if (! $record) {
                $record = new EmailSetting(['id' => 1]);
            }
            $record->settings = $settings;
            $record->version = $version + 1;
            $record->save();
        }, 3);

        return response()->json(EmailSetting::snapshot() + ['message' => 'Email settings saved.']);
    }

    public function preview(Request $request, EmailTemplateRenderer $renderer)
    {
        $this->authorizeSettings($request);
        $request->validate(['settings' => 'required|array', 'event' => ['required', Rule::in(array_keys(EmailTemplateCatalog::events()))], 'audience' => 'required|in:internal,client', 'locale' => 'required|in:es,en']);
        $settings = EmailSettingsValidation::validate($request->input('settings'));
        $event = $request->input('event');
        $audience = $request->input('audience');
        $locale = $request->input('locale');
        abort_unless(isset($settings['templates'][$event][$audience]), 422, 'This email type is not available for the selected audience.');
        $preview = $renderer->render($settings, $event, $audience, $locale);
        $source = $renderer->render($settings, $event, $audience, $locale, [], true);

        return response()->json($preview + ['source_html' => $source['html'], 'source_text' => $source['text']]);
    }
}
