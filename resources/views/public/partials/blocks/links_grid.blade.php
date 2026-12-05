@php $items = $block['items'] ?? []; @endphp
@if ($items !== [])
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">{{ $block['title'] ?? 'پیوندها' }}</h2>
            @if (! empty($block['more_url']))
                <a class="more" href="{{ $block['more_url'] }}">{{ $block['more_label'] ?: 'مشاهده همه' }}<svg class="ic"><use href="#i-arrow"/></svg></a>
            @endif
        </div>
        <div class="county-grid">
            @foreach ($items as $item)
                @if (! empty($item['url']))
                    <a class="county" href="{{ $item['url'] }}">{{ $item['title'] }}<svg class="ic"><use href="#i-arrow"/></svg></a>
                @else
                    <span class="county">{{ $item['title'] }}</span>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endif
