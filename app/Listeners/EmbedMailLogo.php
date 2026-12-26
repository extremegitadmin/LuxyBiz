<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;

/**
 * Attaches the LuxyBiz logo inside any email whose HTML asks for it (src="cid:luxybiz-logo", see the mail header).
 * An embedded logo shows on localhost and in mail apps that block pictures from the web.
 * Laravel finds this listener by itself (handle() names the event).
 */
class EmbedMailLogo
{
    public function handle(MessageSending $event): void
    {
        $file = public_path('frontend/assets/images/mail-logo.png');
        $html = $event->message->getHtmlBody();

        if (is_string($html) && str_contains($html, 'cid:luxybiz-logo') && is_file($file)) {
            $event->message->embedFromPath($file, 'luxybiz-logo', 'image/png');
        }
    }
}
