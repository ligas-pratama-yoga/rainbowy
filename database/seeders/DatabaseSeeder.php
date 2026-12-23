<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        /*
        |----------------------------------------------------------------------
        | 1. Akun Pengguna (Login menggunakan Nomor Telepon & Password)
        |----------------------------------------------------------------------
        */
        User::updateOrCreate(
            ['phone' => '081234567890'],
            [
                'name' => 'Ligas Pratama',
                'email' => null,
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['phone' => '081398765432'],
            [
                'name' => 'Siti Aminah',
                'email' => null,
                'password' => Hash::make('password'),
                'role' => 'cashier',
                'is_active' => true,
            ]
        );

        $customer = User::updateOrCreate(
            ['phone' => '085677889900'],
            [
                'name' => 'Budi Santoso',
                'email' => null,
                'password' => Hash::make('password'),
                'role' => 'customer',
                'is_active' => true,
            ]
        );

        /*
        |----------------------------------------------------------------------
        | 2. Produk Kue Awal rainbowy
        |----------------------------------------------------------------------
        */
        $productsData = [
            [
                'name' => 'Rainbow Roll Signature',
                'category' => 'Roll Cake',
                'price' => 45000,
                'stock' => 20,
                'badge' => 'Best Seller',
                'is_active' => true,
            ],
            [
                'name' => 'Berry Cream Roll',
                'category' => 'Roll Cake',
                'price' => 48000,
                'stock' => 15,
                'badge' => 'Rekomendasi',
                'is_active' => true,
            ],
            [
                'name' => 'Taro Milk Roll',
                'category' => 'Roll Cake',
                'price' => 46000,
                'stock' => 12,
                'badge' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Matcha Rainbow Cake',
                'category' => 'Slice Cake',
                'price' => 52000,
                'stock' => 10,
                'badge' => 'Favorit',
                'is_active' => true,
            ],
            [
                'name' => 'Vanilla Cheese Slice',
                'category' => 'Slice Cake',
                'price' => 38000,
                'stock' => 14,
                'badge' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Choco Lava Box',
                'category' => 'Dessert Box',
                'price' => 40000,
                'stock' => 18,
                'badge' => 'Best Seller',
                'is_active' => true,
            ],
        ];

        $products = collect($productsData)->mapWithKeys(function (array $data) {
            $product = Product::updateOrCreate(['name' => $data['name']], $data);

            return [$product->name => $product];
        });

        /*
        |----------------------------------------------------------------------
        | 3. Contoh Transaksi Awal (Orders & Order Items)
        |----------------------------------------------------------------------
        */
        $ordersData = [
            [
                'code' => 'RBW-1042',
                'user_id' => null, // Guest checkout
                'customer_name' => 'Nadia Putri',
                'customer_phone' => '081233445566',
                'payment_method' => null,
                'cash_received' => null,
                'change_amount' => null,
                'status' => 'Menunggu Pembayaran',
                'paid_at' => null,
                'items' => [
                    ['name' => 'Rainbow Roll Signature', 'qty' => 2],
                    ['name' => 'Berry Cream Roll', 'qty' => 1],
                ],
            ],
            [
                'code' => 'RBW-1041',
                'user_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'payment_method' => 'QRIS',
                'cash_received' => null,
                'change_amount' => null,
                'status' => 'Diproses',
                'paid_at' => now()->subMinutes(15),
                'items' => [
                    ['name' => 'Matcha Rainbow Cake', 'qty' => 1],
                ],
            ],
            [
                'code' => 'RBW-1040',
                'user_id' => null,
                'customer_name' => 'Rizky Pratama',
                'customer_phone' => '082144556677',
                'payment_method' => 'TUNAI',
                'cash_received' => 100000,
                'change_amount' => 20000,
                'status' => 'Selesai',
                'paid_at' => now()->subHour(),
                'items' => [
                    ['name' => 'Choco Lava Box', 'qty' => 2],
                ],
            ],
        ];

        foreach ($ordersData as $data) {
            $total = collect($data['items'])->sum(function ($item) use ($products) {
                return $products[$item['name']]->price * $item['qty'];
            });

            $order = Order::updateOrCreate(
                ['code' => $data['code']],
                [
                    'user_id' => $data['user_id'],
                    'customer_name' => $data['customer_name'],
                    'customer_phone' => $data['customer_phone'],
                    'payment_method' => $data['payment_method'],
                    'cash_received' => $data['cash_received'],
                    'change_amount' => $data['change_amount'],
                    'total' => $total,
                    'status' => $data['status'],
                    'paid_at' => $data['paid_at'],
                ]
            );

            $order->items()->delete();

            foreach ($data['items'] as $item) {
                $product = $products[$item['name']];
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'qty' => $item['qty'],
                    'subtotal' => $product->price * $item['qty'],
                ]);
            }
        }
    }
}
