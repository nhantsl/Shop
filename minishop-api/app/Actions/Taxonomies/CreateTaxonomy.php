<?php

namespace App\Actions\Taxonomies;

use App\Models\Brand;
use App\Models\Category;
use App\Support\SlugGenerator;

class CreateTaxonomy
{
    public function __construct(private SlugGenerator $slugs) {}

    /** @param class-string<Category|Brand> $model */
    public function handle(string $model, string $name): Category|Brand
    {
        return $model::create([
            'name' => $name,
            'slug' => $this->slugs->unique($model, $name),
        ]);
    }
}
