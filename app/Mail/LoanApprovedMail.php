<?php

namespace App\Mail;

use App\Models\Applicant;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LoanApprovedMail extends Mailable
{
    public function __construct(public Applicant $applicant)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your loan application has been approved',
        );
    }

    public function content(): Content
    {
        $duration = $this->applicant->loan_duration;
        $durationWeeks = $duration === null
            ? null
            : (int) $duration * ($this->applicant->source === 'web' ? 4 : 1);

        return new Content(
            view: 'emails.loan-approved',
            with: [
                'applicant' => $this->applicant,
                'amountToDisburse' => (float) ($this->applicant->loan_amount ?? 0)
                    - (float) ($this->applicant->loan_processing_fee ?? 0),
                'durationWeeks' => $durationWeeks,
            ],
        );
    }
}
