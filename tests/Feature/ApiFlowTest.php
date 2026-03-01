<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\Category;

class ApiFlowTest extends TestCase
{
    use RefreshDatabase; // Resets DB for each test

    public function test_api_health_check()
    {
        // 1. Check Public Routes
        $response = $this->getJson('/api/products');
        $response->assertStatus(200);

        $response = $this->getJson('/api/categories');
        $response->assertStatus(200);
    }

    public function test_admin_flow()
    {
        // Create Admin
        $admin = User::factory()->create(['role' => 'admin']);

        // Login (optional, actingAs skips middleware)
        $this->actingAs($admin);

        // Create Category
        $response = $this->postJson('/api/categories', [
            'name' => 'Test Category'
        ]);
        $response->assertStatus(201);
        $categoryId = $response->json('id');

        // Create Product
        $response = $this->postJson('/api/products', [
            'name' => 'Test Product',
            'description' => 'Description',
            'price' => 100,
            'category_id' => $categoryId,
            'stock' => 50 // Ajout du stock
        ]);
        $response->assertStatus(201);
    }

    public function test_cart_and_order_flow()
    {
        // Setup Data
        $category = Category::create(['name' => 'cat1']);
        $product = Product::create([
            'name' => 'prod1',
            'description' => 'desc',
            'price' => 50,
            'category_id' => $category->id,
            'stock' => 10 // Ajout de stock pour valider la commande
        ]);
        $user = User::factory()->create(['role' => 'user']);

        // Authenticate User
        $this->actingAs($user);

        // Add to Cart
        $response = $this->postJson('/api/cart/add', [
            'product_id' => $product->id,
            'quantity' => 2
        ]);
        $response->assertStatus(201);

        // View Cart
        $response = $this->getJson('/api/cart');
        $response->assertStatus(200)
            ->assertJsonCount(1);

        // Checkout
        $response = $this->postJson('/api/checkout');
        $response->assertStatus(201);

        // Check Orders
        $response = $this->getJson('/api/orders');
        $response->assertStatus(200)
            ->assertJsonCount(1);
    }
}
