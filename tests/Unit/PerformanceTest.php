<?php
namespace Tests\Performance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Translation;
// use PHPUnit\Framework\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }

    public function test_export_endpoint_performance(): void
    {
        Translation::factory()->count(100000)->create();

        $start = microtime(true);
        $user = User::factory()->create();
        $token = $user->createToken('admin-token')->plainTextToken;

        //         $response = $this->getJson('/api/translations/export');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/translations/export');

         $end = microtime(true);
         $responseTime = ($end - $start) * 1000;

         $response->assertStatus(200);
         $this->assertLessThan(500, $responseTime, "Response time was {$responseTime}ms, expected < 500ms");
         $this->assertTrue(true);

    }

    public function test_export_nested_returns_expected_shape()
    {
// Create translations
        Translation::factory()->create([
            'key' => 'auth.login',
            'locale' => 'en',
            'content' => 'Login',
        ]);
        Translation::factory()->create([
            'key' => 'auth.login',
            'locale' => 'fr',
            'content' => 'Connexion',
        ]);

        // Create user and token using Sanctum
        $user = User::factory()->create();
        $token = $user->createToken('admin-token')->plainTextToken;

        // Make authenticated request
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/translations/export');

        $response->assertStatus(200);

        $json = $response->json(); // Laravel helper for JSON decoding
        $this->assertArrayHasKey('en', $json);
        $this->assertEquals('Login', $json['en']['auth.login']);
    }

}
