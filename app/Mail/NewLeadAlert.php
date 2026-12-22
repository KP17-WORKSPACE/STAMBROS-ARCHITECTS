<?php

namespace App\Mail;

use App\Models\Lead;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NewLeadAlert extends Mailable
{
    use SerializesModels;

    public $lead;

    public function __construct(Lead $lead)
    {
        $this->lead = $lead;
    }

    public function build()
    {
        $mail = $this->subject('New website enquiry ' . $this->lead->reference)->markdown('emails.new-lead');

        return $this->lead->email ? $mail->replyTo($this->lead->email) : $mail;
    }
}
