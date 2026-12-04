<?php

namespace App\Support;

class VideoEmbed
{
    /**
     * @return array{type:'iframe',src:string,title:string}|null
     */
    public static function resolve(?string $url): ?array
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $url = trim($url);

        if (preg_match('~(?:aparat\.com/v/|aparat\.com/embed/)([a-zA-Z0-9_-]+)~', $url, $m)) {
            return [
                'type' => 'iframe',
                'src' => 'https://www.aparat.com/video/video/embed/videohash/'.$m[1].'/vt/frame',
                'title' => 'پخش ویدیو',
            ];
        }

        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([a-zA-Z0-9_-]{6,})~', $url, $m)) {
            return [
                'type' => 'iframe',
                'src' => 'https://www.youtube.com/embed/'.$m[1],
                'title' => 'پخش ویدیو',
            ];
        }

        return filter_var($url, FILTER_VALIDATE_URL) ? [
            'type' => 'iframe',
            'src' => $url,
            'title' => 'پخش ویدیو',
        ] : null;
    }
}