<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmailSettingsValidation
{
    public static function validate(array $input): array
    {
        $rules = [
            'brand' => 'required|array:name,country,email,website,phone,address,footer,logo_url,primary,accent',
            'brand.name' => 'required|string|max:150', 'brand.country' => 'required|string|max:100',
            'brand.email' => 'required|email:rfc|max:254', 'brand.website' => 'required|url:http,https|max:500',
            'brand.phone' => 'nullable|string|max:80', 'brand.address' => 'nullable|string|max:500', 'brand.footer' => 'nullable|string|max:1000',
            'brand.logo_url' => 'nullable|url:https|max:1000', 'brand.primary' => 'required|regex:/^#[a-fA-F0-9]{6}$/', 'brand.accent' => 'required|regex:/^#[a-fA-F0-9]{6}$/',
            'delivery' => 'required|array:from_name,from_address,reply_to,locale',
            'delivery.from_name' => 'required|string|max:150|not_regex:/[\r\n]/',
            'delivery.from_address' => 'required|email:rfc|max:254', 'delivery.reply_to' => 'required|email:rfc|max:254',
            'delivery.locale' => 'required|in:es,en',
            'templates' => 'required|array:'.implode(',', array_keys(EmailTemplateCatalog::events())),
        ];
        foreach (EmailTemplateCatalog::events() as $event => $meta) {
            $audiences = array_values(array_filter(['internal', 'client'], fn ($a) => isset($meta[$a])));
            $rules['templates.'.$event] = 'required|array:'.implode(',', $audiences);
            foreach ($audiences as $audience) {
                $path = 'templates.'.$event.'.'.$audience;
                $rules[$path] = 'required|array:enabled,recipients,locales';
                $rules[$path.'.enabled'] = 'required|boolean';
                $rules[$path.'.recipients'] = 'present|array|max:20';
                $rules[$path.'.recipients.*'] = 'bail|required|string|email:rfc|max:254|distinct:ignore_case';
                $rules[$path.'.locales'] = 'required|array:es,en';
                foreach (['es', 'en'] as $locale) {
                    $p = $path.'.locales.'.$locale;
                    $rules[$p] = 'required|array:subject,preheader,heading,body,cta,reason,show_message,fields';
                    $rules[$p.'.subject'] = 'required|string|max:250|not_regex:/[\r\n]/';
                    $rules[$p.'.heading'] = 'required|string|max:250';
                    foreach (['preheader' => 500, 'body' => 10000, 'cta' => 150, 'reason' => 3000] as $field => $max) {
                        $rules[$p.'.'.$field] = 'present|nullable|string|max:'.$max;
                    }
                    $rules[$p.'.show_message'] = 'required|boolean';
                    $rules[$p.'.fields'] = 'present|array|max:25';
                    $rules[$p.'.fields.*'] = 'required|array:key,label';
                    $rules[$p.'.fields.*.key'] = ['bail', 'required', 'string', Rule::in(EmailTemplateCatalog::variables($event)), 'distinct'];
                    $rules[$p.'.fields.*.label'] = 'present|nullable|string|max:100';
                }
            }
        }
        $validated = Validator::make($input, $rules)->validate();
        $errors = [];
        foreach ($validated['templates'] as $event => &$audiences) {
            foreach ($audiences as $audience => &$template) {
                $template['enabled'] = (bool) $template['enabled'];
                $template['recipients'] = array_map(fn ($email) => strtolower(trim($email)), $template['recipients']);
                foreach ($template['locales'] as $locale => &$content) {
                    foreach (['subject', 'heading', 'preheader', 'body', 'cta', 'reason'] as $field) {
                        $content[$field] = $content[$field] ?? '';
                        preg_match_all('/{{\s*([^{}]+?)\s*}}/u', $content[$field], $matches);
                        foreach ($matches[1] as $variable) {
                            if (! in_array(trim($variable), EmailTemplateCatalog::variables($event), true)) {
                                $errors["templates.$event.$audience.locales.$locale.$field"] = 'Unknown variable: {{'.trim($variable).'}}';
                            }
                        }
                        $rest = preg_replace('/{{\s*[^{}]+?\s*}}/u', '', $content[$field]);
                        if (str_contains($rest, '{{') || str_contains($rest, '}}')) {
                            $errors["templates.$event.$audience.locales.$locale.$field"] = 'Use complete variables, for example {{company_name}}.';
                        }
                    }
                    $content['show_message'] = (bool) $content['show_message'];
                }
                unset($content);
            }
            unset($template);
        }
        unset($audiences);
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $validated;
    }
}
