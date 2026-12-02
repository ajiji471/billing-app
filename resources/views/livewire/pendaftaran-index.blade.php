<div>
    <h1>Pendaftaran</h1>

    <p>
        @foreach ($filters as $value => $label)
            <button
                type="button"
                wire:click="$set('filter', '{{ $value }}')"
                wire:key="filter-{{ $value }}"
                @if ($filter === $value) aria-current="true" @endif
            >{{ $label }}</button>
        @endforeach
    </p>

    @if ($customers->isEmpty())
        <p>Tidak ada pendaftaran dengan status ini.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>WA</th>
                    <th>Paket</th>
                    <th>Alamat</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($customers as $customer)
                    <tr wire:key="customer-{{ $customer->id }}">
                        <td>{{ $customer->user?->name }}</td>
                        <td>{{ $customer->phone }}</td>
                        <td>{{ $customer->package?->name }}</td>
                        <td>{{ $customer->address }}</td>
                        <td>{{ $customer->status }}</td>
                        <td><a href="{{ route('pendaftaran.detail', $customer) }}">Detail</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $customers->links() }}
    @endif
</div>
