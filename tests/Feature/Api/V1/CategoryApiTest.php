<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_categories_endpoint_returns_only_active_categories(): void
    {
        $active = Category::factory()->create(['name' => 'Berita', 'slug' => 'berita']);
        $trashed = Category::factory()->create(['name' => 'Arsip', 'slug' => 'arsip']);
        $trashed->delete();

        $response = $this->getJson('/api/v1/categories');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonPath('data.0.slug', 'berita');
    }

    public function test_unauthenticated_author_and_inactive_users_are_rejected_on_admin_category_routes(): void
    {
        $category = Category::factory()->create();

        $this->getJson('/api/v1/admin/categories')->assertUnauthorized();
        $this->postJson('/api/v1/admin/categories', ['name' => 'Tech', 'slug' => 'tech'])->assertUnauthorized();
        $this->getJson("/api/v1/admin/categories/{$category->id}")->assertUnauthorized();
        $this->putJson("/api/v1/admin/categories/{$category->id}", ['name' => 'Tech', 'slug' => 'tech'])->assertUnauthorized();
        $this->deleteJson("/api/v1/admin/categories/{$category->id}")->assertUnauthorized();
        $this->postJson("/api/v1/admin/categories/{$category->id}/restore")->assertUnauthorized();

        $author = User::factory()->author()->create();
        Sanctum::actingAs($author);

        $this->getJson('/api/v1/admin/categories')->assertForbidden();
        $this->postJson('/api/v1/admin/categories', ['name' => 'Tech', 'slug' => 'tech'])->assertForbidden();
        $this->getJson("/api/v1/admin/categories/{$category->id}")->assertForbidden();
        $this->putJson("/api/v1/admin/categories/{$category->id}", ['name' => 'Tech', 'slug' => 'tech'])->assertForbidden();
        $this->deleteJson("/api/v1/admin/categories/{$category->id}")->assertForbidden();
        $this->postJson("/api/v1/admin/categories/{$category->id}/restore")->assertForbidden();

        $inactiveEditor = User::factory()->editor()->inactive()->create();
        Sanctum::actingAs($inactiveEditor);

        $this->getJson('/api/v1/admin/categories')->assertForbidden();
        $this->postJson('/api/v1/admin/categories', ['name' => 'Tech', 'slug' => 'tech'])->assertForbidden();
    }

    public function test_admin_and_editor_can_crud_soft_delete_list_trash_and_restore_categories(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $createResponse = $this->postJson('/api/v1/admin/categories', [
            'name' => 'Teknologi',
            'slug' => 'teknologi',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'Teknologi')
            ->assertJsonPath('data.slug', 'teknologi');

        $categoryId = $createResponse->json('data.id');

        $this->getJson("/api/v1/admin/categories/{$categoryId}")
            ->assertOk()
            ->assertJsonPath('data.slug', 'teknologi');

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/admin/categories/{$categoryId}", [
            'name' => 'Teknologi Informasi',
            'slug' => 'teknologi-informasi',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Teknologi Informasi')
            ->assertJsonPath('data.slug', 'teknologi-informasi');

        $this->deleteJson("/api/v1/admin/categories/{$categoryId}")
            ->assertNoContent();

        $this->assertSoftDeleted('categories', ['id' => $categoryId]);

        $this->getJson('/api/v1/admin/categories')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/admin/categories?trash=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $categoryId);

        $this->postJson("/api/v1/admin/categories/{$categoryId}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $categoryId)
            ->assertJsonPath('data.deleted_at', null);

        $this->assertDatabaseHas('categories', [
            'id' => $categoryId,
            'deleted_at' => null,
        ]);
    }

    public function test_category_validation_enforces_slug_format_and_uniqueness_including_trash(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $this->postJson('/api/v1/admin/categories', [
            'name' => '',
            'slug' => 'Invalid Slug!',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'slug']);

        $active = Category::factory()->create(['name' => 'Aktif', 'slug' => 'aktif']);
        $trashed = Category::factory()->create(['name' => 'Terhapus', 'slug' => 'terhapus']);
        $trashed->delete();

        $this->postJson('/api/v1/admin/categories', [
            'name' => 'Duplikat Aktif',
            'slug' => 'aktif',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);

        $this->postJson('/api/v1/admin/categories', [
            'name' => 'Duplikat Trash',
            'slug' => 'terhapus',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);

        $this->putJson("/api/v1/admin/categories/{$active->id}", [
            'name' => 'Aktif Diubah',
            'slug' => 'aktif',
        ])->assertOk();

        $this->putJson("/api/v1/admin/categories/{$active->id}", [
            'name' => 'Aktif Bentrok',
            'slug' => 'terhapus',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_missing_or_trashed_category_returns_404_and_post_relation_persists_across_soft_delete_and_restore(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $this->getJson('/api/v1/admin/categories/999999')->assertNotFound();
        $this->putJson('/api/v1/admin/categories/999999', ['name' => 'X', 'slug' => 'x'])->assertNotFound();
        $this->deleteJson('/api/v1/admin/categories/999999')->assertNotFound();
        $this->postJson('/api/v1/admin/categories/999999/restore')->assertNotFound();

        $category = Category::factory()->create(['name' => 'Panduan', 'slug' => 'panduan']);
        $post = Post::factory()->for($category, 'category')->create();

        $this->deleteJson("/api/v1/admin/categories/{$category->id}")->assertNoContent();

        $this->getJson("/api/v1/admin/categories/{$category->id}")->assertNotFound();
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(0, 'data');

        $this->assertSame($category->id, $post->fresh()->category_id);

        $this->postJson("/api/v1/admin/categories/{$category->id}/restore")->assertOk();

        $this->assertTrue($post->fresh('category')->category->is($category));
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(1, 'data');
    }
}
