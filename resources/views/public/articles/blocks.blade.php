@php
    use App\Services\Forms\ExpandFormShortcodes;
    $expander = app(ExpandFormShortcodes::class);
@endphp

@foreach ($blocks ?? [] as $block)
    @php
        $type = is_array($block) ? ($block['type'] ?? '') : '';
        $data = is_array($block) ? ($block['data'] ?? []) : [];
    @endphp

    @if ($type === 'form')
        @php $embedded = $expander->activeForm($site, null, isset($data['form_id']) ? (int) $data['form_id'] : null); @endphp
        @if ($embedded)
            <section style="margin:1.6rem 0;">
                @include('public.forms.embed', ['site' => $site, 'form' => $embedded])
            </section>
        @endif
    @elseif ($type === 'text' && ! empty($data['body']))
        <div class="prose" style="margin:1.2rem 0;">
            {!! $expander->inHtml((string) $data['body'], $site) !!}
        </div>
    @elseif ($type === 'quote' && ! empty($data['quote']))
        <blockquote style="margin:1.2rem 0; padding:.8rem 1rem; border-right:3px solid var(--accent); background:rgba(255,255,255,.5);">
            <p>{{ $data['quote'] }}</p>
            @if (! empty($data['citation']))
                <footer class="meta">{{ $data['citation'] }}</footer>
            @endif
        </blockquote>
    @elseif ($type === 'embed' && ! empty($data['url']))
        <p style="margin:1.2rem 0;">
            <a href="{{ $data['url'] }}" rel="noopener noreferrer" target="_blank">{{ $data['caption'] ?: $data['url'] }}</a>
        </p>
    @endif
@endforeach
