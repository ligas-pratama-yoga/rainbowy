<?php

    use App\Models\Product;
    use Illuminate\Support\Facades\Storage;
    use Livewire\Attributes\Computed;
    use Livewire\Attributes\Layout;
    use Livewire\Attributes\Validate;
    use Livewire\Component;
    use Livewire\WithFileUploads;

    new #[Layout('layouts::admin')] class extends Component {
        use WithFileUploads;

        /** @var string $search */
        public string $search = '';
        /** @var string $categoryFilter */
        public string $categoryFilter = 'Semua';

        /** @var int|null $editingId */
        public ?int $editingId = null;

        #[Validate('required|string|max:120')]
        /** @var string $name */
        public string $name = '';

        #[Validate('required|in:Roll Cake,Slice Cake,Dessert Box')]
        /** @var string $category */
        public string $category = 'Roll Cake';

        #[Validate('required|integer|min:1000')]
        /** @var int|string $price */
        public int|string $price = 0;

        #[Validate('required|integer|min:0')]
        /** @var int|string $stock */
        public int|string $stock = 0;

        /** @var null|string $badge */
        public ?string $badge = null;

        #[Validate('nullable|image|max:2048')] // Maks 2MB (jpg, png, webp, dll)
        /** @var string|null $image */
        public $image = null;

        /** @var string|null $existingImage */
        public ?string $existingImage = null;

        public function openCreate(): void
        {
            $this->resetErrorBag();
            $this->reset(['editingId', 'name', 'price', 'stock', 'badge', 'image', 'existingImage']);
            $this->category = 'Roll Cake';
            $this->dispatch('open-modal', name: 'product-modal');
        }

        public function openEdit(int $id): void
        {
            $product = Product::find($id);
            if (! $product) {
                return;
            }

            $this->resetErrorBag();
            $this->reset('image');
            $this->editingId = $product->id;
            $this->name = $product->name;
            $this->category = $product->category;
            $this->price = $product->price;
            $this->stock = $product->stock;
            $this->badge = $product->badge;
            $this->existingImage = $product->image;
            $this->dispatch('open-modal', name: 'product-modal');
        }

        public function removeImage(): void
        {
            $this->image = null;
            $this->existingImage = null;
        }

        public function save(): void
        {
            $this->validate();

            $imagePath = $this->existingImage;

            if ($this->image) {
                // Hapus file gambar lama jika sedang edit dan ada gambar sebelumnya
                if ($this->editingId) {
                    $oldImage = Product::whereKey($this->editingId)->value('image');
                    if ($oldImage && Storage::disk('public')->exists($oldImage)) {
                        Storage::disk('public')->delete($oldImage);
                    }
                }

                $imagePath = $this->image->store('products', 'public');
            } elseif ($this->editingId && $this->existingImage === null) {
                // Jika user menekan tombol hapus gambar saat edit
                $oldImage = Product::whereKey($this->editingId)->value('image');
                if ($oldImage && Storage::disk('public')->exists($oldImage)) {
                    Storage::disk('public')->delete($oldImage);
                }
                $imagePath = null;
            }

            $payload = [
                'name' => $this->name,
                'category' => $this->category,
                'price' => (int) $this->price,
                'stock' => (int) $this->stock,
                'badge' => $this->badge ?: null,
                'image' => $imagePath,
                'is_active' => true,
            ];

            if ($this->editingId) {
                Product::whereKey($this->editingId)->update($payload);
                $this->dispatch('toast', message: 'Produk berhasil diperbarui!');
            } else {
                Product::create($payload);
                $this->dispatch('toast', message: 'Produk baru berhasil ditambahkan!');
            }

            $this->dispatch('close-modal', name: 'product-modal');
            $this->reset(['editingId', 'name', 'price', 'stock', 'badge', 'image', 'existingImage']);
        }

        public function delete(int $id): void
        {
            $product = Product::find($id);
            if (! $product) {
                return;
            }

            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }

            $product->delete();
            $this->dispatch('toast', message: 'Produk dihapus dari database.');
        }

        #[Computed]
        public function filteredProducts()
        {
            $q = trim($this->search);

            return Product::query()
                ->when($this->categoryFilter !== 'Semua', fn ($query) => $query->where('category', $this->categoryFilter))
                ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
                ->latest()
                ->get();
        }
    };
?>

