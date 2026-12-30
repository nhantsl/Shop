<?php

namespace App\Actions\Taxonomies;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Validation\ValidationException;

class DeleteTaxonomy
{
    public function handle(Category|Brand $taxonomy): void
    {
        if ($taxonomy->products()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'taxonomy' => 'Không thể xóa vì vẫn còn sản phẩm (kể cả sản phẩm đã xóa mềm) thuộc mục này.',
            ]);
        }

        $taxonomy->delete();
    }
}
