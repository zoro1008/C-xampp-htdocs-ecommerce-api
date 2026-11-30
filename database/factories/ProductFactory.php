<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    /**
     * Imágenes disponibles en public/images/products.
     *
     * El factory reutiliza este catálogo en lugar de `fake()->imageUrl()`, que
     * apunta a via.placeholder.com: ese servicio dejó de funcionar y todos los
     * productos generados quedaban con la imagen rota.
     *
     * @var list<string>
     */
    private const IMAGE_SLUGS = [
        'wireless-mouse',
        'mechanical-keyboard',
        '27-4k-monitor',
        'usb-c-hub',
        'noise-cancelling-headphones',
        'portable-ssd-1tb',
        'webcam-1080p',
        'laptop-stand',
        'smartwatch',
        'bluetooth-speaker',
    ];

    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(3, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(6),
            'description' => fake()->paragraph(),
            'price' => fake()->randomFloat(2, 5, 500),
            'stock' => fake()->numberBetween(0, 200),
            'image_url' => asset('images/products/'.fake()->randomElement(self::IMAGE_SLUGS).'.jpg'),
            'is_active' => true,
        ];
    }
}
