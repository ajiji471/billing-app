<div>
    <div>
        <h1>Verifikasi Pembayaran</h1>
        <p>Setujui atau tolak bukti transfer yang diunggah pelanggan.</p>
    </div>

    @error('error')
        <p>{{ $message }}</p>
    @enderror

    @if ($notice)
        <p role="status">{{ $notice }}</p>
    @endif

    {{-- Filter metode --}}
    <div role="tablist" aria-label="Filter metode pembayaran">
        <button type="button" role="tab" wire:click="$set('method', 'semua')"
                @if ($method === 'semua') aria-selected="true" @endif>
            Semua ({{ $total }})
        </button>
        <button type="button" role="tab" wire:click="$set('method', 'transfer')"
                @if ($method === 'transfer') aria-selected="true" @endif>
            Transfer manual ({{ $methodCounts['transfer'] ?? 0 }})
        </button>
        <button type="button" role="tab" wire:click="$set('method', 'midtrans')"
                @if ($method === 'midtrans') aria-selected="true" @endif>
            Midtrans ({{ $methodCounts['midtrans'] ?? 0 }})
        </button>
    </div>

    @if ($queue->isEmpty())
        <p>Tidak ada bukti yang menunggu verifikasi.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>PELANGGAN</th>
                    <th>TAGIHAN</th>
                    <th>NOMINAL</th>
                    <th>DIKIRIM</th>
                    <th>BUKTI</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($queue as $payment)
                    <tr wire:key="payment-{{ $payment->id }}">
                        <td>
                            <p>{{ $payment->invoice->customer->user->name }}</p>
                            <p>{{ $payment->invoice->customer->phone }}</p>
                            <p>{{ $payment->invoice->customer->package?->speed ?? $payment->invoice->customer->package?->name ?? '-' }}</p>
                        </td>
                        <td>
                            <p>{{ $payment->invoice->number }}</p>
                            <p>Periode {{ $payment->invoice->period_start->format('F Y') }}</p>
                            <p>Metode: {{ $payment->method }}</p>
                        </td>
                        <td>Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                        <td>
                            {{ $payment->submitted_at?->format('d M Y H:i') ?? '-' }}
                        </td>
                        <td>
                            @if ($payment->proof_path)
                                <a href="{{ route('verify.proof', $payment) }}" target="_blank" rel="noopener">Buka bukti</a>
                            @else
                                <span>Tidak ada</span>
                            @endif
                        </td>
                        <td>
                            <button type="button" wire:click="approve({{ $payment->id }})">Setujui</button>
                            <button type="button" wire:click="toggleReject({{ $payment->id }})">
                                {{ ! empty($rejecting[$payment->id]) ? 'Batal' : 'Tolak' }}
                            </button>

                            @if (! empty($rejecting[$payment->id]))
                                <div wire:key="reject-{{ $payment->id }}">
                                    <textarea wire:model="rejectReasons.{{ $payment->id }}"
                                              placeholder="Alasan penolakan (wajib diisi)"></textarea>
                                    @error("rejectReasons.{$payment->id}") <p>{{ $message }}</p> @enderror
                                    <button type="button" wire:click="reject({{ $payment->id }})">Tolak pembayaran</button>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>