<?php

namespace App\Filament\Support;

use App\Support\PersianDate;
use Closure;
use Filament\Tables\Columns\TextColumn;

final class JalaliColumn
{
    public static function make(string $name, string $label, string $pattern = 'Y/m/d H:i'): TextColumn
    {
        return TextColumn::make($name)
            ->label($label)
            ->sortable()
            ->formatStateUsing(fn ($state): string => PersianDate::format($state, $pattern));
    }

    public static function formatter(string $pattern = 'Y/m/d H:i'): Closure
    {
        return fn ($state): string => PersianDate::format($state, $pattern);
    }
}
