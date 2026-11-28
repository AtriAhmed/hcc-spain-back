<?php

namespace App\Support;

class EmailTemplateCatalog
{
    public static function events(): array
    {
        return [
            'applications' => ['name' => 'Certification applications', 'name_es' => 'Solicitud de certificación', 'internal' => 'certification_application', 'client' => 'application_received', 'path' => 'applies', 'fields' => ['application_reference', 'company_name', 'contact_name', 'contact_email', 'contact_phone', 'office_address', 'factory_address', 'submission_date']],
            'questions' => ['name' => 'Enquiries', 'name_es' => 'Solicitud de información', 'internal' => 'certification_inquiry', 'client' => 'inquiry_received', 'path' => 'questions', 'fields' => ['contact_name', 'contact_email', 'contact_phone', 'submission_date']],
            'checks' => ['name' => 'Certificate checks', 'name_es' => 'Verificación de certificado', 'internal' => 'contact_form', 'client' => 'inquiry_received', 'path' => 'checks', 'fields' => ['company_name', 'contact_name', 'contact_email', 'position', 'country', 'used_in', 'attachment_url', 'submission_date']],
            'feedbacks' => ['name' => 'Feedback', 'name_es' => 'Comentarios', 'internal' => 'contact_form', 'client' => 'inquiry_received', 'path' => 'feedbacks', 'fields' => ['contact_name', 'contact_email', 'submission_date']],
            'complaints' => ['name' => 'Complaints', 'name_es' => 'Reclamación', 'internal' => 'contact_form', 'client' => 'inquiry_received', 'path' => 'complaints', 'fields' => ['contact_name', 'contact_email', 'submission_date']],
            'saudi_applications' => ['name' => 'Saudi applications', 'name_es' => 'Solicitud para Arabia Saudí', 'internal' => 'certification_application', 'client' => 'application_received', 'path' => 'saudi-applies', 'fields' => ['application_reference', 'company_name', 'company_address', 'registration_number', 'activity', 'employees', 'contact_name', 'contact_email', 'contact_phone', 'quality_certification', 'product_document_url', 'factory_document_url', 'submission_date']],
        ];
    }

    public static function eventName(string $event, string $locale): string
    {
        return self::events()[$event][$locale === 'es' ? 'name_es' : 'name'];
    }

    public static function reference(): array
    {
        static $reference;

        return $reference ??= json_decode(file_get_contents(resource_path('email/spain-reference.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function labels(string $locale): array
    {
        $extra = [
            'en' => ['office_address' => 'Head office address', 'factory_address' => 'Factory address', 'position' => 'Position', 'country' => 'Country', 'used_in' => 'Certificate found or used in', 'attachment_url' => 'Attached file', 'company_address' => 'Company address', 'registration_number' => 'Registration number', 'activity' => 'Activity', 'employees' => 'Employees', 'quality_certification' => 'Quality certification', 'product_document_url' => 'Product registration document', 'factory_document_url' => 'Factory certification document'],
            'es' => ['office_address' => 'Dirección de la sede', 'factory_address' => 'Dirección de la fábrica', 'position' => 'Cargo', 'country' => 'País', 'used_in' => 'Dónde se encontró o utilizó el certificado', 'attachment_url' => 'Archivo adjunto', 'company_address' => 'Dirección de la empresa', 'registration_number' => 'Número de registro', 'activity' => 'Actividad', 'employees' => 'Número de empleados', 'quality_certification' => 'Certificación de calidad', 'product_document_url' => 'Documento de registro de productos', 'factory_document_url' => 'Documento de certificación de la fábrica'],
        ];

        return array_merge(self::reference()['labels'][$locale], $extra[$locale]);
    }

    public static function variables(string $event): array
    {
        return array_values(array_unique(array_merge(['bureau_name', 'bureau_country', 'bureau_email', 'bureau_website', 'bureau_phone', 'company_name', 'contact_name', 'contact_email', 'contact_phone', 'form_type', 'submission_date', 'application_reference', 'message', 'submission_details', 'cta_url'], self::events()[$event]['fields'])));
    }

    public static function defaults(): array
    {
        $result = [
            'brand' => ['name' => 'Halal Correct Spain', 'country' => 'Spain', 'email' => 'spain@halalcorrect.com', 'website' => 'https://halalcorrectspain.com', 'phone' => '+34 625 21 04 50', 'address' => "Antigua Casa del mar, Av. Perfecto Palacio de la Fuente, 1\n03003 Alicante, Alicante, Spain", 'footer' => 'Halal Correct Certification — oficina España.', 'logo_url' => '', 'primary' => '#0B6B3A', 'accent' => '#B3202A'],
            'delivery' => ['from_name' => 'Halal Correct Spain', 'from_address' => config('mail.from.address') ?: 'spain@halalcorrect.com', 'reply_to' => 'spain@halalcorrect.com', 'locale' => 'es'],
            'templates' => [],
        ];
        foreach (self::events() as $key => $event) {
            foreach (['internal', 'client'] as $audience) {
                $template = ['enabled' => $audience === 'internal', 'recipients' => [], 'locales' => []];
                foreach (['es', 'en'] as $locale) {
                    $source = $event[$audience];
                    $content = self::reference()['content'][$locale][$source];
                    $definition = collect(self::reference()['templates'])->firstWhere('id', $source);
                    if (in_array($key, ['questions', 'checks', 'feedbacks', 'complaints'])) {
                        $content['subject'] = str_replace('{{company_name}}', '{{contact_name}}', $content['subject']);
                    }
                    if (in_array($key, ['checks', 'feedbacks', 'complaints'])) {
                        if ($audience === 'internal') {
                            $content['subject'] = '[{{bureau_name}}] '.self::eventName($key, $locale).' — {{contact_name}}';
                            $content['heading'] = ($locale === 'es' ? 'Nuevo envío: ' : 'New submission: ').self::eventName($key, $locale);
                            $content['body'] = $locale === 'es' ? 'Se ha recibido un nuevo mensaje a través del formulario {{form_type}} del sitio web de {{bureau_name}}.' : 'A new submission was received through the {{form_type}} form on the {{bureau_name}} website.';
                        } else {
                            $content['subject'] = $locale === 'es' ? 'Hemos recibido su mensaje — {{bureau_name}}' : 'We received your submission — {{bureau_name}}';
                            $content['heading'] = $locale === 'es' ? 'Hemos recibido su mensaje' : 'Your submission has been received';
                            $content['body'] = $locale === 'es' ? "Hola {{contact_name}},\n\nHemos recibido su mensaje. Un miembro del equipo de {{bureau_name}} le responderá lo antes posible." : "Dear {{contact_name}},\n\nYour submission has been received. A member of the {{bureau_name}} team will respond as soon as possible.";
                        }
                    }
                    $template['locales'][$locale] = $content + [
                        'show_message' => $definition['hasMessage'],
                        'fields' => array_map(fn ($field) => ['key' => $field, 'label' => ''], $audience === 'client' ? array_values(array_intersect($event['fields'], ['application_reference', 'company_name', 'submission_date'])) : $event['fields']),
                    ];
                }
                $result['templates'][$key][$audience] = $template;
            }
        }

        return $result;
    }
}
