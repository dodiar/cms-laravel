<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_and_inactive_users_are_rejected_on_post_routes(): void
    {
        $post = Post::factory()->create();

        $this->getJson('/api/v1/admin/posts')->assertUnauthorized();
        $this->postJson('/api/v1/admin/posts', [])->assertUnauthorized();
        $this->getJson("/api/v1/admin/posts/{$post->id}")->assertUnauthorized();
        $this->putJson("/api/v1/admin/posts/{$post->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/v1/admin/posts/{$post->id}")->assertUnauthorized();
        $this->postJson("/api/v1/admin/posts/{$post->id}/restore")->assertUnauthorized();

        $inactiveEditor = User::factory()->editor()->inactive()->create();
        Sanctum::actingAs($inactiveEditor);

        $this->getJson('/api/v1/admin/posts')->assertForbidden();
        $this->postJson('/api/v1/admin/posts', ['title' => 'T', 'slug' => 't'])->assertForbidden();
        $this->getJson("/api/v1/admin/posts/{$post->id}")->assertForbidden();
        $this->putJson("/api/v1/admin/posts/{$post->id}", ['title' => 'T', 'slug' => 't'])->assertForbidden();
        $this->deleteJson("/api/v1/admin/posts/{$post->id}")->assertForbidden();
        $this->postJson("/api/v1/admin/posts/{$post->id}/restore")->assertForbidden();
    }

    public function test_author_can_only_access_and_manage_own_posts_while_editor_and_admin_can_manage_all(): void
    {
        $author = User::factory()->author()->create();
        $otherAuthor = User::factory()->author()->create();
        $editor = User::factory()->editor()->create();
        $admin = User::factory()->admin()->create();

        $ownPost = Post::factory()->for($author, 'author')->create(['cover_media_id' => null]);
        $otherPost = Post::factory()->for($otherAuthor, 'author')->create(['cover_media_id' => null]);

        Sanctum::actingAs($author);

        $this->getJson('/api/v1/admin/posts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownPost->id);

        $this->getJson("/api/v1/admin/posts/{$ownPost->id}")->assertOk();
        $this->getJson("/api/v1/admin/posts/{$otherPost->id}")->assertForbidden();
        $this->putJson("/api/v1/admin/posts/{$otherPost->id}", [])->assertForbidden();
        $this->deleteJson("/api/v1/admin/posts/{$otherPost->id}")->assertForbidden();

        $ownPost->delete();
        $otherPost->delete();

        $this->getJson('/api/v1/admin/posts?trash=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownPost->id);

        $this->postJson("/api/v1/admin/posts/{$otherPost->id}/restore")->assertForbidden();

        $ownPost->restore();

        Sanctum::actingAs($editor);

        $this->postJson("/api/v1/admin/posts/{$otherPost->id}/restore")->assertOk();
        $this->getJson('/api/v1/admin/posts')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        Sanctum::actingAs($admin);

        $this->getJson("/api/v1/admin/posts/{$otherPost->id}")->assertOk();
        $this->deleteJson("/api/v1/admin/posts/{$otherPost->id}")->assertNoContent();
    }

    public function test_create_and_update_draft_post_enforce_server_fields_and_allow_empty_body(): void
    {
        $author = User::factory()->author()->create();
        $otherUser = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $media = Media::factory()->for($author, 'uploader')->create();
        $tags = Tag::factory()->count(2)->create();

        Sanctum::actingAs($author);

        $createResponse = $this->postJson('/api/v1/admin/posts', [
            'title' => 'Artikel Draft Baru',
            'slug' => 'artikel-draft-baru',
            'excerpt' => null,
            'body' => null,
            'category_id' => $category->id,
            'cover_media_id' => $media->id,
            'tag_ids' => $tags->pluck('id')->all(),
            'author_id' => $otherUser->id,
            'status' => 'published',
            'published_at' => '2026-01-01T00:00:00Z',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.author_id', $author->id)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.published_at', null)
            ->assertJsonPath('data.body', null)
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.cover_media.id', $media->id)
            ->assertJsonCount(2, 'data.tags');

        $postId = $createResponse->json('data.id');

        $updateResponse = $this->putJson("/api/v1/admin/posts/{$postId}", [
            'title' => 'Artikel Draft Diperbarui',
            'slug' => 'artikel-draft-diperbarui',
            'excerpt' => 'Ringkasan singkat',
            'body' => '<p>Isi artikel</p>',
            'category_id' => $category->id,
            'cover_media_id' => null,
            'tag_ids' => [$tags->first()->id],
            'author_id' => $otherUser->id,
            'status' => 'published',
            'published_at' => '2026-01-01T00:00:00Z',
        ]);

        $updateResponse->assertOk()
            ->assertJsonPath('data.author_id', $author->id)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.published_at', null)
            ->assertJsonPath('data.title', 'Artikel Draft Diperbarui')
            ->assertJsonPath('data.cover_media_id', null)
            ->assertJsonCount(1, 'data.tags');
    }

    public function test_post_validation_rejects_invalid_slug_trashed_slug_and_trashed_relations(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $trashedPost = Post::factory()->create(['slug' => 'sudah-di-trash']);
        $trashedPost->delete();

        $trashedCategory = Category::factory()->create();
        $trashedCategory->delete();

        $trashedMedia = Media::factory()->create();
        $trashedMedia->delete();

        $trashedTag = Tag::factory()->create();
        $trashedTag->delete();

        $this->postJson('/api/v1/admin/posts', [
            'title' => '',
            'slug' => 'Invalid Slug!',
            'category_id' => $trashedCategory->id,
            'cover_media_id' => $trashedMedia->id,
            'tag_ids' => [$trashedTag->id],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'title',
                'slug',
                'category_id',
                'cover_media_id',
                'tag_ids.0',
            ]);

        $this->postJson('/api/v1/admin/posts', [
            'title' => 'Slug Bentrok Trash',
            'slug' => 'sudah-di-trash',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);

        $this->putJson('/api/v1/admin/posts/999999', [])->assertNotFound();
        $this->putJson("/api/v1/admin/posts/{$trashedPost->id}", [])->assertNotFound();
    }

    public function test_author_cannot_attach_other_users_media_and_published_post_requires_body(): void
    {
        $author = User::factory()->author()->create();
        $otherUser = User::factory()->editor()->create();

        $otherMedia = Media::factory()->for($otherUser, 'uploader')->create();
        $ownMedia = Media::factory()->for($author, 'uploader')->create();

        Sanctum::actingAs($author);

        $this->postJson('/api/v1/admin/posts', [
            'title' => 'Coba IDOR Media',
            'slug' => 'coba-idor-media',
            'cover_media_id' => $otherMedia->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cover_media_id']);

        $publishedPostWithEditorMedia = Post::factory()->published()->for($author, 'author')->create([
            'cover_media_id' => $otherMedia->id,
            'body' => 'Konten awal terbit',
        ]);

        $this->putJson("/api/v1/admin/posts/{$publishedPostWithEditorMedia->id}", [
            'title' => 'Update Tanpa Body',
            'slug' => 'update-tanpa-body',
            'body' => null,
            'cover_media_id' => $otherMedia->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);

        $this->putJson("/api/v1/admin/posts/{$publishedPostWithEditorMedia->id}", [
            'title' => 'Update Body Spasi',
            'slug' => 'update-body-spasi',
            'body' => '   ',
            'cover_media_id' => $ownMedia->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);

        $this->putJson("/api/v1/admin/posts/{$publishedPostWithEditorMedia->id}", [
            'title' => 'Update Valid Tetap Pakai Cover Lama',
            'slug' => 'update-valid-cover-lama',
            'body' => 'Konten diperbarui',
            'cover_media_id' => $otherMedia->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.cover_media_id', $otherMedia->id);
    }

    public function test_concurrent_slug_conflict_returns_422(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $insertedConflict = false;
        Post::creating(function (Post $post) use (&$insertedConflict, $editor): void {
            if (! $insertedConflict && $post->slug === 'konflik-post') {
                $insertedConflict = true;
                DB::table('posts')->insert([
                    'author_id' => $editor->id,
                    'title' => 'Pemenang Race',
                    'slug' => 'konflik-post',
                    'status' => ContentStatus::Draft->value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $this->postJson('/api/v1/admin/posts', [
            'title' => 'Kalah Race',
            'slug' => 'konflik-post',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);

        $existing = Post::factory()->for($editor, 'author')->create([
            'slug' => 'post-awal',
            'cover_media_id' => null,
        ]);

        $updatedConflict = false;
        Post::updating(function (Post $post) use (&$updatedConflict, $editor): void {
            if (! $updatedConflict && $post->slug === 'konflik-update-post') {
                $updatedConflict = true;
                DB::table('posts')->insert([
                    'author_id' => $editor->id,
                    'title' => 'Pemenang Update',
                    'slug' => 'konflik-update-post',
                    'status' => ContentStatus::Draft->value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $this->putJson("/api/v1/admin/posts/{$existing->id}", [
            'title' => 'Kalah Update',
            'slug' => 'konflik-update-post',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_search_status_pagination_trash_and_restore_preserve_relations(): void
    {
        $editor = User::factory()->editor()->create();
        $category = Category::factory()->create();
        $media = Media::factory()->for($editor, 'uploader')->create();
        $tag = Tag::factory()->create();

        Sanctum::actingAs($editor);

        $draftMatch = Post::factory()->draft()->for($editor, 'author')->create([
            'title' => 'Panduan Laravel CMS',
            'slug' => 'panduan-laravel-cms',
            'category_id' => $category->id,
            'cover_media_id' => $media->id,
        ]);
        $draftMatch->tags()->attach($tag->id);

        $publishedOther = Post::factory()->published()->for($editor, 'author')->create([
            'title' => 'Rilis Produk',
            'slug' => 'rilis-produk',
            'category_id' => null,
            'cover_media_id' => null,
        ]);

        $trashedPosts = Post::factory()->count(3)->for($editor, 'author')->create([
            'category_id' => null,
            'cover_media_id' => null,
        ]);
        $trashedPosts->each->delete();

        $this->getJson('/api/v1/admin/posts?search=Laravel&status=draft')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $draftMatch->id);

        $this->getJson('/api/v1/admin/posts?search[]=laravel')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/admin/posts?status=published')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $publishedOther->id);

        $trashPageOne = $this->getJson('/api/v1/admin/posts?trash=1&per_page=2');
        $trashPageOne->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3);

        $nextUrl = $trashPageOne->json('links.next');
        $this->assertNotNull($nextUrl);
        $this->assertStringContainsString('trash=1', $nextUrl);

        $this->getJson($nextUrl)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2);

        $this->deleteJson("/api/v1/admin/posts/{$draftMatch->id}")->assertNoContent();
        $this->assertSoftDeleted('posts', ['id' => $draftMatch->id]);

        $this->getJson("/api/v1/admin/posts/{$draftMatch->id}")->assertNotFound();

        $this->postJson("/api/v1/admin/posts/{$draftMatch->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $draftMatch->id)
            ->assertJsonPath('data.deleted_at', null)
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.cover_media.id', $media->id)
            ->assertJsonPath('data.tags.0.id', $tag->id);
    }
}
