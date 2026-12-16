<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ContentStatus;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Services\ContentPublicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublishUnpublishApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_and_inactive_users_are_rejected_on_publish_and_unpublish_routes(): void
    {
        $post = Post::factory()->create(['cover_media_id' => null]);
        $page = Page::factory()->create();

        $this->postJson("/api/v1/admin/posts/{$post->id}/publish")->assertUnauthorized();
        $this->postJson("/api/v1/admin/posts/{$post->id}/unpublish")->assertUnauthorized();
        $this->postJson("/api/v1/admin/pages/{$page->id}/publish")->assertUnauthorized();
        $this->postJson("/api/v1/admin/pages/{$page->id}/unpublish")->assertUnauthorized();

        $inactiveEditor = User::factory()->editor()->inactive()->create();
        Sanctum::actingAs($inactiveEditor);

        $this->postJson("/api/v1/admin/posts/{$post->id}/publish")->assertForbidden();
        $this->postJson("/api/v1/admin/posts/{$post->id}/unpublish")->assertForbidden();
        $this->postJson("/api/v1/admin/pages/{$page->id}/publish")->assertForbidden();
        $this->postJson("/api/v1/admin/pages/{$page->id}/unpublish")->assertForbidden();
    }

    public function test_author_cannot_publish_or_unpublish_others_content_while_editor_and_admin_can(): void
    {
        $author = User::factory()->author()->create();
        $otherAuthor = User::factory()->author()->create();
        $editor = User::factory()->editor()->create();
        $admin = User::factory()->admin()->create();

        $otherPost = Post::factory()->draft()->for($otherAuthor, 'author')->create([
            'cover_media_id' => null,
            'body' => 'Isi artikel milik penulis lain',
        ]);
        $otherPage = Page::factory()->draft()->for($otherAuthor, 'author')->create([
            'body' => 'Isi halaman milik penulis lain',
        ]);

        Sanctum::actingAs($author);

        $this->postJson("/api/v1/admin/posts/{$otherPost->id}/publish")->assertForbidden();
        $this->postJson("/api/v1/admin/posts/{$otherPost->id}/unpublish")->assertForbidden();
        $this->postJson("/api/v1/admin/pages/{$otherPage->id}/publish")->assertForbidden();
        $this->postJson("/api/v1/admin/pages/{$otherPage->id}/unpublish")->assertForbidden();

        Sanctum::actingAs($editor);

        $this->postJson("/api/v1/admin/posts/{$otherPost->id}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'published');

        $this->postJson("/api/v1/admin/pages/{$otherPage->id}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'published');

        Sanctum::actingAs($admin);

        $this->postJson("/api/v1/admin/posts/{$otherPost->id}/unpublish")
            ->assertOk()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.published_at', null);

        $this->postJson("/api/v1/admin/pages/{$otherPage->id}/unpublish")
            ->assertOk()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.published_at', null);
    }

    public function test_author_can_publish_unpublish_and_republish_own_post_and_page_with_server_timestamp(): void
    {
        $author = User::factory()->author()->create();
        Sanctum::actingAs($author);

        $post = Post::factory()->draft()->for($author, 'author')->create([
            'cover_media_id' => null,
            'body' => '<p>Konten artikel siap terbit</p>',
        ]);
        $page = Page::factory()->draft()->for($author, 'author')->create([
            'body' => '<p>Konten halaman siap terbit</p>',
        ]);

        Carbon::setTestNow('2026-12-16 10:00:00');

        try {
            $firstPostPublish = $this->postJson("/api/v1/admin/posts/{$post->id}/publish");
            $firstPostPublish->assertOk()
                ->assertJsonPath('data.status', 'published');

            $firstPostPublishedAt = $firstPostPublish->json('data.published_at');
            $this->assertNotNull($firstPostPublishedAt);

            $firstPagePublish = $this->postJson("/api/v1/admin/pages/{$page->id}/publish");
            $firstPagePublish->assertOk()
                ->assertJsonPath('data.status', 'published');
            $firstPagePublishedAt = $firstPagePublish->json('data.published_at');
            $this->assertNotNull($firstPagePublishedAt);

            Carbon::setTestNow('2026-12-16 11:00:00');

            $secondPostPublish = $this->postJson("/api/v1/admin/posts/{$post->id}/publish");
            $secondPostPublish->assertOk()
                ->assertJsonPath('data.status', 'published')
                ->assertJsonPath('data.published_at', $firstPostPublishedAt);

            $secondPagePublish = $this->postJson("/api/v1/admin/pages/{$page->id}/publish");
            $secondPagePublish->assertOk()
                ->assertJsonPath('data.status', 'published')
                ->assertJsonPath('data.published_at', $firstPagePublishedAt);

            $this->postJson("/api/v1/admin/posts/{$post->id}/unpublish")
                ->assertOk()
                ->assertJsonPath('data.status', 'draft')
                ->assertJsonPath('data.published_at', null);

            $this->postJson("/api/v1/admin/pages/{$page->id}/unpublish")
                ->assertOk()
                ->assertJsonPath('data.status', 'draft')
                ->assertJsonPath('data.published_at', null);

            Carbon::setTestNow('2026-12-16 12:30:00');

            $republishPost = $this->postJson("/api/v1/admin/posts/{$post->id}/publish");
            $republishPost->assertOk()
                ->assertJsonPath('data.status', 'published');
            $this->assertNotSame($firstPostPublishedAt, $republishPost->json('data.published_at'));

            $republishPage = $this->postJson("/api/v1/admin/pages/{$page->id}/publish");
            $republishPage->assertOk()
                ->assertJsonPath('data.status', 'published');
            $this->assertNotNull($republishPage->json('data.published_at'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_publish_rejects_empty_or_whitespace_body_with_422(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $emptyBodyPost = Post::factory()->draft()->create([
            'cover_media_id' => null,
            'body' => null,
        ]);
        $blankBodyPost = Post::factory()->draft()->create([
            'cover_media_id' => null,
            'body' => "   \n\t ",
        ]);

        $emptyBodyPage = Page::factory()->draft()->create(['body' => null]);
        $blankBodyPage = Page::factory()->draft()->create(['body' => '   ']);

        foreach ([$emptyBodyPost, $blankBodyPost] as $post) {
            $this->postJson("/api/v1/admin/posts/{$post->id}/publish")
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['body']);

            $this->assertSame(ContentStatus::Draft, $post->fresh()->status);
            $this->assertNull($post->fresh()->published_at);
        }

        foreach ([$emptyBodyPage, $blankBodyPage] as $page) {
            $this->postJson("/api/v1/admin/pages/{$page->id}/publish")
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['body']);

            $this->assertSame(ContentStatus::Draft, $page->fresh()->status);
            $this->assertNull($page->fresh()->published_at);
        }
    }

    public function test_trashed_or_missing_content_cannot_be_published_or_unpublished(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $trashedPost = Post::factory()->draft()->create([
            'cover_media_id' => null,
            'body' => 'Konten post di trash',
        ]);
        $trashedPost->delete();

        $trashedPage = Page::factory()->draft()->create([
            'body' => 'Konten page di trash',
        ]);
        $trashedPage->delete();

        $this->postJson("/api/v1/admin/posts/{$trashedPost->id}/publish")->assertNotFound();
        $this->postJson("/api/v1/admin/posts/{$trashedPost->id}/unpublish")->assertNotFound();
        $this->postJson("/api/v1/admin/pages/{$trashedPage->id}/publish")->assertNotFound();
        $this->postJson("/api/v1/admin/pages/{$trashedPage->id}/unpublish")->assertNotFound();

        $this->postJson('/api/v1/admin/posts/999999/publish')->assertNotFound();
        $this->postJson('/api/v1/admin/pages/999999/publish')->assertNotFound();

        $this->expectException(ValidationException::class);

        app(ContentPublicationService::class)->publish($trashedPost);
    }

    public function test_concurrent_publish_prevents_draft_update_from_clearing_body(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $post = Post::factory()->draft()->for($editor, 'author')->create([
            'cover_media_id' => null,
            'body' => '<p>Isi awal post</p>',
        ]);

        $page = Page::factory()->draft()->for($editor, 'author')->create([
            'body' => '<p>Isi awal page</p>',
        ]);

        $publishedPostDuringUpdate = false;
        $publishedPageDuringUpdate = false;

        Gate::after(function ($user, string $ability, ?bool $result, array $arguments) use (
            $post,
            $page,
            &$publishedPostDuringUpdate,
            &$publishedPageDuringUpdate
        ): void {
            if ($ability !== 'update' || $result !== true) {
                return;
            }

            $target = $arguments[0] ?? null;

            if ($target instanceof Post && $target->is($post) && ! $publishedPostDuringUpdate) {
                $publishedPostDuringUpdate = true;
                app(ContentPublicationService::class)->publish($post);
            }

            if ($target instanceof Page && $target->is($page) && ! $publishedPageDuringUpdate) {
                $publishedPageDuringUpdate = true;
                app(ContentPublicationService::class)->publish($page);
            }
        });

        $this->putJson("/api/v1/admin/posts/{$post->id}", [
            'title' => 'Update Bersamaan Post',
            'slug' => 'update-bersamaan-post',
            'body' => null,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);

        $this->assertSame(ContentStatus::Published, $post->fresh()->status);
        $this->assertSame('<p>Isi awal post</p>', $post->fresh()->body);

        $this->putJson("/api/v1/admin/pages/{$page->id}", [
            'title' => 'Update Bersamaan Page',
            'slug' => 'update-bersamaan-page',
            'body' => null,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);

        $this->assertSame(ContentStatus::Published, $page->fresh()->status);
        $this->assertSame('<p>Isi awal page</p>', $page->fresh()->body);
    }
}
