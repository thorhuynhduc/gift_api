<?php

namespace App\Jobs;

use App\Mail\ContactMail;
use Core\Models\Contact;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendContactMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Contact $contact;

    /**
     * Create a new job instance.
     */
    public function __construct(Contact $contact)
    {
        $this->contact           = $contact;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $emailAdmin = config('mail.email_admin');

        Mail::to($emailAdmin)
            ->send(
                new ContactMail(
                    $this->contact->name,
                    $this->contact->phone,
                    $this->contact->input
                )
            );
    }
}
