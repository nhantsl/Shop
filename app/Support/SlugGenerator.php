<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SlugGenerator
{
    /** @param class-string<Model> $model */
    public function unique(string $model, string $name): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $suffix = 2;

        // Tính cả bản ghi đã xóa mềm vì cột slug là unique trên toàn bảng.
        $softDeletes = in_array(SoftDeletes::class, class_uses_recursive($model), true);

        while (($softDeletes ? $model::withTrashed() : $model::query())->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
