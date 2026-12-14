<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enquiries\Enquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to the sales inbox. Reply-To is the customer so sales can answer straight from
 * their mail client. Uses plain Blade views (escaped output) rather than markdown mail,
 * so customer-supplied text can't turn into links or formatting.
 */
final class ProductEnquiryMail extends Mailable
{
    public function __construct(public readonly Enquiry $enquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->enquiry->email, $this->enquiry->name)],
            subject: "Product enquiry: {$this->enquiry->product->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.product-enquiry',
            text: 'mail.product-enquiry-text',
        );
    }
}
