<?php

    use App\Models\User;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\Hash;
    use Livewire\Attributes\Layout;
    use Livewire\Attributes\Validate;
    use Livewire\Component;

    new #[Layout('layouts::guest')] class extends Component {
        #[Validate('required|string|max:100')]
        public string $name = '';

        #[Validate('required|string|min:8|max:20')]
        public string $phone = '';

        #[Validate('required|string|min:6|confirmed')]
        public string $password = '';

        public string $password_confirmation = '';

        public function register()
        {
            $this->validate();

            $cleanPhone = preg_replace('/[^0-9]/', '', $this->phone);

            if (User::where('phone', $cleanPhone)->exists()) {
                $this->addError('phone', 'Nomor telepon ini sudah terdaftar.');
                return;
            }

            $user = User::create([
                'name' => trim($this->name),
                'phone' => $cleanPhone,
                'email' => null,
                'password' => Hash::make($this->password),
                'role' => 'customer',
                'is_active' => true,
            ]);

            Auth::login($user);
            session()->regenerate();

            $this->dispatch('toast', message: 'Akun berhasil dibuat! Selamat datang di rainbowy.');

            return $this->redirect(route('customer.home'), navigate: true);
        }
    };
?>

<div class="space-y-5">
    {{-- Brand Logo --}}
    <div class="text-center space-y-2">
        <a href="{{ route('customer.home') }}" wire:navigate
            class="inline-flex items-center gap-2 px-4 py-1.5 bg-[#FF66B2] text-white font-black text-2xl border-4 border-black shadow-[4px_4px_0px_0px_#000] hover:-translate-y-0.5 transition">
            <i data-lucide="cake-slice" class="w-6 h-6"></i>
            rainbowy
        </a>
        <p class="text-xs font-black uppercase tracking-wider text-neutral-700">
            Daftar Akun Pelanggan Baru
        </p>
    </div>

    {{-- Card Register --}}
    <x-ui.card bg="bg-white" class="!p-6 space-y-5 border-4 shadow-[8px_8px_0px_0px_#000]">
            <form wire:submit="register" class="space-y-4">
                <div class="space-y-1">
                    <x-ui.input label="Nama Lengkap" type="text" wire:model="name" placeholder="Budi Santoso"
                        autocomplete="name" />
                    @error('name')
                        <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1">
                    <x-ui.input label="Nomor Telepon / WhatsApp" type="tel" wire:model="phone" placeholder="081234567890"
                        autocomplete="tel" />
                    @error('phone')
                        <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1" x-data="{ show: false }">
                    <label class="block text-xs font-black uppercase tracking-wider">Password</label>
                    <div class="relative">
                        <input :type="show ? 'text' : 'password'" wire:model="password" placeholder="Minimal 6 karakter"
                            autocomplete="new-password"
                            class="w-full px-3 py-2 pr-10 bg-white border-2 border-black font-bold text-sm focus:outline-none focus:shadow-[3px_3px_0px_0px_#000] transition">
                        <button type="button" @click="show = !show"
                            class="absolute inset-y-0 right-0 px-3 flex items-center cursor-pointer"
                            aria-label="Tampilkan password">
                            <i x-show="!show" data-lucide="eye" class="w-4 h-4"></i>
                            <i x-show="show" x-cloak data-lucide="eye-off" class="w-4 h-4"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1">
                    <x-ui.input label="Ulangi Password" type="password" wire:model="password_confirmation"
                        placeholder="Ketik ulang password" autocomplete="new-password" />
                </div>

                <x-ui.button type="submit" variant="success" size="lg" class="w-full">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    <span wire:loading.remove wire:target="register">Daftar Sekarang</span>
                    <span wire:loading wire:target="register">Membuat Akun...</span>
                </x-ui.button>
            </form>

            <div class="pt-4 border-t-2 border-dashed border-black text-center space-y-2">
                <p class="text-xs font-bold">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" wire:navigate
                        class="font-black uppercase text-[#FF66B2] hover:underline">
                        Masuk di sini
                    </a>
                </p>
                <a href="{{ route('customer.home') }}" wire:navigate
                    class="text-xs font-black uppercase hover:text-[#FF66B2] inline-flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    Kembali ke Toko (Pesan Tanpa Login)
                </a>
            </div>
        </x-ui.card>
</div>
