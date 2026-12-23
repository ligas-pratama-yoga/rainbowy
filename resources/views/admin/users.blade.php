<?php

    use App\Models\User;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\Hash;
    use Illuminate\Validation\Rule;
    use Livewire\Attributes\Computed;
    use Livewire\Attributes\Layout;
    use Livewire\Component;

    new #[Layout('layouts::admin')] class extends Component {
        public string $search = '';
        public string $roleFilter = 'Semua';

        public ?int $editingId = null;
        public string $name = '';
        public string $phone = '';
        public string $role = 'cashier';
        public string $password = '';
        public bool $is_active = true;

        public function openCreate(): void
        {
            $this->resetErrorBag();
            $this->reset(['editingId', 'name', 'phone', 'password']);
            $this->role = 'cashier'; // default tambah kasir
            $this->is_active = true;
            $this->dispatch('open-modal', name: 'user-modal');
        }

        public function openEdit(int $id): void
        {
            $user = User::find($id);
            if (! $user) {
                return;
            }

            $this->resetErrorBag();
            $this->editingId = $user->id;
            $this->name = $user->name;
            $this->phone = $user->phone ?? '';
            $this->role = $user->role;
            $this->is_active = (bool) $user->is_active;
            $this->password = ''; // kosongkan agar tidak wajib diganti saat edit
            $this->dispatch('open-modal', name: 'user-modal');
        }

        public function save(): void
        {
            $cleanPhone = preg_replace('/[^0-9]/', '', $this->phone);
            $this->phone = $cleanPhone;

            $this->validate([
                'name' => ['required', 'string', 'max:100'],
                'phone' => [
                    'required',
                    'string',
                    'min:8',
                    'max:20',
                    Rule::unique('users', 'phone')->ignore($this->editingId),
                ],
                'role' => ['required', Rule::in(['admin', 'cashier', 'customer'])],
                'password' => $this->editingId
                    ? ['nullable', 'string', 'min:6']
                    : ['required', 'string', 'min:6'],
            ], [
                'phone.unique' => 'Nomor telepon ini sudah digunakan pengguna lain.',
                'password.required' => 'Password wajib diisi untuk pengguna baru.',
                'password.min' => 'Password minimal 6 karakter.',
            ]);

            // Pengaman agar admin tidak mengubah status dirinya sendiri jadi nonaktif
            if ($this->editingId === Auth::id()) {
                $this->is_active = true;
            }

            $payload = [
                'name' => trim($this->name),
                'phone' => $cleanPhone,
                'role' => $this->role,
                'is_active' => $this->is_active,
            ];

            if ($this->password !== '') {
                $payload['password'] = Hash::make($this->password);
            }

            if ($this->editingId) {
                User::whereKey($this->editingId)->update($payload);
                $this->dispatch('toast', message: 'Data pengguna berhasil diperbarui!');
            } else {
                $payload['email'] = null;
                User::create($payload);
                $this->dispatch('toast', message: 'Pengguna baru berhasil ditambahkan!');
            }

            $this->dispatch('close-modal', name: 'user-modal');
            $this->reset(['editingId', 'name', 'phone', 'password']);
            $this->role = 'cashier';
            $this->is_active = true;
        }

        public function toggleActive(int $id): void
        {
            if ($id === Auth::id()) {
                $this->dispatch('toast', message: 'Tidak dapat menonaktifkan akun yang sedang dipakai.');
                return;
            }

            $user = User::find($id);
            if (! $user) {
                return;
            }

            $user->update(['is_active' => ! $user->is_active]);
            $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

            $this->dispatch('toast', message: "Akun {$user->name} {$status}.");
        }

        public function delete(int $id): void
        {
            if ($id === Auth::id()) {
                $this->dispatch('toast', message: 'Tidak dapat menghapus akun yang sedang dipakai.');
                return;
            }

            $user = User::find($id);
            if (! $user) {
                return;
            }

            $user->delete();
            $this->dispatch('toast', message: "Akun {$user->name} berhasil dihapus.");
        }

        #[Computed]
        public function users()
        {
            $q = trim($this->search);

            return User::withCount('orders')
                ->when($this->roleFilter !== 'Semua', fn ($query) => $query->where('role', $this->roleFilter))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('name', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    });
                })
                ->latest()
                ->get();
        }
    };
?>

