<?php

namespace App\Enums;

enum SyndicationPlatform: string
{
    case Telegram = 'telegram';
    case Bale = 'bale';
    case Eitaa = 'eitaa';

    public function label(): string
    {
        return match ($this) {
            self::Telegram => 'تلگرام',
            self::Bale => 'بله',
            self::Eitaa => 'ایتا',
        };
    }

    public function apiBaseUrl(): string
    {
        return match ($this) {
            self::Telegram => 'https://api.telegram.org/bot',
            self::Bale => 'https://tapi.bale.ai/bot',
            self::Eitaa => 'https://eitaayar.ir/api',
        };
    }
}