<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminMessage extends Mailable
{
    use Queueable, SerializesModels;

    public $subjectLine;
    public $messageBody;
    public $noReply;

    public function __construct($subjectLine, $messageBody, $noReply = false)
    {
        $this->subjectLine = $subjectLine;
        $this->messageBody = $messageBody;
        $this->noReply = $noReply;
    }

    public function build()
    {
        return $this->subject($this->subjectLine)
                    ->from($this->noReply ? 'noreply-dpmis@dost.gov.ph' : config('mail.from.address'))
                    ->html($this->messageBody);
    }
}