<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h2 class="text-2xl font-black uppercase">Kelola Produk</h2>
        <x-ui.button variant="primary" wire:click="openCreate">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Produk
        </x-ui.button>
    </div>

    <x-ui.card class="!p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="w-full md:w-72">
            <x-ui.input wire:model.live="search" placeholder="Cari nama kue..." />
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach (['Semua', 'Roll Cake', 'Slice Cake', 'Dessert Box'] as $cat)
            <button type="button" wire:click="$set('categoryFilter', '{{ $cat }}')"
                class="px-3 py-1.5 text-xs font-black uppercase border-2 border-black cursor-pointer {{ $categoryFilter === $cat ? 'bg-black text-white' : 'bg-[#FFFBEB] shadow-[2px_2px_0px_0px_#000]' }}">
                {{ $cat }}
            </button>
            @endforeach
        </div>
    </x-ui.card>

    <div class="overflow-x-auto border-2 border-black shadow-[5px_5px_0px_0px_#000] bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-[#FACC15] border-b-2 border-black font-black uppercase text-xs">
                <tr>
                    <th class="p-3 w-16">Foto</th>
                    <th class="p-3">Nama Kue</th>
                    <th class="p-3">Kategori</th>
                    <th class="p-3">Harga</th>
                    <th class="p-3">Stok</th>
                    <th class="p-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y-2 divide-black font-bold">
                @forelse ($this->filteredProducts as $product)
                <tr wire:key="product-{{ $product->id }}" class="hover:bg-[#FFFBEB]">
                    <td class="p-3">
                        @if ($product->image)
                        <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}"
                            class="w-12 h-12 object-cover border-2 border-black shadow-[2px_2px_0px_0px_#000]" />
                        @else
                        <div class="w-12 h-12 bg-[#FFE4EC] border-2 border-black flex items-center justify-center">
                            <i data-lucide="image" class="w-5 h-5 text-neutral-500"></i>
                        </div>
                        @endif
                    </td>
                    <td class="p-3 font-black">
                        {{ $product->name }}
                        @if ($product->badge)
                        <x-ui.badge color="pink" class="ml-1">{{ $product->badge }}</x-ui.badge>
                        @endif
                    </td>
                    <td class="p-3"><x-ui.badge color="blue">{{ $product->category }}</x-ui.badge></td>
                    <td class="p-3">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                    <td class="p-3">{{ $product->stock }} pcs</td>
                    <td class="p-3 text-right space-x-1 whitespace-nowrap">
                        <x-ui.button size="sm" variant="warning" wire:click="openEdit({{ $product->id }})">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        </x-ui.button>
                        <x-ui.button size="sm" variant="danger" wire:click="delete({{ $product->id }})"
                            wire:confirm="Yakin ingin menghapus produk ini?">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </x-ui.button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="p-6 text-center text-neutral-500">Produk tidak ditemukan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-ui.modal name="product-modal" :title="$editingId ? 'Edit Produk' : 'Tambah Produk Baru'">
        <form wire:submit="save" class="space-y-4">
            {{-- Upload & Preview Gambar Produk --}}
            <div class="space-y-2">
                <label class="block text-xs font-black uppercase">Foto Produk (Opsional, Maks 2MB)</label>

                <div class="flex items-start gap-3">
                    <div
                        class="relative w-24 h-24 shrink-0 bg-[#FFFBEB] border-2 border-dashed border-black flex items-center justify-center overflow-hidden">
                        @if ($image)
                        <img src="{{ $image->temporaryUrl() }}" alt="Preview" class="w-full h-full object-cover" />
                        @elseif ($existingImage)
                        <img src="{{ asset('storage/' . $existingImage) }}" alt="Preview"
                            class="w-full h-full object-cover" />
                        @else
                        <i data-lucide="image-plus" class="w-7 h-7 text-neutral-400"></i>
                        @endif

                        <div wire:loading wire:target="image"
                            class="absolute inset-0 bg-black/60 text-white text-[10px] font-black flex items-center justify-center uppercase">
                            Upload...
                        </div>
                    </div>

                    <div class="flex-1 space-y-2">
                        <input type="file" wire:model="image" accept="image/*"
                            class="block w-full text-xs font-bold file:mr-2 file:py-1.5 file:px-3 file:border-2 file:border-black file:bg-[#FACC15] file:font-black file:uppercase file:cursor-pointer hover:file:bg-[#EAB308]" />

                        @if ($image || $existingImage)
                        <button type="button" wire:click="removeImage"
                            class="text-xs font-black text-[#EF4444] uppercase hover:underline cursor-pointer">
                            Hapus Foto
                        </button>
                        @endif

                        @error('image')
                        <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="space-y-1">
                <x-ui.input label="Nama Produk" wire:model="name" required />
                @error('name') <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label class="block text-xs font-black uppercase">Kategori</label>
                    <select wire:model="category"
                        class="w-full px-3 py-2 bg-white border-2 border-black font-bold text-sm">
                        <option value="Roll Cake">Roll Cake</option>
                        <option value="Slice Cake">Slice Cake</option>
                        <option value="Dessert Box">Dessert Box</option>
                    </select>
                    @error('category') <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label class="block text-xs font-black uppercase">Badge (Opsional)</label>
                    <input type="text" wire:model="badge" placeholder="Best Seller"
                        class="w-full px-3 py-2 bg-white border-2 border-black font-bold text-sm" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1">
                    <x-ui.input label="Harga (Rp)" type="number" wire:model="price" required />
                    @error('price') <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1">
                    <x-ui.input label="Stok" type="number" wire:model="stock" required />
                    @error('stock') <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p> @enderror
                </div>
            </div>

            <x-ui.button type="submit" variant="success" class="w-full">
                {{ $editingId ? 'Simpan Perubahan' : 'Tambah Produk' }}
            </x-ui.button>
        </form>
    </x-ui.modal>
</div>
