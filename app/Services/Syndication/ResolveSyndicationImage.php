<?php

namespace App\Services\Syndication;

use App\Models\Article;
use App\Models\Media;

class ResolveSyndicationImage
{
    /**
     * @return array{url:?string,path:?string}
     */
    public function forArticle(Article $article): array
    {
        $article->loadMissing('featuredMedia');
        $media = $article->featuredMedia;

        if (! $media instanceof Media || ! $media->isImage()) {
            return ['url' => null, 'path' => null];
        }

        if ($media->isPrivate()) {
            $path = $media->absolutePath();
            if (is_readable($path)) {
                return ['url' => null, 'path' => $path];
            }

            return ['url' => null, 'path' => null];
        }

        $relative = $media->publicUrl();
        if (! is_string($relative) || $relative === '') {
            return ['url' => null, 'path' => null];
        }

        $absolute = str_starts_with($relative, 'http')
            ? $relative
            : url($relative);

        return ['url' => $absolute, 'path' => null];
    }
}