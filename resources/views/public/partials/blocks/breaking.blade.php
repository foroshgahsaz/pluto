@php
    $articles = $block['articles'] ?? collect();
    $titles = $articles->pluck('title')->filter()->implode(' ◆ ');
@endphp
@if ($titles !== '')
<div class="breaking">
    <div class="container">
        <strong>{{ $block['label'] ?? 'خبر فوری' }}</strong>
        <div class="ticker">
            <div class="ticker-track">
                <span>{{ $titles }}</span>
                <span aria-hidden="true">{{ $titles }}</span>
            </div>
        </div>
    </div>
</div>
@endif
