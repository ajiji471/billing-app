@component('layouts.admin', ['title' => $heading])
    <div class="rounded-xl border border-border bg-surface px-4 py-10 text-center">
        <h1 class="text-xl font-semibold">Ini halaman {{ $heading }}</h1>
        <p class="mt-1 text-sm text-muted">Isi halaman ini menyusul pada fase berikutnya.</p>
    </div>
@endcomponent
