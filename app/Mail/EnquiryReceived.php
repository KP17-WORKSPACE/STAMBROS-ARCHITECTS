<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

/** Contains nothing the visitor typed, so the form cannot be used to send text to other people. */
class EnquiryReceived extends Mailable
{
    public function build()
    {
        return $this->subject('We have received your enquiry')->markdown('emails.enquiry-received');
    }
}
