@if (filled($block['heading'] ?? null) || filled($block['body'] ?? null))
<section class="section">
    <div class="container">
        <div class="panel">
            @if (! empty($block['heading']))
                <h2 class="section-title">{{ $block['heading'] }}</h2>
            @endif
            @if (! empty($block['body']))
                <div class="prose">{!! $block['body'] !!}</div>
            @endif
        </div>
    </div>
</section>
@endif