<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h2 class="text-2xl font-black uppercase">Kelola Pengguna</h2>
        <x-ui.button variant="primary" wire:click="openCreate">
            <i data-lucide="user-plus" class="w-4 h-4"></i> Tambah Pengguna
        </x-ui.button>
    </div>

    <x-ui.card class="!p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="w-full md:w-72">
            <x-ui.input wire:model.live.debounce.300ms="search" placeholder="Cari nama atau no. telepon..." />
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach (['Semua', 'admin', 'cashier', 'customer'] as $role)
            <button type="button" wire:click="$set('roleFilter', '{{ $role }}')"
                class="px-3 py-1.5 text-xs font-black uppercase border-2 border-black cursor-pointer {{ $roleFilter === $role ? 'bg-black text-white' : 'bg-[#FFFBEB] shadow-[2px_2px_0px_0px_#000]' }}">
                {{ $role }}
            </button>
            @endforeach
        </div>
    </x-ui.card>

    <div class="overflow-x-auto border-2 border-black shadow-[5px_5px_0px_0px_#000] bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-[#FACC15] border-b-2 border-black font-black uppercase text-xs">
                <tr>
                    <th class="p-3">Nama</th>
                    <th class="p-3">No. Telepon</th>
                    <th class="p-3">Role</th>
                    <th class="p-3">Transaksi</th>
                    <th class="p-3">Status</th>
                    <th class="p-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y-2 divide-black font-bold">
                @forelse ($this->users as $user)
                <tr wire:key="admin-user-{{ $user->id }}" class="hover:bg-[#FFFBEB]">
                    <td class="p-3 font-black">{{ $user->name }}</td>
                    <td class="p-3">{{ $user->phone ?? '-' }}</td>
                    <td class="p-3">
                        <x-ui.badge
                            :color="$user->role === 'admin' ? 'pink' : ($user->role === 'cashier' ? 'blue' : 'yellow')">
                            {{ $user->role }}
                        </x-ui.badge>
                    </td>
                    <td class="p-3">{{ $user->orders_count }}x</td>
                    <td class="p-3">
                        <x-ui.badge :color="$user->is_active ? 'green' : 'red'">
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-ui.badge>
                    </td>
                    <td class="p-3 text-right space-x-1 whitespace-nowrap">
                        <x-ui.button size="sm" variant="warning" wire:click="openEdit({{ $user->id }})" title="Edit">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        </x-ui.button>

                        @if ($user->id !== auth()->id())
                        <x-ui.button size="sm" :variant="$user->is_active ? 'secondary' : 'success'"
                            wire:click="toggleActive({{ $user->id }})"
                            :title="$user->is_active ? 'Nonaktifkan' : 'Aktifkan'">
                            <i data-lucide="{{ $user->is_active ? 'user-x' : 'user-check' }}" class="w-3.5 h-3.5"></i>
                        </x-ui.button>

                        <x-ui.button size="sm" variant="danger" wire:click="delete({{ $user->id }})"
                            wire:confirm="Yakin ingin menghapus akun {{ $user->name }}?" title="Hapus">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </x-ui.button>
                        @else
                        <span class="text-[11px] font-black text-neutral-400 uppercase ml-1">Akun Anda</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="p-8 text-center text-neutral-500">Pengguna tidak ditemukan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Modal Tambah / Edit Pengguna --}}
    <x-ui.modal name="user-modal" :title="$editingId ? 'Edit Pengguna' : 'Tambah Pengguna Baru'">
        <form wire:submit="save" class="space-y-4">
            <div class="space-y-1">
                <x-ui.input label="Nama Lengkap" wire:model="name" placeholder="Siti Aminah" required />
                @error('name') <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1">
                <x-ui.input label="Nomor Telepon / WhatsApp" type="tel" wire:model="phone" placeholder="081234567890"
                    required />
                @error('phone') <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-black uppercase">Role</label>
                <select wire:model="role" class="w-full px-3 py-2 bg-white border-2 border-black font-bold text-sm">
                    <option value="cashier">Cashier (Kasir)</option>
                    <option value="admin">Admin</option>
                    <option value="customer">Customer (Pelanggan)</option>
                </select>
                @error('role') <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1" x-data="{ show: false }">
                <label class="block text-xs font-black uppercase">
                    Password {{ $editingId ? '(Kosongkan jika tidak diubah)' : '' }}
                </label>
                <div class="relative">
                    <input :type="show ? 'text' : 'password'" wire:model="password"
                        placeholder="{{ $editingId ? '••••••••' : 'Minimal 6 karakter' }}"
                        class="w-full px-3 py-2 pr-10 bg-white border-2 border-black font-bold text-sm focus:outline-none focus:shadow-[3px_3px_0px_0px_#000] transition">
                    <button type="button" @click="show = !show"
                        class="absolute inset-y-0 right-0 px-3 flex items-center cursor-pointer"
                        aria-label="Tampilkan password">
                        <i x-show="!show" data-lucide="eye" class="w-4 h-4"></i>
                        <i x-show="show" x-cloak data-lucide="eye-off" class="w-4 h-4"></i>
                    </button>
                </div>
                @error('password') <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p> @enderror
            </div>

            @if ($editingId !== auth()->id())
            <label class="flex items-center gap-2 cursor-pointer select-none">
                <input type="checkbox" wire:model="is_active" class="w-4 h-4 accent-[#4ADE80] border-2 border-black">
                <span class="text-xs font-black uppercase">Akun Aktif (Bisa Login)</span>
            </label>
            @endif

            <x-ui.button type="submit" variant="success" class="w-full">
                {{ $editingId ? 'Simpan Perubahan' : 'Tambah Pengguna' }}
            </x-ui.button>
        </form>
    </x-ui.modal>
</div>
