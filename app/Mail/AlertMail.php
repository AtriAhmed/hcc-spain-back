<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public $errorMessage;
    public ?string $fromAddress; // Make fromAddress optional

    public function __construct($errorMessage, ?string $fromAddress = null)
    {
        $this->errorMessage = $errorMessage;
        $this->fromAddress = $fromAddress; // Store the from address
    }

    public function build()
    {
        // Use default from address if not provided
        $fromAddress = $this->fromAddress ?? config('mail.from.address');

        return $this->from($fromAddress) // Set the from address
                    ->subject('Email Sending Error')
                    ->view('mail.alert-email')
                    ->with(['errorMessage' => $this->errorMessage]);
    }
}
