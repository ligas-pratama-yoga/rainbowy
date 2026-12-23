<?php

    use Illuminate\Support\Facades\Auth;
    use Livewire\Attributes\Layout;
    use Livewire\Attributes\Validate;
    use Livewire\Component;

    new #[Layout('layouts::guest')] class extends Component {
        #[Validate('required|string|min:8|max:20')]
        public string $phone = '';

        #[Validate('required|min:6')]
        public string $password = '';

        public bool $remember = false;

        public function login()
        {
            $this->validate();

            $cleanPhone = preg_replace('/[^0-9]/', '', $this->phone);

            if (! Auth::attempt(['phone' => $cleanPhone, 'password' => $this->password], $this->remember)) {
                $this->addError('phone', 'Nomor telepon atau password salah.');
                return;
            }

            $user = Auth::user();

            if (! $user->is_active) {
                Auth::logout();
                $this->addError('phone', 'Akun ini sedang dinonaktifkan. Hubungi Admin.');
                return;
            }

            session()->regenerate();

            $destination = match ($user->role) {
                'admin' => route('admin.dashboard'),
                'kasir' => route('cashier.dashboard'),
                default => route('customer.home'),
            };

            return $this->redirect($destination, navigate: true);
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
            Masuk dengan Nomor Telepon
        </p>
    </div>

    {{-- Card Login --}}
    <x-ui.card bg="bg-white" class="!p-6 space-y-5 border-4 shadow-[8px_8px_0px_0px_#000]">
        <form wire:submit="login" class="space-y-4">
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
                    <input :type="show ? 'text' : 'password'" wire:model="password" placeholder="••••••••"
                        autocomplete="current-password"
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

            <label class="flex items-center gap-2 cursor-pointer select-none">
                <input type="checkbox" wire:model="remember" class="w-4 h-4 accent-[#FF66B2] border-2 border-black">
                <span class="text-xs font-bold">Ingat saya di perangkat ini</span>
            </label>

            <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
                <i data-lucide="log-in" class="w-4 h-4"></i>
                <span wire:loading.remove wire:target="login">Masuk Sekarang</span>
                <span wire:loading wire:target="login">Memeriksa...</span>
            </x-ui.button>
        </form>

        <div class="pt-4 border-t-2 border-dashed border-black text-center space-y-2">
            <p class="text-xs font-bold">
                Belum punya akun?
                <a href="{{ route('register') }}" wire:navigate
                    class="font-black uppercase text-[#FF66B2] hover:underline">
                    Daftar Sekarang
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
