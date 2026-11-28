<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class StudioMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $rendered, public array $delivery, public string $replyAddress, public ?string $senderOverride = null)
    {
    }

    public function build()
    {
        return $this->from($this->senderOverride ?: $this->delivery['from_address'], $this->delivery['from_name'])
            ->replyTo($this->replyAddress)
            ->subject($this->rendered['subject'])
            ->html($this->rendered['html'])
            ->text('mail.studio-text', ['text' => $this->rendered['text']]);
    }
}
