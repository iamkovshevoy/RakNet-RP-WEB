<?php

namespace App\Mail;

use App\Models\Member;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Every letter of the sites: a title, a few lines and, if needed, a link. The view adds the date and the IP. */
class Letter extends Mailable
{
    /** @param array<int, string> $lines */
    public function __construct(public string $title, public array $lines, public string $ip, public ?string $link = null) {}

    /**
     * A letter to a player. Returns false if it was not sent.
     *
     * @param  array<int, string>  $lines
     */
    public static function toPlayer(Member $member, string $title, array $lines, ?string $link = null, ?string $email = null): bool
    {
        try {
            Mail::to($email ?? $member->email)->send(new self($title, ["Привет, {$member->name}.", ...$lines], (string) request()->ip(), $link));
        } catch (Throwable $error) {
            report($error);

            return false;
        }

        return true;
    }

    /** The sender is set in .env: MAIL_FROM_ADDRESS */
    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    /** resources/views/mail/letter.blade.php */
    public function content(): Content
    {
        return new Content(view: 'mail.letter');
    }
}
