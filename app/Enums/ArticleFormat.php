<?php

namespace App\Enums;

enum ArticleFormat: string
{
    case Text = 'text';
    case Photo = 'photo';
    case Video = 'video';
    case Mixed = 'mixed';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'خبر متنی',
            self::Photo => 'خبر تصویری',
            self::Video => 'خبر ویدیویی',
            self::Mixed => 'ترکیبی (متن + تصویر و/یا ویدیو)',
        };
    }

    public function needsGallery(): bool
    {
        return in_array($this, [self::Photo, self::Mixed], true);
    }

    public function needsVideo(): bool
    {
        return in_array($this, [self::Video, self::Mixed], true);
    }

    /**
     * @return list<self>
     */
    public static function forPhotoArchive(): array
    {
        return [self::Photo, self::Mixed];
    }

    /**
     * @return list<self>
     */
    public static function forVideoArchive(): array
    {
        return [self::Video, self::Mixed];
    }
}