@php
    $fields = $form->fields;
    $steps = $fields->pluck('step')->unique()->sort()->values();
    $maxStep = max(1, (int) ($steps->max() ?: 1));
    $visibilityMap = $fields->mapWithKeys(fn ($field) => [
        $field->name => $field->visibility_rules_json ?: null,
    ]);
    $initial = [];
    foreach ($fields as $field) {
        $initial[$field->name] = old($field->name, $field->type->value === 'multiselect' ? [] : '');
    }
    $returnTo = $returnTo ?? false;
@endphp

<div
    class="form-panel"
    x-data="plutoForm({
        multi: {{ $form->is_multi_step ? 'true' : 'false' }},
        maxStep: {{ $maxStep }},
        values: {{ Js::from($initial) }},
        visibility: {{ Js::from($visibilityMap) }},
        fieldSteps: {{ Js::from($fields->mapWithKeys(fn ($f) => [$f->name => (int) $f->step])) }}
    })"
>
    @if ($errors->any())
        <div class="error" style="margin-bottom:1rem;">لطفاً خطاهای فرم را بررسی کنید.</div>
    @endif

    @if ($form->is_multi_step)
        <div class="step-dots" aria-hidden="true">
            @for ($i = 1; $i <= $maxStep; $i++)
                <span :class="step === {{ $i }} && 'active'"></span>
            @endfor
        </div>
    @endif

    <form method="post" action="{{ route('public.form.submit', [$site, $form->slug]) }}" enctype="multipart/form-data">
        @csrf
        @if ($returnTo)
            <input type="hidden" name="_return" value="{{ url()->current() }}">
        @endif

        @foreach ($fields as $field)
            <div
                class="field"
                x-show="isVisible(@js($field->name)) && (!multi || step === {{ (int) $field->step }})"
                x-cloak
            >
                <label for="field-{{ $form->id }}-{{ $field->name }}">
                    {{ $field->label }}
                    @if ($field->is_required)<span style="color:#b91c1c">*</span>@endif
                </label>

                @switch ($field->type->value)
                    @case('textarea')
                        <textarea id="field-{{ $form->id }}-{{ $field->name }}" name="{{ $field->name }}" placeholder="{{ $field->placeholder }}" x-model="values['{{ $field->name }}']">{{ old($field->name) }}</textarea>
                        @break
                    @case('number')
                        <input id="field-{{ $form->id }}-{{ $field->name }}" type="number" name="{{ $field->name }}" value="{{ old($field->name) }}" placeholder="{{ $field->placeholder }}" x-model="values['{{ $field->name }}']">
                        @break
                    @case('date')
                        <div class="pluto-jalali-picker" x-data="plutoJalaliPicker(false)">
                            <input
                                id="field-{{ $form->id }}-{{ $field->name }}"
                                type="text"
                                name="{{ $field->name }}"
                                value="{{ old($field->name) }}"
                                x-model="values['{{ $field->name }}']"
                                x-ref="input"
                                dir="ltr"
                                inputmode="numeric"
                                autocomplete="off"
                                placeholder="1404/09/12"
                                class="pluto-jalali-input"
                            />
                            <div class="pluto-jalali-trigger-row">
                                <button type="button" class="pluto-jalali-trigger" x-on:click.prevent="toggle()">📅 تقویم شمسی</button>
                            </div>
                            <div class="pluto-jalali-popover" x-cloak x-show="open" x-on:click.outside="close()">
                                <div class="pluto-jalali-popover__head">
                                    <button type="button" x-on:click.prevent="nextMonth()">‹</button>
                                    <strong x-text="headerLabel()"></strong>
                                    <button type="button" x-on:click.prevent="prevMonth()">›</button>
                                </div>
                                <div class="pluto-jalali-popover__weekdays">
                                    <template x-for="day in weekdays" :key="'w-'+day"><span x-text="day"></span></template>
                                </div>
                                <div class="pluto-jalali-popover__grid">
                                    <template x-for="(day, idx) in cells()" :key="'d-'+idx">
                                        <button type="button" class="pluto-jalali-day" x-bind:class="{ 'is-empty': !day, 'is-selected': day === selectedJd }" x-bind:disabled="!day" x-on:click.prevent="pick(day)" x-text="label(day)"></button>
                                    </template>
                                </div>
                                <div class="pluto-jalali-popover__footer">
                                    <button type="button" x-on:click.prevent="clear()">پاک کردن</button>
                                    <button type="button" x-on:click.prevent="close()">بستن</button>
                                </div>
                            </div>
                        </div>
                        @break
                    @case('select')
                        <select id="field-{{ $form->id }}-{{ $field->name }}" name="{{ $field->name }}" x-model="values['{{ $field->name }}']">
                            <option value="">انتخاب کنید</option>
                            @foreach (($field->options_json ?? []) as $option)
                                <option value="{{ $option['value'] ?? '' }}" @selected(old($field->name) == ($option['value'] ?? ''))>
                                    {{ $option['label'] ?? ($option['value'] ?? '') }}
                                </option>
                            @endforeach
                        </select>
                        @break
                    @case('multiselect')
                        <div class="check-row">
                            @foreach (($field->options_json ?? []) as $option)
                                @php $val = $option['value'] ?? ''; @endphp
                                <label>
                                    <input
                                        type="checkbox"
                                        name="{{ $field->name }}[]"
                                        value="{{ $val }}"
                                        @checked(in_array($val, old($field->name, []), true))
                                        x-model="values['{{ $field->name }}']"
                                    >
                                    {{ $option['label'] ?? $val }}
                                </label>
                            @endforeach
                        </div>
                        @break
                    @case('file')
                    @case('image')
                        <input id="field-{{ $form->id }}-{{ $field->name }}" type="file" name="{{ $field->name }}" @if($field->type->value === 'image') accept="image/*" @endif>
                        @break
                    @default
                        <input id="field-{{ $form->id }}-{{ $field->name }}" type="text" name="{{ $field->name }}" value="{{ old($field->name) }}" placeholder="{{ $field->placeholder }}" x-model="values['{{ $field->name }}']">
                @endswitch

                @if ($field->help_text)
                    <div class="help">{{ $field->help_text }}</div>
                @endif
                @error($field->name)
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>
        @endforeach

        @error('form')
            <div class="error">{{ $message }}</div>
        @enderror

        <div class="form-actions">
            <template x-if="multi && step > 1">
                <button type="button" class="ghost" @click="step--">قبلی</button>
            </template>
            <template x-if="multi && step < maxStep">
                <button type="button" class="primary" @click="step++">بعدی</button>
            </template>
            <template x-if="!multi || step === maxStep">
                <button type="submit" class="primary">ارسال فرم</button>
            </template>
        </div>
    </form>
</div>
