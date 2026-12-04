@once
    @push('head')
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
        <link rel="stylesheet" href="{{ asset('css/pluto-jalali.css') }}?v={{ @filemtime(public_path('css/pluto-jalali.css')) ?: 1 }}">
        <script defer src="{{ asset('js/pluto-jalali-picker.js') }}?v={{ @filemtime(public_path('js/pluto-jalali-picker.js')) ?: 1 }}"></script>
        <style>
            .form-panel {
                max-width: 720px;
                background: rgba(255,255,255,.72);
                border: 1px solid var(--line);
                border-radius: .75rem;
                padding: clamp(1.2rem, 3vw, 2rem);
                box-shadow: 0 18px 50px rgba(7,23,20,.08);
            }
            .prose .form-panel { margin: 1.5rem 0; max-width: 100%; }
            .form-panel .field { margin-bottom: 1.05rem; }
            .form-panel label { display: block; font-weight: 700; margin-bottom: .35rem; }
            .form-panel .help { color: var(--muted); font-size: .85rem; margin-top: .25rem; }
            .form-panel input[type="text"],
            .form-panel input[type="number"],
            .form-panel input[type="date"],
            .form-panel input[type="file"],
            .form-panel select,
            .form-panel textarea {
                width: 100%;
                border: 1px solid var(--line);
                background: #fff;
                border-radius: .4rem;
                padding: .7rem .8rem;
                font: inherit;
            }
            .form-panel textarea { min-height: 7rem; resize: vertical; }
            .form-panel .error { color: #b91c1c; font-size: .85rem; margin-top: .3rem; }
            .form-actions { display: flex; flex-wrap: wrap; gap: .7rem; margin-top: 1.4rem; }
            .form-actions button, .form-actions .ghost {
                border: 0; border-radius: .35rem; padding: .75rem 1.1rem; font: inherit; cursor: pointer;
            }
            .form-actions button.primary { background: var(--accent); color: #1a1203; font-weight: 700; }
            .form-actions .ghost { background: transparent; border: 1px solid var(--line); }
            .success-box {
                border: 1px solid color-mix(in srgb, var(--primary) 35%, var(--line));
                background: color-mix(in srgb, var(--primary) 10%, #fff);
                border-radius: .6rem; padding: 1rem 1.1rem; margin-bottom: 1rem;
            }
            .step-dots { display: flex; gap: .4rem; margin-bottom: 1rem; }
            .step-dots span {
                width: .7rem; height: .7rem; border-radius: 999px;
                background: color-mix(in srgb, var(--primary) 25%, #fff);
            }
            .step-dots span.active { background: var(--accent); }
            .check-row { display: flex; flex-wrap: wrap; gap: .6rem 1rem; }
            .check-row label { font-weight: 500; display: inline-flex; gap: .35rem; align-items: center; }
            [x-cloak]{display:none!important}
        </style>
        <script>
            function plutoForm(config) {
                return {
                    multi: config.multi,
                    maxStep: config.maxStep,
                    step: 1,
                    values: config.values,
                    visibility: config.visibility,
                    fieldSteps: config.fieldSteps,
                    isVisible(name) {
                        const rules = this.visibility[name];
                        if (!rules) return true;
                        const normalized = Array.isArray(rules)
                            ? (rules.length && rules[0] && typeof rules[0] === 'object' && 'field' in rules[0] ? rules : [rules])
                            : [rules];

                        for (const rule of normalized) {
                            if (!rule || typeof rule !== 'object' || !('field' in rule)) continue;
                            const actual = this.values[rule.field];
                            const expected = rule.value;
                            const op = rule.operator || 'equals';
                            let ok = true;
                            if (op === 'equals') ok = String(actual ?? '') === String(expected ?? '');
                            else if (op === 'not_equals') ok = String(actual ?? '') !== String(expected ?? '');
                            else if (op === 'filled') ok = !(actual === null || actual === undefined || actual === '' || (Array.isArray(actual) && !actual.length));
                            else if (op === 'empty') ok = (actual === null || actual === undefined || actual === '' || (Array.isArray(actual) && !actual.length));
                            else if (op === 'in') ok = (Array.isArray(expected) ? expected : [expected]).map(String).includes(String(actual ?? ''));
                            if (!ok) return false;
                        }
                        return true;
                    }
                }
            }
        </script>
    @endpush
@endonce
