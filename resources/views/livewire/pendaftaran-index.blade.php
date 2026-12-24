<div class="space-y-4">
    <x-reveal delay="0" class="block">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0 py-3">
            <h1 class="text-xl font-semibold py-3">Pendaftaran</h1>
            <p class="text-sm text-muted">Pendaftaran pelanggan baru dan statusnya.</p>
        </div>
    </div>

    </x-reveal>

    <x-data-table
        :rows="$customers"
        :columns="['NAMA', 'WA', 'PAKET', 'ALAMAT', 'STATUS', ['label' => 'AKSI', 'align' => 'right']]"
        :filters="$filters"
        filter-model="filter"
        :active-filter="$filter"
        empty-text="Tidak ada pendaftaran dengan status ini."
    >
        @foreach ($customers as $customer)
            <tr wire:key="customer-{{ $customer->id }}" class="hover:bg-surface-2">
                <td class="max-w-48 truncate px-4 py-3">{{ $customer->user?->name ?? '-' }}</td>
                <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $customer->phone }}</td>
                <td class="whitespace-nowrap px-4 py-3">{{ $customer->package?->name }}</td>
                <td class="max-w-64 truncate px-4 py-3 text-muted" title="{{ $customer->address }}">{{ $customer->address }}</td>
                <td class="whitespace-nowrap px-4 py-3">
                    <x-badge-status :status="$customer->status" />
                </td>
                <td class="px-4 py-3 text-right">
                    <a href="{{ route('pendaftaran.detail', $customer) }}"
                       class="inline-flex min-h-11 items-center text-primary hover:underline">
                        Detail
                    </a>
                </td>
            </tr>
        @endforeach

        <x-slot:cards>
            @foreach ($customers as $customer)
                <div wire:key="card-{{ $customer->id }}"
                     class="rounded-xl border border-border bg-surface p-4">
                    <div class="flex items-start justify-between gap-3">
                        <span class="min-w-0 break-words font-medium">{{ $customer->user?->name ?? '-' }}</span>
                        <x-badge-status :status="$customer->status" />
                    </div>
                    <p class="mt-1 text-sm text-muted">{{ $customer->package?->name }} · <span class="tabular-nums">{{ $customer->phone }}</span></p>
                    <p class="mt-1 break-words text-sm text-muted">{{ $customer->address }}</p>
                    <a href="{{ route('pendaftaran.detail', $customer) }}"
                       class="mt-3 inline-flex min-h-11 items-center text-sm text-primary hover:underline">
                        Detail →
                    </a>
                </div>
            @endforeach
        </x-slot:cards>
    </x-data-table>
</div>
