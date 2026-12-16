@php $items = $block['items'] ?? []; @endphp
@if ($items !== [])
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="section-title">{{ $block['title'] ?? 'خدمات' }}</h2>
                @if (! empty($block['subtitle']))
                    <p>{{ $block['subtitle'] }}</p>
                @endif
            </div>
            @if (! empty($block['more_url']))
                <a class="more" href="{{ $block['more_url'] }}">{{ $block['more_label'] ?: 'مشاهده همه خدمات' }}<svg class="ic"><use href="#i-arrow"/></svg></a>
            @endif
        </div>
        <div class="service-grid">
            @foreach ($items as $item)
                @if (! empty($item['url']))
                    <a class="service" href="{{ $item['url'] }}">
                        <i><svg class="ic"><use href="#i-{{ $item['icon'] ?? 'desk' }}"/></svg></i>
                        <b>{{ $item['title'] }}</b>
                        @if (! empty($item['subtitle']))
                            <span>{{ $item['subtitle'] }}</span>
                        @endif
                    </a>
                @else
                    <div class="service">
                        <i><svg class="ic"><use href="#i-{{ $item['icon'] ?? 'desk' }}"/></svg></i>
                        <b>{{ $item['title'] }}</b>
                        @if (! empty($item['subtitle']))
                            <span>{{ $item['subtitle'] }}</span>
                        @endif
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endif
