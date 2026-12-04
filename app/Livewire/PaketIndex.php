<?php

namespace App\Livewire;

use App\Models\Customer;
use App\Models\Package;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class PaketIndex extends Component
{
    #[Url]
    public string $search = '';

    #[Url]
    public string $status = 'semua';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $speed = '';

    public string $price = '';

    public bool $is_active = true;

    public ?int $menuOpen = null;

    public ?int $confirmDeleteId = null;

    public ?string $notice = null;

    public ?string $error = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'unique:packages,name,'.($this->editingId ?? 'NULL')],
            'speed' => ['required', 'string', 'max:50'],
            'price' => ['required', 'integer', 'min:10000'],
        ];
    }

    public function resetForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->name = '';
        $this->speed = '';
        $this->price = '';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $package = Package::findOrFail($id);
        $this->resetForm();
        $this->editingId = $package->id;
        $this->name = $package->name;
        $this->speed = $package->speed;
        $this->price = (string) $package->price;
        $this->is_active = $package->is_active;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'name' => trim($this->name),
            'speed' => trim($this->speed),
            'price' => (int) $this->price,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            Package::findOrFail($this->editingId)->update($data);
            $this->notice = 'Paket diperbarui.';
        } else {
            Package::create($data);
            $this->notice = 'Paket ditambahkan.';
        }

        $this->resetForm();
    }

    public function toggleMenu(int $id): void
    {
        $this->menuOpen = $this->menuOpen === $id ? null : $id;
    }

    public function askDelete(int $id): void
    {
        $this->menuOpen = null;
        $this->confirmDeleteId = $id;
    }

    public function cancelDelete(): void
    {
        $this->confirmDeleteId = null;
    }

    public function delete(): void
    {
        $package = Package::findOrFail($this->confirmDeleteId);

        if ($package->customers()->count() > 0) {
            $this->error = "Paket masih dipakai {$package->customers()->count()} pelanggan, tidak bisa dihapus.";
            $this->confirmDeleteId = null;

            return;
        }

        $package->delete();
        $this->notice = 'Paket dihapus.';
        $this->confirmDeleteId = null;
    }

    public function render()
    {
        $counts = [
            'semua' => Package::count(),
            'active' => Package::where('is_active', true)->count(),
            'inactive' => Package::where('is_active', false)->count(),
        ];

        $packages = Package::query()
            ->withCount(['customers as subscribers_count' => fn ($query) => $query->where('status', 'active')])
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when(trim($this->search) !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(fn ($query) => $query
                    ->where('name', 'like', $term)
                    ->orWhere('speed', 'like', $term));
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('livewire.paket-index', [
            'packages' => $packages,
            'counts' => $counts,
            'activeSubscribers' => Customer::where('status', 'active')->count(),
            'filters' => [
                'semua' => 'Semua',
                'active' => 'Aktif',
                'inactive' => 'Nonaktif',
            ],
        ]);
    }
}
