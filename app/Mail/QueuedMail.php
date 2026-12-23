<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\SerializesModels;
use RuntimeException;
use Symfony\Component\Mailer\Exception\ExceptionInterface as MailerException;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeException;

/**
 * Every email of ours. The queue holds nothing about a person, at most a model's id, so an email names its
 * receiver in envelope(), when it is sent, and not with Mail::to().
 */
#[Tries(5)]
#[Backoff(60, 300, 900, 3600)]
abstract class QueuedMail extends Mailable implements ShouldQueueAfterCommit
{
    use Queueable, SerializesModels;

    public function send($mailer)
    {
        try {
            return parent::send($mailer);
        } catch (MailerException|MimeException $e) {
            // The answer of a mail server often quotes the address, and an error ends up in a log and in
            // failed_jobs. So not even as the previous one.
            throw new RuntimeException('The email was not sent: '.class_basename($e).", code {$e->getCode()}.");
        }
    }
}
