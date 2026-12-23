<?php

namespace Tests\Feature\Web;

use App\Enums\ContentStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAndPublicEndToEndFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_end_to_end_article_and_page_lifecycle_across_admin_public_and_api(): void
    {
        Storage::fake('local');
        config(['filesystems.media_disk' => 'local']);

        $editor = User::factory()->create([
            'email' => 'e2e-web-editor@example.com',
            'password' => 'editor-pass-123',
            'role' => UserRole::Editor,
            'is_active' => true,
        ]);
        $author = User::factory()->create([
            'email' => 'e2e-web-author@example.com',
            'password' => 'author-pass-123',
            'role' => UserRole::Author,
            'is_active' => true,
        ]);

        // 1. Editor logs in via web session and creates category + tag.
        $this->post(route('admin.login.store'), [
            'email' => $editor->email,
            'password' => 'editor-pass-123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post(route('admin.categories.store'), [
            'name' => 'Berita Rilis',
            'slug' => 'berita-rilis',
        ])->assertRedirect();

        $this->post(route('admin.tags.store'), [
            'name' => 'MVP',
            'slug' => 'mvp',
        ])->assertRedirect();

        $category = Category::where('slug', 'berita-rilis')->firstOrFail();
        $tag = Tag::where('slug', 'mvp')->firstOrFail();

        // Switch to Author session.
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        Auth::guard('web')->logout();
        session()->invalidate();

        // 2. Author logs in via web session.
        $this->post(route('admin.login.store'), [
            'email' => $author->email,
            'password' => 'author-pass-123',
        ])->assertRedirect(route('admin.dashboard'));

        // Upload valid media + verify invalid upload rejection.
        $this->from(route('admin.media.index'))
            ->post(route('admin.media.store'), [
                'file' => UploadedFile::fake()->createWithContent('rusak.jpg', 'not-an-image', 'image/jpeg'),
            ])
            ->assertRedirect(route('admin.media.index'))
            ->assertSessionHasErrors('file');

        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );
        $this->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->createWithContent('rilis-cover.png', $pngBinary),
        ])->assertRedirect(route('admin.media.index'));

        $media = Media::firstOrFail();

        // 3. Create draft post without body -> invisible to public & API, and cannot publish without body.
        $this->post(route('admin.posts.store'), [
            'title' => 'Rilis CMS Laravel',
            'slug' => 'rilis-cms-laravel',
            'excerpt' => 'Ringkasan rilis CMS.',
            'body' => null,
            'category_id' => $category->id,
            'cover_media_id' => $media->id,
            'tag_ids' => [$tag->id],
        ])->assertRedirect();

        $post = Post::where('slug', 'rilis-cms-laravel')->firstOrFail();
        $this->assertSame(ContentStatus::Draft, $post->status);

        $this->get(route('public.home'))->assertDontSeeText('Rilis CMS Laravel');
        $this->get(route('public.posts.index'))->assertDontSeeText('Rilis CMS Laravel');
        $this->get(route('public.posts.show', ['slug' => $post->slug]))->assertNotFound();
        $this->getJson("/api/v1/posts/{$post->slug}")->assertNotFound();
        $this->get("/api/v1/media/{$media->id}/file")->assertNotFound();

        $this->from(route('admin.posts.edit', ['id' => $post->id]))
            ->post(route('admin.posts.publish', ['id' => $post->id]))
            ->assertRedirect(route('admin.posts.edit', ['id' => $post->id]))
            ->assertSessionHasErrors('body');

        // 4. Create draft page without body -> invisible to public & API, and cannot publish without body.
        $this->post(route('admin.pages.store'), [
            'title' => 'Profil Resmi',
            'slug' => 'profil-resmi',
            'body' => null,
        ])->assertRedirect();

        $page = Page::where('slug', 'profil-resmi')->firstOrFail();
        $this->get(route('public.pages.index'))->assertDontSeeText('Profil Resmi');
        $this->get(route('public.pages.show', ['slug' => $page->slug]))->assertNotFound();
        $this->getJson("/api/v1/pages/{$page->slug}")->assertNotFound();

        $this->from(route('admin.pages.edit', ['id' => $page->id]))
            ->post(route('admin.pages.publish', ['id' => $page->id]))
            ->assertRedirect(route('admin.pages.edit', ['id' => $page->id]))
            ->assertSessionHasErrors('body');

        // 5. Save & publish both post and page -> visible on public, API, and public cover media endpoint.
        $this->put(route('admin.posts.update', ['id' => $post->id]), [
            'title' => 'Rilis CMS Laravel',
            'slug' => 'rilis-cms-laravel',
            'excerpt' => 'Ringkasan rilis CMS.',
            'body' => '<p>Konten lengkap rilis CMS Laravel.</p>',
            'category_id' => $category->id,
            'cover_media_id' => $media->id,
            'tag_ids' => [$tag->id],
            'intent' => 'publish',
        ])->assertRedirect(route('admin.posts.edit', ['id' => $post->id]));

        $this->put(route('admin.pages.update', ['id' => $page->id]), [
            'title' => 'Profil Resmi',
            'slug' => 'profil-resmi',
            'body' => '<p>Halaman profil resmi organisasi.</p>',
            'intent' => 'publish',
        ])->assertRedirect(route('admin.pages.edit', ['id' => $page->id]));

        $this->get(route('public.home'))->assertOk()->assertSeeText('Rilis CMS Laravel');
        $this->get(route('public.posts.index'))->assertOk()->assertSeeText('Rilis CMS Laravel');
        $this->get(route('public.posts.show', ['slug' => $post->slug]))
            ->assertOk()
            ->assertSeeText('Rilis CMS Laravel')
            ->assertSeeText('Berita Rilis')
            ->assertSeeText('MVP');
        $this->getJson("/api/v1/posts/{$post->slug}")->assertOk();
        $this->get("/api/v1/media/{$media->id}/file")->assertOk();

        $this->get(route('public.pages.index'))->assertOk()->assertSeeText('Profil Resmi');
        $this->get(route('public.pages.show', ['slug' => $page->slug]))->assertOk()->assertSeeText('Profil Resmi');
        $this->getJson("/api/v1/pages/{$page->slug}")->assertOk();

        // 6. Soft delete both -> public & API (including public cover media) return 404.
        $this->delete(route('admin.posts.destroy', ['id' => $post->id]))
            ->assertRedirect(route('admin.posts.index'));
        $this->delete(route('admin.pages.destroy', ['id' => $page->id]))
            ->assertRedirect(route('admin.pages.index'));

        $this->get(route('public.home'))->assertDontSeeText('Rilis CMS Laravel');
        $this->get(route('public.posts.show', ['slug' => $post->slug]))->assertNotFound();
        $this->getJson("/api/v1/posts/{$post->slug}")->assertNotFound();
        $this->get("/api/v1/media/{$media->id}/file")->assertNotFound();

        $this->get(route('public.pages.index'))->assertDontSeeText('Profil Resmi');
        $this->get(route('public.pages.show', ['slug' => $page->slug]))->assertNotFound();
        $this->getJson("/api/v1/pages/{$page->slug}")->assertNotFound();

        // 7. Restore both -> visible to public, API, and cover media again.
        $this->post(route('admin.posts.restore', ['id' => $post->id]))
            ->assertRedirect(route('admin.posts.index', ['trash' => 1]));
        $this->post(route('admin.pages.restore', ['id' => $page->id]))
            ->assertRedirect(route('admin.pages.index', ['trash' => 1]));

        $this->get(route('public.posts.show', ['slug' => $post->slug]))->assertOk()->assertSeeText('Rilis CMS Laravel');
        $this->get(route('public.pages.show', ['slug' => $page->slug]))->assertOk()->assertSeeText('Profil Resmi');
        $this->get("/api/v1/media/{$media->id}/file")->assertOk();
    }

    public function test_role_isolation_inactive_user_and_accessibility_fallback_contracts(): void
    {
        $authorA = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $authorB = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $inactive = User::factory()->create(['role' => UserRole::Admin, 'is_active' => false]);

        $postB = Post::factory()->create([
            'author_id' => $authorB->id,
            'category_id' => null,
            'cover_media_id' => null,
            'body' => 'Isi artikel B.',
            'status' => ContentStatus::Draft,
        ]);
        $pageB = Page::factory()->create([
            'author_id' => $authorB->id,
            'body' => 'Isi halaman B.',
            'status' => ContentStatus::Draft,
        ]);
        $mediaB = Media::factory()->create(['uploaded_by' => $authorB->id]);

        // Cross-user isolation (read & mutations) for Author A.
        $this->actingAs($authorA, 'web')->get(route('admin.posts.edit', ['id' => $postB->id]))->assertForbidden();
        $this->actingAs($authorA, 'web')->put(route('admin.posts.update', ['id' => $postB->id]), [
            'title' => 'Ubah B',
            'slug' => $postB->slug,
            'body' => 'Diubah A',
        ])->assertForbidden();
        $this->actingAs($authorA, 'web')->post(route('admin.posts.publish', ['id' => $postB->id]))->assertForbidden();
        $this->actingAs($authorA, 'web')->delete(route('admin.posts.destroy', ['id' => $postB->id]))->assertForbidden();

        $this->actingAs($authorA, 'web')->get(route('admin.pages.edit', ['id' => $pageB->id]))->assertForbidden();
        $this->actingAs($authorA, 'web')->put(route('admin.pages.update', ['id' => $pageB->id]), [
            'title' => 'Ubah Halaman B',
            'slug' => $pageB->slug,
            'body' => 'Diubah A',
        ])->assertForbidden();
        $this->actingAs($authorA, 'web')->post(route('admin.pages.publish', ['id' => $pageB->id]))->assertForbidden();
        $this->actingAs($authorA, 'web')->delete(route('admin.pages.destroy', ['id' => $pageB->id]))->assertForbidden();

        $this->actingAs($authorA, 'web')->get(route('admin.media.file', ['id' => $mediaB->id]))->assertForbidden();
        $this->actingAs($authorA, 'web')->delete(route('admin.media.destroy', ['id' => $mediaB->id]))->assertForbidden();

        $postB->delete();
        $pageB->delete();
        $mediaB->delete();

        $this->actingAs($authorA, 'web')->post(route('admin.posts.restore', ['id' => $postB->id]))->assertForbidden();
        $this->actingAs($authorA, 'web')->post(route('admin.pages.restore', ['id' => $pageB->id]))->assertForbidden();
        $this->actingAs($authorA, 'web')->post(route('admin.media.restore', ['id' => $mediaB->id]))->assertForbidden();

        $this->actingAs($authorA, 'web')->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($authorA, 'web')->get(route('admin.tags.index'))->assertForbidden();
        $this->actingAs($authorA, 'web')->get(route('admin.users.index'))->assertForbidden();

        // Dashboard summary for Author A excludes Author B's records.
        $dashboard = $this->actingAs($authorA, 'web')->get(route('admin.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertViewHas('stats', [
            'posts' => ['active' => 0, 'draft' => 0, 'published' => 0, 'trash' => 0],
            'pages' => ['active' => 0, 'draft' => 0, 'published' => 0, 'trash' => 0],
            'media' => ['active' => 0, 'trash' => 0],
        ]);

        // Editor cannot access user management.
        $this->actingAs($editor, 'web')->get(route('admin.users.index'))->assertForbidden();

        // Inactive user cannot access web admin or API.
        $this->actingAs($inactive, 'web')->get(route('admin.dashboard'))->assertForbidden();
        $this->postJson('/api/v1/auth/login', [
            'email' => $inactive->email,
            'password' => 'password',
            'device_name' => 'test',
        ])->assertForbidden();

        // Accessibility, keyboard skip-link, mobile nav toggle, CSRF, SweetAlert2 & no-JS fallback checks.
        $dashboard->assertSee('class="skip-link"', false);
        $dashboard->assertSee('href="#admin-main-content"', false);
        $dashboard->assertSee('data-admin-nav-toggle', false);
        $dashboard->assertSee('aria-expanded="false"', false);
        $dashboard->assertSee('id="admin-flash-data"', false);
        $dashboard->assertSee('name="_token"', false);

        $publicHome = $this->get(route('public.home'));
        $publicHome->assertOk();
        $publicHome->assertSee('class="skip-link"', false);
    }

    public function test_posts_and_pages_use_admin_pagination_and_handle_out_of_range_pages(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);

        Post::factory()->count(16)->create([
            'author_id' => $editor->id,
            'category_id' => null,
            'cover_media_id' => null,
        ]);
        Page::factory()->count(16)->create([
            'author_id' => $editor->id,
        ]);

        $postsIndex = $this->actingAs($editor, 'web')->get(route('admin.posts.index'));
        $postsIndex->assertOk();
        $postsIndex->assertSee('class="admin-pagination-nav"', false);
        $postsIndex->assertDontSee('<svg', false);

        $pagesIndex = $this->actingAs($editor, 'web')->get(route('admin.pages.index'));
        $pagesIndex->assertOk();
        $pagesIndex->assertSee('class="admin-pagination-nav"', false);
        $pagesIndex->assertDontSee('<svg', false);

        $postsOutOfRange = $this->actingAs($editor, 'web')->get(route('admin.posts.index', ['page' => 5]));
        $postsOutOfRange->assertOk();
        $postsOutOfRange->assertSeeText('Halaman 5 berada di luar jangkauan hasil.');
        $postsOutOfRange->assertSeeText('Kembali ke Halaman 2');

        $pagesOutOfRange = $this->actingAs($editor, 'web')->get(route('admin.pages.index', ['page' => 5]));
        $pagesOutOfRange->assertOk();
        $pagesOutOfRange->assertSeeText('Halaman 5 berada di luar jangkauan hasil.');
        $pagesOutOfRange->assertSeeText('Kembali ke Halaman 2');
    }

    public function test_web_mutations_reject_missing_csrf_token_with_419(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $previousEnv = $this->app['env'];

        try {
            $this->app['env'] = 'local';

            $this->actingAs($editor, 'web')
                ->post(route('admin.posts.store'), [
                    'title' => 'Tanpa CSRF',
                    'slug' => 'tanpa-csrf',
                ])
                ->assertStatus(419);
        } finally {
            $this->app['env'] = $previousEnv;
        }
    }
}
