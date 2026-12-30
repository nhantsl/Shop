<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

$endpoints = [
    ['GET', '/api/v1/admin/products'],
    ['POST', '/api/v1/admin/products'],
    ['GET', '/api/v1/admin/products/{product}'],
    ['PUT', '/api/v1/admin/products/{product}'],
    ['DELETE', '/api/v1/admin/products/{product}'],
    ['POST', '/api/v1/admin/products/{product}/restore'],
    ['POST', '/api/v1/admin/products/{product}/stock'],
    ['GET', '/api/v1/admin/categories'],
    ['POST', '/api/v1/admin/categories'],
    ['GET', '/api/v1/admin/categories/{category}'],
    ['PUT', '/api/v1/admin/categories/{category}'],
    ['DELETE', '/api/v1/admin/categories/{category}'],
    ['GET', '/api/v1/admin/brands'],
    ['POST', '/api/v1/admin/brands'],
    ['GET', '/api/v1/admin/brands/{brand}'],
    ['PUT', '/api/v1/admin/brands/{brand}'],
    ['DELETE', '/api/v1/admin/brands/{brand}'],
    ['GET', '/api/v1/admin/orders'],
    ['GET', '/api/v1/admin/orders/{order}'],
    ['PATCH', '/api/v1/admin/orders/{order}/status'],
];

function adminUri(string $uri): string
{
    return strtr($uri, [
        '{product}' => Product::factory()->create()->id,
        '{category}' => Category::factory()->create()->id,
        '{brand}' => Brand::factory()->create()->id,
        '{order}' => Order::factory()->create()->id,
    ]);
}

it('rejects guests with 401', function (string $method, string $uri) {
    $this->json($method, adminUri($uri))->assertUnauthorized();
})->with($endpoints);

it('rejects customers with 403', function (string $method, string $uri) {
    Sanctum::actingAs(User::factory()->create());

    $this->json($method, adminUri($uri))->assertForbidden();
})->with($endpoints);
