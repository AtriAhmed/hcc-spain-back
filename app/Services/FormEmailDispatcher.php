<?php

namespace App\Services;

use App\Mail\AlertMail;
use App\Mail\StudioMail;
use App\Models\EmailSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class FormEmailDispatcher
{
    public function __construct(private EmailTemplateRenderer $renderer)
    {
    }

    public function dispatch(string $event, Model $record): void
    {
        $settings = EmailSetting::snapshot()['settings'];
        $context = $this->renderer->context($event, $record, $settings);
        foreach (['internal', 'client'] as $audience) {
            $template = $settings['templates'][$event][$audience] ?? null;
            if (! $template || ! $template['enabled']) {
                continue;
            }
            $recipients = $audience === 'client'
                ? [$context['contact_email']]
                : ($template['recipients'] ?: ($event === 'saudi_applications' ? User::where('saudi', 1) : User::query())->pluck('email')->all());
            $reply = $audience === 'internal' && filter_var($context['contact_email'], FILTER_VALIDATE_EMAIL) ? $context['contact_email'] : $settings['delivery']['reply_to'];
            $rendered = $this->renderer->render($settings, $event, $audience, $settings['delivery']['locale'], $context);
            $this->deliver($recipients, $rendered, $settings['delivery'], $reply, $event);
        }
    }

    private function deliver(array $recipients, array $rendered, array $delivery, string $reply, string $event): array
    {
        $results = [];
        $recipients = array_unique(array_map(fn ($email) => strtolower(trim((string) $email)), $recipients));
        foreach ($recipients as $recipient) {
            if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            try {
                Mail::mailer('smtp')->to($recipient)->send(new StudioMail($rendered, $delivery, $reply));
                $results[$recipient] = true;
            } catch (\Throwable $primaryError) {
                try {
                    $fallback = config('mail.mailers.temp_smtp.username');
                    if (! filter_var($fallback, FILTER_VALIDATE_EMAIL)) {
                        throw $primaryError;
                    }
                    Mail::mailer('temp_smtp')->to($recipient)->send(new StudioMail($rendered, $delivery, $reply, $fallback));
                    $results[$recipient] = true;
                    $alertTo = config('mail.alert_to');
                    if (filter_var($alertTo, FILTER_VALIDATE_EMAIL)) {
                        try {
                            Mail::mailer('temp_smtp')->to($alertTo)->send(new AlertMail('Primary email delivery failed; the fallback account was used for '.$event.'.', $fallback));
                        } catch (\Throwable $alertError) {
                            Log::warning('Fallback delivery alert could not be sent.', ['event' => $event]);
                        }
                    }
                } catch (\Throwable $fallbackError) {
                    $results[$recipient] = false;
                    Log::warning('Form email could not be delivered.', ['event' => $event, 'error' => get_class($fallbackError)]);
                }
            }
        }

        return $results;
    }
}
