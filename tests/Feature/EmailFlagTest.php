<?php

namespace Tests\Feature;

use App\Mail\StudioMail;
use App\Services\EmailTemplateRenderer;
use App\Support\EmailFlag;
use App\Support\EmailTemplateCatalog;
use Illuminate\Mail\MailManager;
use Tests\TestCase;

class EmailFlagTest extends TestCase
{
    public function test_previews_and_exports_use_the_same_flag_image_at_its_fixed_dimensions(): void
    {
        $settings = EmailTemplateCatalog::defaults();
        $renderer = app(EmailTemplateRenderer::class);
        $locale = $settings['delivery']['locale'];
        $preview = $renderer->render($settings, 'questions', 'internal', $locale);
        $export = $renderer->render($settings, 'questions', 'internal', $locale, [], true);
        $this->assertStringContainsString('src="'.EmailFlag::source().'"', $preview['html']);
        $this->assertStringContainsString('width="'.EmailFlag::WIDTH.'" height="'.EmailFlag::HEIGHT.'"', $preview['html']);
        $this->assertStringContainsString('alt="'.EmailFlag::LABEL.'"', $preview['html']);
        $this->assertStringContainsString('src="'.EmailFlag::source(true).'"', $export['html']);
        $this->assertStringStartsWith('https://', EmailFlag::source(true));
        [$width, $height, $type] = getimagesize(EmailFlag::path());
        $this->assertSame(IMAGETYPE_PNG, $type);
        $this->assertSame(EmailFlag::WIDTH * 6, $width);
        $this->assertSame(EmailFlag::HEIGHT * 6, $height);
    }

    public function test_sent_email_embeds_the_flag_as_inline_png_without_changing_the_text_alternative(): void
    {
        config(['mail.mailers.flag_test' => ['transport' => 'array'], 'mail.from.address' => 'noreply@example.com']);
        $settings = EmailTemplateCatalog::defaults();
        $rendered = app(EmailTemplateRenderer::class)->render($settings, 'questions', 'internal', $settings['delivery']['locale']);
        $manager = new MailManager($this->app);
        $sent = $manager->mailer('flag_test')->to('recipient@example.com')->send(new StudioMail($rendered, $settings['delivery'], 'reply@example.com'));
        $message = $sent->getSymfonySentMessage()->getOriginalMessage();
        $parts = $message->getAttachments();
        $this->assertCount(1, $parts);
        $this->assertStringStartsWith('inline', $parts[0]->getPreparedHeaders()->get('Content-Disposition')->getBodyAsString());
        $this->assertSame('image', $parts[0]->getMediaType());
        $this->assertSame('png', $parts[0]->getMediaSubtype());
        $this->assertStringContainsString('src="cid:'.$parts[0]->getContentId().'"', $message->getHtmlBody());
        $this->assertStringNotContainsString('data:image/png', $message->getHtmlBody());
        $this->assertStringContainsString($rendered['text'], $message->getTextBody());
        $this->assertStringContainsString('Content-ID:', $message->toString());
    }
}
