<?php

namespace App\Services;

use App\Support\EmailTemplateCatalog;
use App\Support\EmailFlag;
use Illuminate\Database\Eloquent\Model;

class EmailTemplateRenderer
{
    public function context(string $event, Model $record, array $settings): array
    {
        $saudi = $event === 'saudi_applications';
        $context = [
            'company_name' => $saudi ? $record->coName : ($record->company ?? $record->manufacturer ?? $record->name ?? '—'),
            'contact_name' => $saudi ? $record->cPerson : ($record->name ?? $record->manufacturer ?? '—'),
            'contact_email' => $saudi ? $record->cEmail : ($record->email ?? ''),
            'contact_phone' => $saudi ? $record->cPhone : ($record->tel ?? ''),
            'form_type' => EmailTemplateCatalog::eventName($event, $settings['delivery']['locale']),
            'submission_date' => $record->created_at ? $record->created_at->format('d-m-Y H:i') : now()->format('d-m-Y H:i'),
            'application_reference' => 'HCC-'.strtoupper(str_replace('_', '-', $event)).'-'.$record->getKey(),
            'message' => $record->explanation ?? $record->question ?? $record->feedback ?? $record->complaint ?? $record->remark ?? '',
            'office_address' => $record->office_address ?? '', 'factory_address' => $record->factory_address ?? '',
            'position' => $record->position ?? '', 'country' => $record->country ?? '', 'used_in' => $record->used_in ?? '',
            'company_address' => $record->coAddress ?? '', 'registration_number' => $record->regNB ?? '',
            'activity' => $record->activity ?? '', 'employees' => $record->empNB ?? '', 'quality_certification' => $record->qualCertif ?? '',
            'attachment_url' => $record->image ? url($record->image) : '',
            'product_document_url' => $record->prodReg ? url($record->prodReg) : '',
            'factory_document_url' => $record->facCertif ? url($record->facCertif) : '',
        ];
        $context['submission_details'] = '';

        return $context;
    }

    public function render(array $settings, string $event, string $audience, string $locale, array $context = [], bool $export = false): array
    {
        $brand = $settings['brand'];
        $template = $settings['templates'][$event][$audience]['locales'][$locale];
        $labels = EmailTemplateCatalog::labels($locale);
        $sample = ['company_name' => 'Demo Foods SL', 'contact_name' => 'Sara El Amrani', 'contact_email' => 'sara@demofoods.example', 'contact_phone' => '+34 900 000 000', 'form_type' => EmailTemplateCatalog::eventName($event, $locale), 'submission_date' => '19-11-2026 10:30', 'application_reference' => 'HCC-2026-0042', 'message' => 'We would like to certify our new product line.', 'submission_details' => 'Please contact us for further information.', 'office_address' => 'Calle Ejemplo 10, Alicante', 'factory_address' => 'Calle de la Industria 2, Alicante', 'position' => 'Quality manager', 'country' => 'Spain', 'used_in' => 'Product packaging', 'company_address' => 'Calle Ejemplo 10, Alicante', 'registration_number' => '12345678', 'activity' => 'Food manufacturing', 'employees' => '45', 'quality_certification' => 'ISO 22000'];
        if ($export) {
            $context = array_combine(EmailTemplateCatalog::variables($event), array_map(fn ($key) => '{{'.$key.'}}', EmailTemplateCatalog::variables($event)));
        } else {
            $context = $context ? array_merge(array_fill_keys(EmailTemplateCatalog::variables($event), ''), $context) : $sample;
        }
        $context = array_merge($context, ['bureau_name' => $brand['name'], 'bureau_country' => $brand['country'], 'bureau_email' => $brand['email'], 'bureau_website' => $brand['website'], 'bureau_phone' => $brand['phone'] ?? '']);
        $path = EmailTemplateCatalog::events()[$event]['path'] ?? 'certificates';
        if (! $export) {
            $context['cta_url'] = $audience === 'internal' ? rtrim($brand['website'], '/').'/admin/'.$path : rtrim($brand['website'], '/').'/'.$locale.'/contact/information';
        }
        $replace = fn ($text) => preg_replace_callback('/{{\s*([a-z_]+)\s*}}/u', fn ($match) => (string) ($context[$match[1]] ?? ''), (string) $text);
        $subject = mb_substr(str_replace(["\r", "\n"], ' ', $replace($template['subject'])), 0, 250);
        $rows = [];
        foreach ($template['fields'] as $field) {
            $value = (string) ($context[$field['key']] ?? '');
            $rows[] = ['label' => $field['label'] ?: ($labels[$field['key']] ?? $field['key']), 'value' => $value ?: '—', 'url' => str_ends_with($field['key'], '_url') ? $this->safeUrl($value, $export) : ''];
        }
        $data = ['flagUrl' => EmailFlag::source($export), 'flagWidth' => EmailFlag::WIDTH, 'flagHeight' => EmailFlag::HEIGHT, 'flagLabel' => EmailFlag::LABEL, 'brand' => $brand, 'locale' => $locale, 'labels' => $labels, 'audience' => $audience, 'subject' => $subject, 'heading' => $replace($template['heading']), 'preheader' => $replace($template['preheader']), 'paragraphs' => array_values(array_filter(preg_split('/\R\s*\R/u', $replace($template['body'])), fn ($p) => trim($p) !== '')), 'rows' => $rows, 'message' => $template['show_message'] ? (string) ($context['message'] ?? '') : '', 'cta' => $replace($template['cta']), 'ctaUrl' => $this->safeUrl($context['cta_url'] ?? '', $export), 'reason' => $replace($template['reason']), 'logoUrl' => $this->safeUrl($brand['logo_url'] ?? '')];
        $text = implode("\n\n", array_filter([$data['heading'], implode("\n\n", $data['paragraphs']), implode("\n", array_map(fn ($row) => $row['label'].': '.$row['value'], $rows)), $data['message'], $data['cta'] ? $data['cta'].': '.$data['ctaUrl'] : '', $data['reason'], $brand['name'], implode("\n", array_filter([$brand['address'] ?? '', $brand['phone'] ?? '', $brand['email'], $brand['website'], $brand['footer'] ?? '']))]));

        return ['subject' => $subject, 'html' => view('mail.studio', $data)->render(), 'text' => $text];
    }

    private function safeUrl(string $value, bool $export = false): string
    {
        if ($export && preg_match('/^{{[a-z_]+}}$/', $value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($value, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true) ? $value : '';
    }
}
