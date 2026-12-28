<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Seeds the 10 menu items mapped to the 10 original Flutter assets/images/ files.
     * Prices are sensible initial catalog defaults and can be edited in the Admin Panel
     * or overwritten when importing Firestore products.json.
     */
    public function run(): void
    {
        $products = [
            [
                'name' => 'Caffe Latte',
                'category' => 'coffee',
                'price' => 25000,
                'description' => 'Perpaduan espresso pilihan dan susu steamed yang lembut dengan tekstur creamy seimbang.',
                'image_path' => 'assets/images/latte.png',
                'is_featured' => true,
            ],
            [
                'name' => 'Brown Sugar Latte',
                'category' => 'coffee',
                'price' => 24000,
                'description' => 'Kopi susu favorit dengan manis alami gula aren karamel yang harum dan menyegarkan.',
                'image_path' => 'assets/images/brown_sugar.png',
                'is_featured' => true,
            ],
            [
                'name' => 'Caramel Macchiato',
                'category' => 'coffee',
                'price' => 29000,
                'description' => 'Espresso berlapis susu vanilla dengan siraman saus karamel keemasan yang kaya rasa.',
                'image_path' => 'assets/images/caramel_machiatto.png',
                'is_featured' => true,
            ],
            [
                'name' => 'Ice Americano',
                'category' => 'coffee',
                'price' => 18000,
                'description' => 'Double shot espresso disajikan dingin untuk karakter kopi yang bersih, segar, dan tegas.',
                'image_path' => 'assets/images/Ice_Americano.png',
                'is_featured' => false,
            ],
            [
                'name' => 'Cappuccino',
                'category' => 'coffee',
                'price' => 26000,
                'description' => 'Keseimbangan klasik antara espresso bold, susu hangat, dan microfoam lembut.',
                'image_path' => 'assets/images/cappuccino.png',
                'is_featured' => true,
            ],
            [
                'name' => 'Hazelnut Latte',
                'category' => 'coffee',
                'price' => 28000,
                'description' => 'Latte lembut beraroma kacang hazelnut panggang dengan sentuhan manis yang hangat.',
                'image_path' => 'assets/images/hazelnut.png',
                'is_featured' => false,
            ],
            [
                'name' => 'Vanilla Latte',
                'category' => 'coffee',
                'price' => 27000,
                'description' => 'Espresso nikmat berpadu susu creamy dan ekstrak vanilla yang menenangkan.',
                'image_path' => 'assets/images/vanilla_latte.png',
                'is_featured' => false,
            ],
            [
                'name' => 'Mocha Latte',
                'category' => 'coffee',
                'price' => 30000,
                'description' => 'Kombinasi cokelat premium dan espresso pekat yang menciptakan rasa manis-pahit elegan.',
                'image_path' => 'assets/images/mocha_latte.png',
                'is_featured' => true,
            ],
            [
                'name' => 'Signature Cake Slice',
                'category' => 'pastry',
                'price' => 32000,
                'description' => 'Potongan kue lembut pendamping sempurna untuk menemani secangkir kopi favorit Anda.',
                'image_path' => 'assets/images/cake1.png',
                'is_featured' => true,
            ],
            [
                'name' => 'Chocolate Dessert Cake',
                'category' => 'pastry',
                'price' => 35000,
                'description' => 'Kue cokelat berlapis dengan tekstur lembut dan rasa cokelat yang memanjakan.',
                'image_path' => 'assets/images/cake2.png',
                'is_featured' => false,
            ],
        ];

        foreach ($products as $item) {
            $slug = Str::slug($item['name']);

            Product::withTrashed()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $item['name'],
                    'category' => $item['category'],
                    'price' => $item['price'],
                    'description' => $item['description'],
                    'image_path' => $item['image_path'],
                    'is_active' => true,
                    'is_featured' => $item['is_featured'],
                ]
            );
        }
    }
}
