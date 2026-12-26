<?php

use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

$endpoints = [
    ['GET', '/api/v1/admin/products'],
    ['POST', '/api/v1/admin/products'],
    ['GET', '/api/v1/admin/products/{id}'],
    ['PUT', '/api/v1/admin/products/{id}'],
    ['DELETE', '/api/v1/admin/products/{id}'],
    ['POST', '/api/v1/admin/products/{id}/restore'],
    ['POST', '/api/v1/admin/products/{id}/stock'],
];

it('rejects guests with 401', function (string $method, string $uri) {
    $product = Product::factory()->create();

    $this->json($method, str_replace('{id}', $product->id, $uri))->assertUnauthorized();
})->with($endpoints);

it('rejects customers with 403', function (string $method, string $uri) {
    $product = Product::factory()->create();
    Sanctum::actingAs(User::factory()->create());

    $this->json($method, str_replace('{id}', $product->id, $uri))->assertForbidden();
})->with($endpoints);
