<?php

namespace App\Mail;

use App\Models\EmailCampaign;
use App\Models\EmailRecipient;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * CDC 13.1: a campaign email, personalised, with tracked links, an open pixel and the unsubscribe link.
 * Without a recipient (test send, preview), links are left as they are.
 */
class CampaignMail extends Mailable
{
    public function __construct(
        public readonly EmailCampaign $campaign,
        public readonly User $user,
        public readonly ?EmailRecipient $recipient = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->recipient === null ? '[Test] ' : '').$this->campaign->personalize($this->campaign->subject, $this->user));
    }

    public function headers(): Headers
    {
        return new Headers(text: $this->recipient === null ? [] : [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>',
        ]);
    }

    public function content(): Content
    {
        $html = Str::markdown($this->campaign->personalize($this->campaign->body, $this->user), ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        return new Content(markdown: 'emails.campaign', with: [
            'html' => $this->track($html),
            'buttonLabel' => $this->campaign->button_label,
            'buttonUrl' => $this->campaign->button_url ? $this->trackedUrl($this->campaign->button_url) : null,
            'unsubscribeUrl' => $this->recipient === null ? '#' : $this->unsubscribeUrl(),
            'pixelUrl' => $this->recipient === null ? null : route('email.open', $this->recipient->token),
        ]);
    }

    private function track(string $html): string
    {
        return (string) preg_replace_callback('/href="(https?:\/\/[^"]+)"/i', fn (array $m): string => 'href="'.e($this->trackedUrl(html_entity_decode($m[1]))).'"', $html);
    }

    private function trackedUrl(string $url): string
    {
        return $this->recipient === null ? $url : URL::signedRoute('email.click', ['token' => $this->recipient->token, 'url' => $url]);
    }

    private function unsubscribeUrl(): string
    {
        return route('email.unsubscribe', $this->recipient?->token);
    }
}
