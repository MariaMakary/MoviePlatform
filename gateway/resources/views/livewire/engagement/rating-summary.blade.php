<span>
    @if (($summary['count'] ?? 0) > 0)
        {{ number_format($summary['average'], 1) }} from {{ $summary['count'] }} KAIA {{ Str::plural('member', $summary['count']) }}
    @endif
</span>
