<?php

namespace Tests\Feature;

use App\Mail\StudioMail;
use App\Models\EmailSetting;
use App\Models\User;
use App\Services\FormEmailDispatcher;
use App\Support\EmailTemplateCatalog;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmailSettingsTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'spain_email_test', 'database.connections.spain_email_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'mail.from.address' => 'noreply@example.com', 'mail.alert_to' => null, 'cache.default' => 'array']);
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->integer('role')->default(0);
            $table->boolean('saudi')->default(false);
            $table->timestamps();
        });
        (require database_path('migrations/2026_11_28_000000_create_email_settings_table.php'))->up();
        $this->admin = User::forceCreate(['name' => 'Administrator', 'email' => 'admin@example.com', 'password' => 'unused', 'role' => 1]);
        Mail::fake();
    }

    private function login(): void
    {
        Sanctum::actingAs($this->admin, ['server:admin']);
    }

    public function test_only_spain_administrators_can_read_save_and_preview_settings(): void
    {
        $this->getJson('/api/email-settings')->assertUnauthorized();
        $staff = User::forceCreate(['name' => 'Staff', 'email' => 'staff@example.com', 'password' => 'unused', 'role' => 0]);
        Sanctum::actingAs($staff, ['server:admin']);
        $this->getJson('/api/email-settings')->assertForbidden();
        $this->putJson('/api/email-settings', ['version' => 0, 'settings' => EmailTemplateCatalog::defaults()])->assertForbidden();
        $this->postJson('/api/email-settings/preview', [])->assertForbidden();
        Sanctum::actingAs($this->admin, ['']);
        $this->getJson('/api/email-settings')->assertForbidden();
        $this->login();
        $response = $this->getJson('/api/email-settings')->assertOk()->assertJsonPath('settings.brand.name', 'Halal Correct Spain')->assertJsonPath('settings.delivery.locale', 'es')->assertJsonMissingPath('settings.delivery.reminder_days')->assertJsonMissingPath('events.certificate_reminder');
        $this->assertCount(6, $response->json('events'));
        $this->assertSame(['es', 'en'], array_keys($response->json('settings.templates.questions.client.locales')));
    }

    public function test_settings_persist_and_concurrent_edits_do_not_overwrite_saved_content(): void
    {
        $this->login();
        $settings = EmailTemplateCatalog::defaults();
        $settings['templates']['questions']['internal']['locales']['es']['subject'] = 'Solicitud para {{bureau_name}}';
        $this->putJson('/api/email-settings', ['version' => 0, 'settings' => $settings])->assertOk()->assertJsonPath('version', 1);
        $this->getJson('/api/email-settings')->assertOk()->assertJsonPath('settings.templates.questions.internal.locales.es.subject', 'Solicitud para {{bureau_name}}');
        $settings['brand']['name'] = 'Stale change';
        $this->putJson('/api/email-settings', ['version' => 0, 'settings' => $settings])->assertStatus(409);
        $this->assertSame('Halal Correct Spain', EmailSetting::find(1)->settings['brand']['name']);
        Mail::assertNothingSent();
    }

    public function test_invalid_templates_unsafe_urls_and_reminder_options_are_rejected(): void
    {
        $this->login();
        foreach ([['brand.logo_url', 'javascript:alert(1)'], ['brand.primary', 'red'], ['delivery.from_address', 'invalid'], ['delivery.locale', 'nl'], ['templates.applications.internal.locales.es.subject', '{{password}}'], ['templates.questions.client.locales.en.body', 'Broken {{company_name'], ['templates.questions.internal.recipients', ['same@example.com', 'SAME@example.com']], ['delivery.reminder_days', [90, 60, 30]], ['templates.certificate_reminder', []]] as [$path, $value]) {
            $settings = EmailTemplateCatalog::defaults();
            data_set($settings, $path, $value);
            $this->putJson('/api/email-settings', ['version' => 0, 'settings' => $settings])->assertUnprocessable();
        }
        $this->assertSame(0, EmailSetting::count());
        $this->assertFalse(Schema::hasTable('certificate_reminder_deliveries'));
        Mail::assertNothingSent();
    }

    public function test_spanish_and_english_previews_escape_text_export_variables_and_use_spain_branding(): void
    {
        $this->login();
        $settings = EmailTemplateCatalog::defaults();
        $settings['templates']['questions']['client']['locales']['es']['body'] = "Hola {{contact_name}}\n\n<script>alert(1)</script>";
        foreach (['es', 'en'] as $locale) {
            $response = $this->postJson('/api/email-settings/preview', ['settings' => $settings, 'event' => 'questions', 'audience' => 'client', 'locale' => $locale])->assertOk();
            $this->assertStringContainsString('Halal Correct Spain', $response->json('html'));
            $this->assertStringContainsString(' · ES', $response->json('html'));
            $this->assertStringContainsString('https://halalcorrectspain.com/'.$locale.'/contact/information', $response->json('html'));
            $this->assertStringNotContainsString(' · NL', $response->json('html'));
            $this->assertStringNotContainsString('<script>', $response->json('html'));
            $this->assertStringContainsString('{{contact_name}}', $response->json('source_html'));
            $this->assertStringContainsString('{{cta_url}}', $response->json('source_html'));
        }
        $this->assertSame(0, EmailSetting::count());
        Mail::assertNothingSent();
    }

    public function test_all_template_variants_render_with_their_selected_language_and_spanish_flag(): void
    {
        $settings = \App\Support\EmailSettingsValidation::validate(EmailTemplateCatalog::defaults());
        $renderer = app(\App\Services\EmailTemplateRenderer::class);
        foreach (array_keys(EmailTemplateCatalog::events()) as $event) {
            foreach (['internal', 'client'] as $audience) {
                foreach (['es', 'en'] as $locale) {
                    $rendered = $renderer->render($settings, $event, $audience, $locale);
                    $this->assertNotEmpty($rendered['subject']);
                    $this->assertNotEmpty($rendered['text']);
                    $this->assertStringContainsString('lang="'.$locale.'"', $rendered['html']);
                    $this->assertStringContainsString(EmailTemplateCatalog::labels($locale)[$audience === 'internal' ? 'internal' : 'external'], $rendered['html']);
                    $this->assertStringContainsString('background:#AA151B', $rendered['html']);
                    $this->assertStringContainsString('spain@halalcorrect.com', $rendered['html']);
                    $this->assertStringNotContainsString('France', $rendered['html']);
                    $this->assertStringNotContainsString('{{', $rendered['html']);
                }
            }
        }
        Mail::assertNothingSent();
    }

    public function test_all_six_forms_use_configured_templates_and_optional_client_confirmations(): void
    {
        $settings = EmailTemplateCatalog::defaults();
        foreach ($settings['templates'] as &$audiences) {
            foreach ($audiences as $audience => &$template) {
                $template['enabled'] = true;
                $template['recipients'] = $audience === 'internal' ? ['team@example.com'] : [];
            }
            unset($template);
        }
        unset($audiences);
        EmailSetting::create(['id' => 1, 'settings' => $settings, 'version' => 1]);
        $types = ['applications' => \App\Models\Apply::class, 'questions' => \App\Models\Question::class, 'checks' => \App\Models\Check::class, 'feedbacks' => \App\Models\Feedback::class, 'complaints' => \App\Models\Complaint::class, 'saudi_applications' => \App\Models\SaudiApplication::class];
        foreach ($types as $event => $class) {
            $record = (new $class)->forceFill(['id' => 42, 'company' => 'Actual company', 'name' => 'Actual visitor', 'email' => 'visitor@example.com', 'tel' => '123', 'question' => 'Actual <question>', 'feedback' => 'Feedback', 'complaint' => 'Complaint', 'explanation' => 'Details', 'coName' => 'Saudi company', 'cPerson' => 'Saudi visitor', 'cEmail' => 'saudi@example.com', 'cPhone' => '456', 'created_at' => now()]);
            app(FormEmailDispatcher::class)->dispatch($event, $record);
        }
        Mail::assertSent(StudioMail::class, 12);
        Mail::assertSent(StudioMail::class, fn ($mail) => $mail->hasTo('saudi@example.com') && str_contains($mail->rendered['html'], 'Saudi company'));
        Mail::assertSent(StudioMail::class, fn ($mail) => $mail->hasTo('team@example.com') && str_contains($mail->rendered['html'], '/admin/saudi-applies'));
        foreach (Mail::sent(StudioMail::class) as $mail) {
            $this->assertStringNotContainsString('Demo Foods', $mail->rendered['html']);
        }
        $settings['templates']['questions']['internal']['enabled'] = false;
        $settings['templates']['questions']['client']['enabled'] = false;
        EmailSetting::find(1)->update(['settings' => $settings]);
        app(FormEmailDispatcher::class)->dispatch('questions', (new \App\Models\Question)->forceFill(['id' => 1, 'name' => 'Visitor', 'email' => 'visitor@example.com']));
        Mail::assertSent(StudioMail::class, 12);
    }

    public function test_default_recipients_preserve_all_users_and_the_saudi_group_without_client_emails(): void
    {
        User::forceCreate(['name' => 'Saudi reviewer', 'email' => 'saudi-reviewer@example.com', 'password' => 'unused', 'role' => 0, 'saudi' => 1]);
        app(FormEmailDispatcher::class)->dispatch('questions', (new \App\Models\Question)->forceFill(['id' => 1, 'name' => 'Visitor', 'email' => 'visitor@example.com']));
        Mail::assertSent(StudioMail::class, 2);
        app(FormEmailDispatcher::class)->dispatch('saudi_applications', (new \App\Models\SaudiApplication)->forceFill(['id' => 2, 'coName' => 'Company', 'cPerson' => 'Visitor', 'cEmail' => 'visitor@example.com']));
        Mail::assertSent(StudioMail::class, 3);
        Mail::assertNotSent(StudioMail::class, fn ($mail) => $mail->hasTo('visitor@example.com'));
        $this->assertCount(2, Mail::sent(StudioMail::class, fn ($mail) => $mail->hasTo('saudi-reviewer@example.com')));
    }

    public function test_forms_work_before_the_settings_migration_is_applied(): void
    {
        Schema::drop('email_settings');
        app(FormEmailDispatcher::class)->dispatch('questions', (new \App\Models\Question)->forceFill(['id' => 1, 'name' => 'Visitor', 'email' => 'visitor@example.com']));
        Mail::assertSent(StudioMail::class, 1);
    }

    public function test_a_real_submission_is_saved_and_uses_the_new_mailer_even_when_smtp_is_down(): void
    {
        Schema::create('questions', function (Blueprint $table) {
        $table->id();
        foreach (['name', 'email', 'tel', 'question'] as $field) {
        $table->string($field)->nullable();
        } $table->timestamps();
        });
        $settings = EmailTemplateCatalog::defaults();
        $settings['templates']['questions']['internal']['recipients'] = ['team@example.com'];
        EmailSetting::create(['id' => 1, 'settings' => $settings, 'version' => 1]);
        $payload = ['name' => 'Visitor', 'email' => 'visitor@example.com', 'tel' => '123', 'question' => 'Please help'];
        $this->postJson('/api/create-question', $payload)->assertOk();
        Mail::assertSent(StudioMail::class, 1);
        config(['mail.mailers.temp_smtp.username' => 'backup@example.com']);
        $manager = \Mockery::mock();
        $primary = \Mockery::mock();
        $fallback = \Mockery::mock();
        $manager->shouldReceive('mailer')->with('smtp')->twice()->andReturn($primary);
        $manager->shouldReceive('mailer')->with('temp_smtp')->twice()->andReturn($fallback);
        $primary->shouldReceive('to')->with('team@example.com')->twice()->andReturnSelf();
        $primary->shouldReceive('send')->twice()->andThrow(new \RuntimeException('Primary unavailable'));
        $fallback->shouldReceive('to')->with('team@example.com')->twice()->andReturnSelf();
        $fallback->shouldReceive('send')->once()->with(\Mockery::on(fn ($mail) => $mail instanceof StudioMail && $mail->senderOverride === 'backup@example.com'));
        $fallback->shouldReceive('send')->once()->andThrow(new \RuntimeException('Fallback unavailable'));
        Mail::swap($manager);
        $this->postJson('/api/create-question', $payload)->assertOk();
        $this->postJson('/api/create-question', $payload)->assertOk();
        $this->assertSame(3, \App\Models\Question::count());
    }
}
