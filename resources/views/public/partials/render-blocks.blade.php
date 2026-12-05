@foreach ($blocks ?? [] as $block)
    @php
        $type = is_array($block) ? ($block['type'] ?? '') : '';
        $data = is_array($block) ? ($block['data'] ?? []) : [];
    @endphp
    @if (view()->exists('public.partials.blocks.'.$type))
        @include('public.partials.blocks.'.$type, ['block' => $data, 'site' => $site])
    @endif
@endforeach
