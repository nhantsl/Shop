<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\ProductIndexRequest as CatalogProductIndexRequest;
use Illuminate\Validation\Rule;

class ProductIndexRequest extends CatalogProductIndexRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'status' => ['nullable', Rule::in(['active', 'inactive', 'deleted'])],
        ];
    }
}
