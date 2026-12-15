<?php

namespace Tests\Feature\Api\V1;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TagApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_tags_endpoint_returns_paginated_active_tags(): void
    {
        $tags = Tag::factory()->count(16)->sequence(
            fn ($sequence) => [
                'name' => sprintf('Tag %02d', $sequence->index + 1),
                'slug' => sprintf('tag-%02d', $sequence->index + 1),
            ]
        )->create();

        $trashed = Tag::factory()->create(['name' => 'Zzz Arsip', 'slug' => 'zzz-arsip']);
        $trashed->delete();

        $pageOne = $this->getJson('/api/v1/tags');

        $pageOne->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta'])
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.id', $tags->first()->id);

        $pageTwo = $this->getJson('/api/v1/tags?page=2');

        $pageTwo->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('data.0.slug', 'tag-16')
            ->assertJsonMissing(['id' => $trashed->id]);
    }

    public function test_public_tags_pagination_preserves_per_page_and_uses_stable_id_tie_breaker(): void
    {
        $duplicateTags = Tag::factory()->count(6)->sequence(
            fn ($sequence) => [
                'name' => 'Sama Nama',
                'slug' => sprintf('sama-nama-%02d', $sequence->index + 1),
            ]
        )->create();

        $firstPage = $this->getJson('/api/v1/tags?per_page=5');

        $firstPage->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 6);

        $nextUrl = $firstPage->json('links.next');
        $this->assertNotNull($nextUrl);
        $this->assertStringContainsString('per_page=5', $nextUrl);

        $secondPage = $this->getJson($nextUrl);

        $secondPage->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('data.0.id', $duplicateTags->last()->id);

        $firstPageIds = collect($firstPage->json('data'))->pluck('id')->all();
        $this->assertSame($duplicateTags->take(5)->pluck('id')->all(), $firstPageIds);
    }

    public function test_admin_trash_pagination_preserves_trash_filter_across_pages(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        Tag::factory()->count(3)->sequence(
            fn ($sequence) => [
                'name' => 'Sama Nama',
                'slug' => sprintf('aktif-sama-%02d', $sequence->index + 1),
            ]
        )->create();

        $trashedTags = Tag::factory()->count(17)->sequence(
            fn ($sequence) => [
                'name' => 'Sama Nama',
                'slug' => sprintf('trash-sama-%02d', $sequence->index + 1),
            ]
        )->create();

        $trashedTags->each->delete();

        $firstPage = $this->getJson('/api/v1/admin/tags?trash=1');

        $firstPage->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 17);

        $nextUrl = $firstPage->json('links.next');
        $this->assertNotNull($nextUrl);
        $this->assertStringContainsString('trash=1', $nextUrl);

        $secondPage = $this->getJson($nextUrl);

        $secondPage->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 17);

        $secondPageIds = collect($secondPage->json('data'))->pluck('id')->all();
        $this->assertSame($trashedTags->slice(15)->pluck('id')->values()->all(), $secondPageIds);
    }

    public function test_unauthenticated_author_and_inactive_users_are_rejected_on_admin_tag_routes(): void
    {
        $tag = Tag::factory()->create();

        $this->getJson('/api/v1/admin/tags')->assertUnauthorized();
        $this->postJson('/api/v1/admin/tags', ['name' => 'Laravel', 'slug' => 'laravel'])->assertUnauthorized();
        $this->getJson("/api/v1/admin/tags/{$tag->id}")->assertUnauthorized();
        $this->putJson("/api/v1/admin/tags/{$tag->id}", ['name' => 'Laravel', 'slug' => 'laravel'])->assertUnauthorized();
        $this->deleteJson("/api/v1/admin/tags/{$tag->id}")->assertUnauthorized();
        $this->postJson("/api/v1/admin/tags/{$tag->id}/restore")->assertUnauthorized();

        $author = User::factory()->author()->create();
        Sanctum::actingAs($author);

        $this->getJson('/api/v1/admin/tags')->assertForbidden();
        $this->postJson('/api/v1/admin/tags', ['name' => 'Laravel', 'slug' => 'laravel'])->assertForbidden();
        $this->getJson("/api/v1/admin/tags/{$tag->id}")->assertForbidden();
        $this->putJson("/api/v1/admin/tags/{$tag->id}", ['name' => 'Laravel', 'slug' => 'laravel'])->assertForbidden();
        $this->deleteJson("/api/v1/admin/tags/{$tag->id}")->assertForbidden();
        $this->postJson("/api/v1/admin/tags/{$tag->id}/restore")->assertForbidden();

        $inactiveEditor = User::factory()->editor()->inactive()->create();
        Sanctum::actingAs($inactiveEditor);

        $this->getJson('/api/v1/admin/tags')->assertForbidden();
        $this->postJson('/api/v1/admin/tags', ['name' => 'Laravel', 'slug' => 'laravel'])->assertForbidden();
    }

    public function test_admin_and_editor_can_crud_soft_delete_list_trash_and_restore_tags(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $createResponse = $this->postJson('/api/v1/admin/tags', [
            'name' => 'Laravel',
            'slug' => 'laravel',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'Laravel')
            ->assertJsonPath('data.slug', 'laravel');

        $tagId = $createResponse->json('data.id');

        $this->getJson("/api/v1/admin/tags/{$tagId}")
            ->assertOk()
            ->assertJsonPath('data.slug', 'laravel');

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/admin/tags/{$tagId}", [
            'name' => 'Laravel Framework',
            'slug' => 'laravel-framework',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Laravel Framework')
            ->assertJsonPath('data.slug', 'laravel-framework');

        $this->deleteJson("/api/v1/admin/tags/{$tagId}")
            ->assertNoContent();

        $this->assertSoftDeleted('tags', ['id' => $tagId]);

        $this->getJson('/api/v1/admin/tags')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/admin/tags?trash=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $tagId);

        $this->postJson("/api/v1/admin/tags/{$tagId}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $tagId)
            ->assertJsonPath('data.deleted_at', null);

        $this->assertDatabaseHas('tags', [
            'id' => $tagId,
            'deleted_at' => null,
        ]);
    }

    public function test_tag_validation_enforces_slug_format_and_uniqueness_including_trash(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $this->postJson('/api/v1/admin/tags', [
            'name' => '',
            'slug' => 'Invalid Tag!',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'slug']);

        $active = Tag::factory()->create(['name' => 'Aktif', 'slug' => 'aktif']);
        $trashed = Tag::factory()->create(['name' => 'Terhapus', 'slug' => 'terhapus']);
        $trashed->delete();

        $this->postJson('/api/v1/admin/tags', [
            'name' => 'Duplikat Aktif',
            'slug' => 'aktif',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);

        $this->postJson('/api/v1/admin/tags', [
            'name' => 'Duplikat Trash',
            'slug' => 'terhapus',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);

        $this->putJson("/api/v1/admin/tags/{$active->id}", [
            'name' => 'Aktif Diubah',
            'slug' => 'aktif',
        ])->assertOk();

        $this->putJson("/api/v1/admin/tags/{$active->id}", [
            'name' => 'Aktif Bentrok',
            'slug' => 'terhapus',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_missing_or_trashed_tag_returns_404_and_post_relation_persists_across_soft_delete_and_restore(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $this->getJson('/api/v1/admin/tags/999999')->assertNotFound();
        $this->putJson('/api/v1/admin/tags/999999', [])->assertNotFound();
        $this->putJson('/api/v1/admin/tags/999999', ['name' => '', 'slug' => 'Invalid Slug!'])->assertNotFound();
        $this->deleteJson('/api/v1/admin/tags/999999')->assertNotFound();
        $this->postJson('/api/v1/admin/tags/999999/restore')->assertNotFound();

        $tag = Tag::factory()->create(['name' => 'Tutorial', 'slug' => 'tutorial']);
        $post = Post::factory()->create();
        $post->tags()->attach($tag->id);

        $this->deleteJson("/api/v1/admin/tags/{$tag->id}")->assertNoContent();

        $this->getJson("/api/v1/admin/tags/{$tag->id}")->assertNotFound();
        $this->putJson("/api/v1/admin/tags/{$tag->id}", [])->assertNotFound();
        $this->getJson('/api/v1/tags')->assertOk()->assertJsonCount(0, 'data');

        $this->assertDatabaseHas('post_tag', [
            'post_id' => $post->id,
            'tag_id' => $tag->id,
        ]);
        $this->assertCount(0, $post->fresh('tags')->tags);

        $this->postJson("/api/v1/admin/tags/{$tag->id}/restore")->assertOk();

        $this->assertTrue($post->fresh('tags')->tags->contains($tag));
        $this->getJson('/api/v1/tags')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_concurrent_slug_conflict_during_store_and_update_returns_422(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $insertedConflict = false;
        Tag::creating(function (Tag $tag) use (&$insertedConflict): void {
            if (! $insertedConflict && $tag->slug === 'konflik-tag') {
                $insertedConflict = true;
                DB::table('tags')->insert([
                    'name' => 'Pemenang Race',
                    'slug' => 'konflik-tag',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $this->postJson('/api/v1/admin/tags', [
            'name' => 'Kalah Race',
            'slug' => 'konflik-tag',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);

        $existing = Tag::factory()->create(['name' => 'Awal', 'slug' => 'awal']);

        $updatedConflict = false;
        Tag::updating(function (Tag $tag) use (&$updatedConflict): void {
            if (! $updatedConflict && $tag->slug === 'konflik-update-tag') {
                $updatedConflict = true;
                DB::table('tags')->insert([
                    'name' => 'Pemenang Update',
                    'slug' => 'konflik-update-tag',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $this->putJson("/api/v1/admin/tags/{$existing->id}", [
            'name' => 'Kalah Update',
            'slug' => 'konflik-update-tag',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }
}
