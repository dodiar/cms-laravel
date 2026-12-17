<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MvpEndToEndFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_post_lifecycle_from_login_to_publish_public_trash_and_restore(): void
    {
        Storage::fake('local');
        config(['filesystems.media_disk' => 'local']);

        $editor = User::factory()->editor()->create([
            'email' => 'e2e-editor@example.com',
            'password' => 'editor-pass-123',
        ]);
        $author = User::factory()->author()->create([
            'email' => 'e2e-author@example.com',
            'password' => 'author-pass-123',
        ]);

        $editorToken = $this->postJson('/api/v1/auth/login', [
            'email' => $editor->email,
            'password' => 'editor-pass-123',
            'device_name' => 'e2e-editor',
        ])->assertOk()->json('token');

        $categoryId = $this->withToken($editorToken)
            ->postJson('/api/v1/admin/categories', [
                'name' => 'Panduan',
                'slug' => 'panduan',
            ])->assertCreated()->json('data.id');

        $tagId = $this->withToken($editorToken)
            ->postJson('/api/v1/admin/tags', [
                'name' => 'Laravel',
                'slug' => 'laravel',
            ])->assertCreated()->json('data.id');

        $this->app['auth']->forgetGuards();

        $authorToken = $this->postJson('/api/v1/auth/login', [
            'email' => $author->email,
            'password' => 'author-pass-123',
            'device_name' => 'e2e-author',
        ])->assertOk()->json('token');

        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );

        $mediaId = $this->withToken($authorToken)
            ->post('/api/v1/admin/media', [
                'file' => UploadedFile::fake()->createWithContent('cover.png', $pngBinary),
            ])->assertCreated()->json('data.id');

        $postId = $this->withToken($authorToken)
            ->postJson('/api/v1/admin/posts', [
                'title' => 'Artikel End To End',
                'slug' => 'artikel-end-to-end',
                'body' => null,
                'category_id' => $categoryId,
                'cover_media_id' => $mediaId,
                'tag_ids' => [$tagId],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->json('data.id');

        $this->getJson('/api/v1/posts/artikel-end-to-end')->assertNotFound();

        $this->withToken($authorToken)
            ->postJson("/api/v1/admin/posts/{$postId}/publish")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);

        $this->withToken($authorToken)
            ->putJson("/api/v1/admin/posts/{$postId}", [
                'title' => 'Artikel End To End',
                'slug' => 'artikel-end-to-end',
                'excerpt' => 'Ringkasan artikel',
                'body' => 'Isi lengkap artikel end to end.',
                'category_id' => $categoryId,
                'cover_media_id' => $mediaId,
                'tag_ids' => [$tagId],
            ])->assertOk();

        $this->withToken($authorToken)
            ->postJson("/api/v1/admin/posts/{$postId}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'published');

        $publicDetail = $this->getJson('/api/v1/posts/artikel-end-to-end')
            ->assertOk()
            ->assertJsonPath('data.category.slug', 'panduan')
            ->assertJsonPath('data.tags.0.slug', 'laravel');

        $coverUrl = $publicDetail->json('data.cover_media.url');
        $this->get($coverUrl)->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->getJson('/api/v1/posts?category=panduan&tag=laravel')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($authorToken)
            ->deleteJson("/api/v1/admin/posts/{$postId}")
            ->assertNoContent();

        $this->getJson('/api/v1/posts/artikel-end-to-end')->assertNotFound();
        $this->getJson('/api/v1/posts')->assertOk()->assertJsonCount(0, 'data');

        $this->withToken($authorToken)
            ->postJson("/api/v1/admin/posts/{$postId}/restore")
            ->assertOk()
            ->assertJsonPath('data.deleted_at', null);

        $this->getJson('/api/v1/posts/artikel-end-to-end')
            ->assertOk()
            ->assertJsonPath('data.category.slug', 'panduan')
            ->assertJsonPath('data.tags.0.slug', 'laravel')
            ->assertJsonPath('data.cover_media.id', $mediaId);

        $this->withToken($authorToken)
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        $this->app['auth']->forgetGuards();

        $this->withToken($authorToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_full_page_lifecycle_and_admin_deactivation_flow(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'e2e-admin@example.com',
            'password' => 'admin-pass-123',
        ]);
        $author = User::factory()->author()->create([
            'email' => 'e2e-page-author@example.com',
            'password' => 'author-pass-123',
        ]);

        $authorToken = $this->postJson('/api/v1/auth/login', [
            'email' => $author->email,
            'password' => 'author-pass-123',
            'device_name' => 'e2e-page',
        ])->assertOk()->json('token');

        $pageId = $this->withToken($authorToken)
            ->postJson('/api/v1/admin/pages', [
                'title' => 'Tentang CMS',
                'slug' => 'tentang-cms',
                'body' => null,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->json('data.id');

        $this->getJson('/api/v1/pages/tentang-cms')->assertNotFound();

        $this->withToken($authorToken)
            ->putJson("/api/v1/admin/pages/{$pageId}", [
                'title' => 'Tentang CMS',
                'slug' => 'tentang-cms',
                'body' => 'Halaman statis CMS Laravel.',
            ])->assertOk();

        $this->withToken($authorToken)
            ->postJson("/api/v1/admin/pages/{$pageId}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'published');

        $this->getJson('/api/v1/pages/tentang-cms')
            ->assertOk()
            ->assertJsonPath('data.title', 'Tentang CMS');

        $this->withToken($authorToken)
            ->deleteJson("/api/v1/admin/pages/{$pageId}")
            ->assertNoContent();

        $this->getJson('/api/v1/pages/tentang-cms')->assertNotFound();

        $this->withToken($authorToken)
            ->postJson("/api/v1/admin/pages/{$pageId}/restore")
            ->assertOk();

        $this->getJson('/api/v1/pages/tentang-cms')->assertOk();

        $this->app['auth']->forgetGuards();

        $adminToken = $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'admin-pass-123',
            'device_name' => 'e2e-admin',
        ])->assertOk()->json('token');

        $this->withToken($adminToken)
            ->putJson("/api/v1/admin/users/{$author->id}", [
                'is_active' => false,
            ])->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withToken($authorToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', [
            'email' => $author->email,
            'password' => 'author-pass-123',
            'device_name' => 'e2e-page',
        ])->assertForbidden();
    }
}
