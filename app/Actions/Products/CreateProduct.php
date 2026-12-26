<?php

namespace App\Actions\Products;

use App\Models\Product;
use Illuminate\Support\Str;

class CreateProduct
{
    public function handle(array $data): Product
    {
        $data['slug'] = $this->uniqueSlug($data['name']);
        $data += ['is_active' => true];

        return Product::create($data);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'san-pham';
        $slug = $base;
        $suffix = 2;

        // Có cả sản phẩm đã xóa mềm vì cột slug là unique trên toàn bảng.
        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
