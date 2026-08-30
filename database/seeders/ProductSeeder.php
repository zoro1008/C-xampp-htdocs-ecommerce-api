<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            ['name' => 'Wireless Mouse', 'description' => 'Ergonomic wireless mouse with adjustable DPI.', 'price' => 24.99, 'stock' => 150],
            ['name' => 'Mechanical Keyboard', 'description' => 'RGB backlit mechanical keyboard with blue switches.', 'price' => 79.99, 'stock' => 80],
            ['name' => '27" 4K Monitor', 'description' => 'Ultra HD IPS monitor with HDR support.', 'price' => 349.00, 'stock' => 40],
            ['name' => 'USB-C Hub', 'description' => '7-in-1 USB-C hub with HDMI and card reader.', 'price' => 39.50, 'stock' => 200],
            ['name' => 'Noise Cancelling Headphones', 'description' => 'Over-ear wireless headphones with active noise cancellation.', 'price' => 129.99, 'stock' => 60],
            ['name' => 'Portable SSD 1TB', 'description' => 'High-speed external SSD, USB 3.2.', 'price' => 99.00, 'stock' => 90],
            ['name' => 'Webcam 1080p', 'description' => 'Full HD webcam with built-in microphone.', 'price' => 45.00, 'stock' => 120],
            ['name' => 'Laptop Stand', 'description' => 'Adjustable aluminum laptop stand.', 'price' => 29.99, 'stock' => 175],
            ['name' => 'Smartwatch', 'description' => 'Fitness tracking smartwatch with heart rate monitor.', 'price' => 149.99, 'stock' => 55],
            ['name' => 'Bluetooth Speaker', 'description' => 'Portable waterproof Bluetooth speaker.', 'price' => 59.99, 'stock' => 100],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['slug' => Str::slug($product['name'])],
                [
                    'name' => $product['name'],
                    'description' => $product['description'],
                    'price' => $product['price'],
                    'stock' => $product['stock'],
                    'image_url' => 'https://picsum.photos/seed/'.Str::slug($product['name']).'/640/480',
                    'is_active' => true,
                ]
            );
        }

        Product::factory()->count(10)->create();
    }
}
