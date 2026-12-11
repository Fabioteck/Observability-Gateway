<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Domain\Gateway\Models\Domain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_domains_page(): void
    {
        $response = $this->get('/domains');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_users_can_view_domains_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/domains');

        $response->assertStatus(200);
        $response->assertViewIs('domains.index');
        $response->assertViewHas('folders');
        $response->assertViewHas('domains');
    }

    public function test_authenticated_users_can_store_domain(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/domains', [
            'slug' => 'test-app',
            'name' => 'Test Application',
            'folder_path' => 'html',
            'redirect_url' => 'https://example.com',
            'is_active' => true,
        ]);

        $response->assertRedirect(route('domains.index'));
        $this->assertDatabaseHas('domains', [
            'slug' => 'test-app',
            'name' => 'Test Application',
            'folder_path' => 'html',
            'redirect_url' => 'https://example.com',
            'is_active' => true,
        ]);
    }

    public function test_authenticated_users_can_delete_domain(): void
    {
        $user = User::factory()->create();
        $domain = Domain::create([
            'slug' => 'to-delete',
            'name' => 'Delete Me',
            'folder_path' => 'html',
            'redirect_url' => 'https://example.com',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->delete("/domains/{$domain->id}");

        $response->assertRedirect(route('domains.index'));
        $this->assertDatabaseMissing('domains', [
            'id' => $domain->id,
        ]);
    }
}
