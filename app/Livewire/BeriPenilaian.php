<?php

namespace App\Livewire;

use App\Models\Invoice;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class BeriPenilaian extends Component
{
    public Invoice $invoice;

    public string $score = '';

    public string $comment = '';

    public function mount(Invoice $invoice): void
    {
        abort_unless($invoice->customer->user_id === auth()->id(), 403);
        abort_unless($invoice->status === 'paid', 404);

        if ($invoice->rating()->exists()) {
            $this->redirect(route('billing.my'));

            return;
        }

        $this->invoice = $invoice;
    }

    public function submit(): void
    {
        $this->validate([
            'score' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ], [
            'score.required' => 'Pilih bintang penilaian terlebih dahulu.',
            'score.between' => 'Penilaian harus antara 1 sampai 5 bintang.',
            'comment.max' => 'Komentar maksimal 500 karakter.',
        ]);

        if ($this->invoice->rating()->exists()) {
            session()->flash('status', 'Tagihan ini sudah dinilai.');
            $this->redirect(route('billing.my'));

            return;
        }

        $this->invoice->rating()->create([
            'customer_id' => $this->invoice->customer_id,
            'score' => (int) $this->score,
            'comment' => trim($this->comment) !== '' ? trim($this->comment) : null,
        ]);

        session()->flash('status', 'Terima kasih atas penilaian Anda.');
        $this->redirect(route('billing.my'));
    }

    public function render()
    {
        return view('livewire.beri-penilaian');
    }
}
