@props(['status', 'label'])

@php
    // Peta statis — dilarang class dinamis (skill-ui §3.3).
    $map = [
        'pending' => 'bg-info/15 text-info border-info/30',
        'approved' => 'bg-primary/15 text-primary border-primary/30',
        'active' => 'bg-success/15 text-success border-success/30',
        'overdue' => 'bg-warning/15 text-warning border-warning/30',
        'stopped' => 'bg-surface-2 text-muted border-border',
        'rejected' => 'bg-danger/15 text-danger border-danger/30',
        'paid' => 'bg-success/15 text-success border-success/30',
        'unpaid' => 'bg-warning/15 text-warning border-warning/30',
        'pending_verification' => 'bg-info/15 text-info border-info/30',
        'terlambat' => 'bg-danger/15 text-danger border-danger/30',
    ];
    $class = $map[$status] ?? 'bg-surface-2 text-muted border-border';
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium', $class]) }}>
    {{ $label ?? $status }}
</span>
