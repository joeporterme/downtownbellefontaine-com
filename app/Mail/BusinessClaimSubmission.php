<?php

namespace App\Mail;

use App\Models\BusinessClaim;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BusinessClaimSubmission extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public BusinessClaim $claim)
    {
    }

    public function envelope(): Envelope
    {
        $prefix = $this->claim->isClaim() ? 'Listing claim: ' : 'New business request: ';

        return new Envelope(
            subject: $prefix . $this->claim->business_name,
            replyTo: [new Address($this->claim->contact_email, $this->claim->contact_name)],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.business-claim');
    }
}
