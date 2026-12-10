<?php

namespace App\Mail;

use App\Models\Applicant;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LoanRejectedMail extends Mailable
{
    public function __construct(public Applicant $applicant)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Update on your loan application',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.loan-rejected',
            with: [
                'applicant' => $this->applicant,
            ],
        );
    }
}
