<?php

namespace App\Support\Security;

class PageBlocksSanitizer
{
    public function __construct(
        protected HtmlSanitizer $html,
    ) {}

    /**
     * @return list<array<string, mixed>>|null
     */
    public function clean(mixed $blocks): ?array
    {
        if (! is_array($blocks) || $blocks === []) {
            return is_array($blocks) ? [] : null;
        }

        foreach ($blocks as &$block) {
            if (! is_array($block)) {
                continue;
            }

            $type = (string) ($block['type'] ?? '');
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            if ($type === 'rich_text' && array_key_exists('body', $data)) {
                $data['body'] = $this->html->clean((string) $data['body']);
            }

            $block['data'] = $data;
        }

        return $blocks;
    }
}
