<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_crud_products(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $create = $this->postJson('/api/products', [
            'name' => 'Wireless Mouse',
            'description' => '2.4GHz USB Mouse',
            'price' => 29.99,
            'stock' => 10,
        ]);

        $create->assertCreated();
        $productId = $create->json('data.id');

        $this->getJson('/api/products/'.$productId)->assertOk();
        $this->putJson('/api/products/'.$productId, ['price' => 24.50])->assertOk();
        $this->deleteJson('/api/products/'.$productId)->assertOk();
    }

    public function test_products_can_be_filtered_by_name_and_price_range(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Product::factory()->create(['name' => 'Gaming Keyboard', 'price' => 149.99]);
        Product::factory()->create(['name' => 'Office Keyboard', 'price' => 49.99]);

        $response = $this->getJson('/api/products?name=Keyboard&min_price=100&max_price=200');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Gaming Keyboard', $response->json('data.0.name'));
    }
}
