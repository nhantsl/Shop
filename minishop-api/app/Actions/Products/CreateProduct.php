<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Support\SlugGenerator;

class CreateProduct
{
    public function __construct(private SlugGenerator $slugs) {}

    public function handle(array $data): Product
    {
        $data['slug'] = $this->slugs->unique(Product::class, $data['name']);
        $data += ['is_active' => true];

        return Product::create($data);
    }
}
