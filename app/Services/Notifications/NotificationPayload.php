<?php

namespace App\Services\Notifications;

class NotificationPayload
{
    public readonly string $title;
    public readonly string $body;
    public readonly string $url;
    public readonly string $tag;
    public readonly string $type;

    public function __construct(
        string $title,
        string $body,
        string $url,
        string $tag,
        string $type,
    ) {
        $this->title = $title;
        $this->body = $body;
        $this->url = NotificationTextBuilder::safeInternalUrl($url);
        $this->tag = $tag;
        $this->type = $type;
    }

    /**
     * @return array{title: string, body: string, url: string, tag: string, type: string}
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'tag' => $this->tag,
            'type' => $this->type,
        ];
    }

    public function toJson(): string
    {
        return json_encode(
            $this->toArray(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
    }
}
