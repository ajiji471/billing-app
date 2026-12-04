@props(['title' => 'Tidak ada data', 'description' => null])

<div class="rounded-xl border border-border bg-surface px-4 py-10 text-center">
    <p class="font-medium">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 text-sm text-muted">{{ $description }}</p>
    @endif
</div>