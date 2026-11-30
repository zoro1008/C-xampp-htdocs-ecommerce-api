<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Catálogo de ejemplo.
     *
     * Son 27 productos a propósito: con 9 por página, el frontend muestra tres
     * páginas completas y la paginación se puede probar de verdad.
     *
     * Cada producto tiene su propia foto en `public/images/products/<slug>.jpg`.
     * Antes las imágenes salían de picsum.photos (fotos aleatorias, sin relación
     * con el producto) y de via.placeholder.com (servicio que dejó de existir),
     * así que ahora las sirve esta misma API. La atribución de las licencias
     * Creative Commons está en `public/images/products/CREDITS.md`.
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

            ['name' => 'Bluetooth Speaker', 'description' => 'Portable waterproof Bluetooth speaker with 12h battery.', 'price' => 59.99, 'stock' => 100],
            ['name' => 'Wireless Earbuds', 'description' => 'True wireless earbuds with charging case and touch controls.', 'price' => 69.99, 'stock' => 140],
            ['name' => 'USB Flash Drive 128GB', 'description' => 'USB 3.2 flash drive with metal casing and keyring.', 'price' => 18.50, 'stock' => 300],
            ['name' => 'Power Bank 20000mAh', 'description' => 'Fast-charging power bank with USB-C Power Delivery.', 'price' => 42.00, 'stock' => 110],
            ['name' => 'HDMI Cable 2m', 'description' => 'High-speed HDMI 2.1 cable supporting 4K at 120Hz.', 'price' => 12.99, 'stock' => 400],
            ['name' => 'Graphics Card RTX 4060', 'description' => 'Mid-range GPU with 8GB GDDR6 and ray tracing support.', 'price' => 329.00, 'stock' => 25],
            ['name' => 'Wi-Fi 6 Router', 'description' => 'Dual-band Wi-Fi 6 router with four gigabit LAN ports.', 'price' => 89.99, 'stock' => 70],
            ['name' => 'Laser Printer', 'description' => 'Monochrome laser printer with duplex printing and network support.', 'price' => 199.00, 'stock' => 30],
            ['name' => 'Condenser Microphone', 'description' => 'USB condenser microphone for streaming and podcasting.', 'price' => 74.90, 'stock' => 65],

            ['name' => 'Tablet 10"', 'description' => '10-inch tablet with stylus support and 128GB storage.', 'price' => 259.00, 'stock' => 45],
            ['name' => 'Smartphone 5G', 'description' => '5G smartphone with 6.5-inch AMOLED display and triple camera.', 'price' => 399.00, 'stock' => 50],
            ['name' => 'Laptop 14"', 'description' => 'Lightweight 14-inch laptop, 16GB RAM and 512GB SSD.', 'price' => 749.00, 'stock' => 20],
            ['name' => 'LED Desk Lamp', 'description' => 'Dimmable LED desk lamp with adjustable color temperature.', 'price' => 34.99, 'stock' => 160],
            ['name' => 'External Hard Drive 2TB', 'description' => 'Portable 2TB hard drive, USB 3.0, no external power needed.', 'price' => 79.00, 'stock' => 85],
            ['name' => 'Gaming Keypad', 'description' => 'Mechanical gaming keypad with 20 programmable keys.', 'price' => 89.99, 'stock' => 40],
            ['name' => 'Ergonomic Office Chair', 'description' => 'Mesh office chair with lumbar support and adjustable armrests.', 'price' => 219.00, 'stock' => 18],
            ['name' => 'Network Switch 8-port', 'description' => 'Unmanaged gigabit switch with eight ports and metal housing.', 'price' => 32.50, 'stock' => 95],
            ['name' => 'XL Mouse Pad', 'description' => 'Extended mouse pad with stitched edges and non-slip base.', 'price' => 21.99, 'stock' => 220],
        ];

        foreach ($products as $product) {
            $slug = Str::slug($product['name']);

            Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $product['name'],
                    'description' => $product['description'],
                    'price' => $product['price'],
                    'stock' => $product['stock'],
                    'image_url' => asset("images/products/{$slug}.jpg"),
                    'is_active' => true,
                ]
            );
        }

        // Ya no se usa `Product::factory()`: generaba nombres en latín
        // ("Voluptates incidunt qui") que no se entienden en un catálogo y
        // apuntaban a un servicio de imágenes caído.
    }
}
