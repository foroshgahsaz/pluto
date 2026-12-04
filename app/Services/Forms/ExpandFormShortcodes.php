<?php

namespace App\Services\Forms;

use App\Models\Form;
use App\Models\Site;
use App\Support\Security\HtmlSanitizer;

class ExpandFormShortcodes
{
    public function __construct(
        protected HtmlSanitizer $sanitizer,
    ) {}

    public function inHtml(?string $html, Site $site): string
    {
        $clean = $this->sanitizer->clean($html);

        if ($clean === '' || ! str_contains($clean, '[') ) {
            return $clean;
        }

        return (string) preg_replace_callback(
            '/\[(?:form|فرم)(?::|\s+slug\s*=\s*)["\']?([A-Za-z0-9\-_]+)["\']?\s*\]/iu',
            function (array $matches) use ($site): string {
                $form = $this->activeForm($site, $matches[1]);
                if (! $form) {
                    return '';
                }

                return view('public.forms.embed', [
                    'site' => $site,
                    'form' => $form,
                ])->render();
            },
            $clean,
        );
    }

    public function activeForm(Site $site, ?string $slug = null, ?int $formId = null): ?Form
    {
        if ($slug === null && $formId === null) {
            return null;
        }

        return Form::query()
            ->where('site_id', $site->id)
            ->where('is_active', true)
            ->when($formId, fn ($query) => $query->whereKey($formId))
            ->when($slug, fn ($query) => $query->where('slug', $slug))
            ->with('fields')
            ->first();
    }
}
