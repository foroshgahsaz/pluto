<?php

namespace App\Enums;

enum HomepageSectionType: string
{
    case Latest = 'latest';
    case Featured = 'featured';
    case Selected = 'selected';
    case Category = 'category';
    case Custom = 'custom';
    case PhotoLatest = 'photo_latest';
    case VideoLatest = 'video_latest';

    public function label(): string
    {
        return match ($this) {
            self::Latest => 'آخرین اخبار',
            self::Featured => 'اخبار ویژه',
            self::Selected => 'اخبار منتخب',
            self::Category => 'اخبار یک دسته',
            self::PhotoLatest => 'آخرین اخبار تصویری',
            self::VideoLatest => 'آخرین اخبار ویدیویی',
            self::Custom => 'سفارشی',
        };
    }
}
