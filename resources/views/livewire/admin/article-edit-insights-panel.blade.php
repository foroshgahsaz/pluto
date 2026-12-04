<div class="pluto-article-insights" wire:poll.60s="prolongEditLock">
    @if ($editLockBlocked)
        <div class="pluto-insight-banner pluto-insight-banner--danger" role="alert">
            <strong>ویرایش قفل است.</strong>
            این خبر هم‌اکنون توسط «{{ $editLockHolder }}» در حال ویرایش است. تا پایان نشست او، ذخیره غیرفعال است.
        </div>
    @else
        <div class="pluto-insight-banner pluto-insight-banner--ok">
            شما در حال ویرایش هستید؛ قفل همزمانی هر ۱۵ دقیقه با فعالیت شما تمدید می‌شود.
        </div>
    @endif

    <div class="pluto-insight-stats">
        <div class="pluto-insight-stat">
            <span class="label">بازدید کل</span>
            <span class="value">{{ $stats['total'] ?? '۰' }}</span>
        </div>
        <div class="pluto-insight-stat">
            <span class="label">۲۴ ساعت اخیر</span>
            <span class="value">{{ $stats['last_24h'] ?? '۰' }}</span>
        </div>
        <div class="pluto-insight-stat">
            <span class="label">ساعت جاری</span>
            <span class="value">{{ $stats['current_hour'] ?? '۰' }}</span>
        </div>
    </div>

    @if (! empty($stats['hourly']))
        <div class="pluto-insight-chart" aria-hidden="true">
            @foreach ($stats['hourly'] as $bar)
                <div class="bar" style="height: {{ max(4, $bar['pct']) }}%" title="{{ $bar['label'] }}: {{ $bar['views'] }}"></div>
            @endforeach
        </div>
        <p class="pluto-insight-chart-caption">بازدید ساعتی (۲۴ ساعت اخیر) — به‌روزرسانی خودکار</p>
    @endif
</div>