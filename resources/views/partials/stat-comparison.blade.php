@php
    $dark = $dark ?? false;
    $metric = $comparison['metrics'][$metricKey] ?? null;
    $delta = (float) ($metric['delta'] ?? 0);
    $direction = abs($delta) < 0.05 ? 'flat' : ($delta > 0 ? 'up' : 'down');
    $classes = $dark
        ? ['up' => 'text-emerald-200', 'down' => 'text-rose-200', 'flat' => 'text-emerald-100']
        : ['up' => 'text-emerald-600', 'down' => 'text-rose-600', 'flat' => 'text-slate-400'];
    $icons = ['up' => 'fa-arrow-trend-up', 'down' => 'fa-arrow-trend-down', 'flat' => 'fa-minus'];
    $muted = $dark ? 'text-emerald-100/70' : 'text-slate-400';
@endphp
@if ($metric)
    <span class="inline-flex min-w-0 items-center gap-1 font-semibold {{ $classes[$direction] }}"
          title="{{ $comparison['range_label'] }}: {{ \App\Support\Format::rupiah($metric['current']) }} vs {{ \App\Support\Format::rupiah($metric['previous']) }}">
        <i class="fa-solid {{ $icons[$direction] }} text-[9px]"></i>
        <span class="truncate">
            {{ $delta > 0 ? '+' : '' }}{{ number_format($delta, 1) }}%
            <span class="font-medium {{ $muted }}">vs bln lalu</span>
        </span>
    </span>
@else
    <span class="font-medium {{ $muted }}">Semua periode</span>
@endif
