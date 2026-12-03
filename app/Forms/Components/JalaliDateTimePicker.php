<?php

namespace App\Forms\Components;

use App\Support\PersianDate;
use Filament\Forms\Components\TextInput;

/**
 * Stores Gregorian datetime in DB; displays/edits Jalali with Shamsi calendar UI.
 */
class JalaliDateTimePicker extends TextInput
{
    protected bool $withTime = true;

    public function withTime(bool $condition = true): static
    {
        $this->withTime = $condition;

        return $this;
    }

    public function dateOnly(bool $condition = true): static
    {
        return $this->withTime(! $condition);
    }

    public function isWithTime(): bool
    {
        return $this->withTime;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->placeholder(fn (): string => $this->isWithTime() ? '1404/09/12 14:30' : '1404/09/12')
            ->helperText(fn (): string => $this->isWithTime()
                ? 'تاریخ و ساعت شمسی — از تقویم انتخاب کنید یا دستی وارد کنید'
                : 'تاریخ شمسی — از تقویم انتخاب کنید یا دستی وارد کنید')
            ->extraInputAttributes([
                'dir' => 'ltr',
                'inputmode' => 'numeric',
                'autocomplete' => 'off',
                'x-ref' => 'input',
                'class' => 'pluto-jalali-input',
            ])
            ->extraAttributes([
                'class' => 'pluto-jalali-field',
            ])
            ->formatStateUsing(function ($state): ?string {
                if ($state === null || $state === '') {
                    return null;
                }

                if ($this->isWithTime()) {
                    return PersianDate::formatInput($state);
                }

                $formatted = PersianDate::format($state, 'Y/m/d', persianDigits: false);

                return $formatted === '—' ? null : $formatted;
            })
            ->dehydrateStateUsing(function ($state) {
                if (blank($state)) {
                    return null;
                }

                $parsed = PersianDate::parseJalali((string) $state);
                if ($parsed === null) {
                    return null;
                }

                return $this->isWithTime() ? $parsed : $parsed->toDateString();
            })
            ->rule(function () {
                return function (string $attribute, mixed $value, \Closure $fail): void {
                    if (blank($value)) {
                        return;
                    }

                    if (PersianDate::parseJalali((string) $value) === null) {
                        $fail($this->isWithTime()
                            ? 'تاریخ شمسی نامعتبر است. قالب درست: 1404/09/12 14:30'
                            : 'تاریخ شمسی نامعتبر است. قالب درست: 1404/09/12');
                    }
                };
            });
    }

    public function toEmbeddedHtml(): string
    {
        $withTime = $this->isWithTime() ? 'true' : 'false';
        $inner = parent::toEmbeddedHtml();

        return <<<HTML
<div class="pluto-jalali-picker" x-data="plutoJalaliPicker({$withTime})" x-on:keydown.escape.window="close()">
    {$inner}
    <div class="pluto-jalali-trigger-row">
        <button type="button" class="pluto-jalali-trigger" x-on:click.prevent="toggle()" title="تقویم شمسی">
            <span aria-hidden="true">📅</span>
            <span>تقویم شمسی</span>
        </button>
    </div>
    <div class="pluto-jalali-popover" x-cloak x-show="open" x-transition.opacity.duration.150ms x-on:click.outside="close()">
        <div class="pluto-jalali-popover__head">
            <button type="button" x-on:click.prevent="nextMonth()" aria-label="ماه بعد">‹</button>
            <strong x-text="headerLabel()"></strong>
            <button type="button" x-on:click.prevent="prevMonth()" aria-label="ماه قبل">›</button>
        </div>
        <div class="pluto-jalali-popover__weekdays">
            <template x-for="day in weekdays" :key="'w-'+day">
                <span x-text="day"></span>
            </template>
        </div>
        <div class="pluto-jalali-popover__grid">
            <template x-for="(day, idx) in cells()" :key="'d-'+idx">
                <button
                    type="button"
                    class="pluto-jalali-day"
                    x-bind:class="{ 'is-empty': !day, 'is-selected': day === selectedJd }"
                    x-bind:disabled="!day"
                    x-on:click.prevent="pick(day)"
                    x-text="label(day)"
                ></button>
            </template>
        </div>
        <div class="pluto-jalali-popover__time" x-show="withTime">
            <label>
                ساعت
                <input type="number" min="0" max="23" x-model.number="hour" />
            </label>
            <label>
                دقیقه
                <input type="number" min="0" max="59" x-model.number="minute" />
            </label>
            <button type="button" class="pluto-jalali-apply" x-on:click.prevent="applyTime()">تایید</button>
        </div>
        <div class="pluto-jalali-popover__footer">
            <button type="button" x-on:click.prevent="clear()">پاک کردن</button>
            <button type="button" x-on:click.prevent="close()">بستن</button>
        </div>
    </div>
</div>
HTML;
    }
}
