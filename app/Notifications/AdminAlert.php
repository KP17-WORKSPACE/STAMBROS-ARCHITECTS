<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** In-app notification shown under the bell in the admin. */
class AdminAlert extends Notification
{
    private $text;
    private $url;
    private $kind;

    public function __construct(string $text, string $url, string $kind)
    {
        $this->text = $text;
        $this->url = $url;
        $this->kind = $kind;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        // Path only, so links keep working if the domain changes.
        return ['text' => $this->text, 'url' => parse_url($this->url, PHP_URL_PATH), 'kind' => $this->kind];
    }
}
