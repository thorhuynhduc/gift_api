<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ContactMail extends Mailable
{
    use Queueable, SerializesModels;

    protected string $name;

    protected string $phone;

    protected string $input;

    /**
     * Create a new message instance.
     */
    public function __construct($name, $phone, $input)
    {
        $this->name  = $name;
        $this->phone = $phone;
        // Khách được để trống lời nhắn.
        $this->input = (string) $input;
    }

    public function build()
    {
        $subject = 'Contact-us từ website Mer Florist';

//        $pathToLogoMailFile = Storage::path('logo-mail.png');
//        $pathToLogoCheckedFile  = Storage::path('checked_icon.png');

        $this->subject($subject)
            ->view('emails.contact')
            ->with([
                'name'  => $this->name,
                'phone' => $this->phone,
                'input' => $this->input,
            ]);
//            ->attach($pathToLogoMailFile, [
//                'as'   => 'logo-mail.png',
//                'mime' => 'image/png',
//            ])
//            ->withSwiftMessage(function ($message) use ($pathToLogoMailFile) {
//                $message->embed($pathToLogoMailFile, 'logo-mail');
//            })
//            ->attach($pathToLogoCheckedFile, [
//                'as'   => 'checked_icon.png',
//                'mime' => 'image/png',
//            ])->withSwiftMessage(function ($message) use ($pathToLogoCheckedFile) {
//                $message->embed($pathToLogoCheckedFile, 'checked_icon.png');
//            });

        return $this;
    }
}
