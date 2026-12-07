<?php

namespace App\Livewire;

use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class PelangganIndex extends Component
{
    #[Url]
    public string $search = '';

    #[Url]
    public string $status = 'semua';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $address = '';

    public ?int $packageId = null;

    public string $customerStatus = 'pending';

    public ?int $menuOpen = null;

    public ?int $confirmDeleteId = null;

    public ?string $notice = null;

    public ?string $error = null;

    protected function rules(): array
    {
        $userId = $this->editingId ? Customer::findOrFail($this->editingId)->user_id : null;

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^(0|62)8[0-9]{8,12}$/', Rule::unique('users', 'phone')->ignore($userId)],
            'address' => ['required', 'string', 'max:255'],
            'packageId' => ['required', Rule::exists('packages', 'id')],
            'customerStatus' => ['required', Rule::in(['pending', 'approved', 'active', 'stopped'])],
            'password' => $this->editingId
                ? ['nullable', 'string', 'min:8', 'confirmed']
                : ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function resetForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->name = '';
        $this->phone = '';
        $this->password = '';
        $this->password_confirmation = '';
        $this->address = '';
        $this->packageId = null;
        $this->customerStatus = 'pending';
        $this->resetValidation();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $customer = Customer::with('user')->findOrFail($id);

        $this->resetForm();
        $this->editingId = $customer->id;
        $this->name = $customer->user?->name ?? '';
        $this->phone = $customer->user?->phone ?? $customer->phone ?? '';
        $this->address = $customer->address ?? '';
        $this->packageId = $customer->package_id;
        $this->customerStatus = $customer->status;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $this->phone = OtpService::normalizePhone($this->phone);
        $this->validate();

        $customerData = [
            'package_id' => $this->packageId,
            'phone' => $this->phone,
            'address' => trim($this->address),
            'status' => $this->customerStatus,
        ];

        DB::transaction(function () use ($customerData) {
            if ($this->editingId) {
                $customer = Customer::findOrFail($this->editingId);
                $customer->update($customerData);

                if ($customer->user) {
                    $userData = ['name' => trim($this->name), 'phone' => $this->phone];
                    if ($this->password !== '') {
                        $userData['password'] = $this->password;
                    }
                    $customer->user->update($userData);
                }

                $this->notice = 'Akun pelanggan diperbarui.';
            } else {
                $user = User::create([
                    'name' => trim($this->name),
                    'phone' => $this->phone,
                    'password' => $this->password,
                    'role' => 'customer',
                ]);
                $user->customers()->create($customerData);

                $this->notice = 'Akun pelanggan ditambahkan.';
            }
        });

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
        $customer = Customer::with('user')->findOrFail($this->confirmDeleteId);

        if ($customer->invoices()->count() > 0) {
            $this->error = 'Pelanggan masih punya '.$customer->invoices()->count().' tagihan, tidak bisa dihapus. Set status Berhenti (stopped) untuk menghentikan layanan.';
            $this->confirmDeleteId = null;

            return;
        }

        DB::transaction(function () use ($customer) {
            $user = $customer->user;
            $customer->delete();
            $user?->delete();
        });

        $this->notice = 'Akun pelanggan dihapus.';
        $this->confirmDeleteId = null;
    }

    public function render()
    {
        $statusCounts = Customer::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $overdue = fn ($query) => $query->whereHas('invoices', fn ($invoices) => $invoices
            ->where('status', 'unpaid')
            ->where('due_date', '<', today()));

        $counts = [
            'semua' => (int) $statusCounts->sum(),
            'active' => (int) ($statusCounts['active'] ?? 0),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0),
            'overdue' => Customer::where($overdue)->count(),
            'stopped' => (int) ($statusCounts['stopped'] ?? 0),
        ];

        $customers = Customer::query()
            ->with(['user', 'package'])
            ->when($this->status === 'overdue', $overdue)
            ->when(in_array($this->status, ['active', 'pending', 'approved', 'stopped'], true), fn ($query) => $query->where('status', $this->status))
            ->when(trim($this->search) !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(fn ($query) => $query
                    ->whereHas('user', fn ($user) => $user->where('name', 'like', $term))
                    ->orWhere('phone', 'like', $term));
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('livewire.pelanggan-index', [
            'customers' => $customers,
            'counts' => $counts,
            'packages' => Package::orderBy('name')->get(),
            'statusOptions' => [
                'pending' => 'Menunggu',
                'approved' => 'Disetujui',
                'active' => 'Aktif',
                'stopped' => 'Berhenti',
            ],
            'filters' => [
                'semua' => 'Semua',
                'active' => 'Aktif',
                'pending' => 'Menunggu',
                'approved' => 'Disetujui',
                'overdue' => 'Menunggak',
                'stopped' => 'Berhenti',
            ],
        ]);
    }
}
