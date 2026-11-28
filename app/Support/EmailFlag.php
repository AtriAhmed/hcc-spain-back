<?php

namespace App\Support;

use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\File;

class EmailFlag
{
    public const WIDTH = 24;
    public const HEIGHT = 16;
    public const LABEL = 'Spain flag';

    public static function path(): string
    {
        return public_path('email-assets/flags/es.png');
    }

    public static function source(bool $export = false): string
    {
        // Exports can be used outside this app; previews are self-contained.
        return $export
            ? 'https://back.halalcorrectspain.com/email-assets/flags/es.png'
            : 'data:image/png;base64,'.base64_encode(file_get_contents(self::path()));
    }

    public static function emailHtml(string $html): string
    {
        return str_replace(self::source(), 'cid:hcc-flag-es@halalcorrect', $html);
    }

    public static function embed(Email $message): void
    {
        $part = (new DataPart(new File(self::path()), 'flag-es.png', 'image/png'))->asInline();
        $part->setContentId('hcc-flag-es@halalcorrect');
        $message->addPart($part);
    }
}
