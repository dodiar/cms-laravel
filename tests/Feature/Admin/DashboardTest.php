<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_inactive_user_cannot_access_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        $inactiveUser = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => false,
        ]);

        $this->actingAs($inactiveUser, 'web')
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->assertGuest('web');
    }

    public function test_admin_sees_full_content_and_management_summary_including_trash(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $authorA = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $authorB = User::factory()->create(['role' => UserRole::Author, 'is_active' => false]);

        Post::factory()->count(2)->create([
            'author_id' => $authorA->id,
            'category_id' => null,
            'cover_media_id' => null,
            'status' => ContentStatus::Draft,
        ]);
        Post::factory()->count(3)->create([
            'author_id' => $authorB->id,
            'category_id' => null,
            'cover_media_id' => null,
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);
        $trashedPost = Post::factory()->create([
            'author_id' => $authorA->id,
            'category_id' => null,
            'cover_media_id' => null,
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);
        $trashedPost->delete();

        Page::factory()->create([
            'author_id' => $authorA->id,
            'status' => ContentStatus::Draft,
        ]);
        Page::factory()->count(2)->create([
            'author_id' => $authorB->id,
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);
        $trashedPage = Page::factory()->create([
            'author_id' => $authorB->id,
            'status' => ContentStatus::Draft,
        ]);
        $trashedPage->delete();

        Media::factory()->count(2)->create(['uploaded_by' => $authorA->id]);
        $trashedMedia = Media::factory()->create(['uploaded_by' => $authorB->id]);
        $trashedMedia->delete();

        Category::factory()->count(2)->create();
        $trashedCategory = Category::factory()->create();
        $trashedCategory->delete();

        Tag::factory()->count(3)->create();
        $trashedTag = Tag::factory()->create();
        $trashedTag->delete();

        $response = $this->actingAs($admin, 'web')->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('stats', [
            'posts' => ['active' => 5, 'draft' => 2, 'published' => 3, 'trash' => 1],
            'pages' => ['active' => 3, 'draft' => 1, 'published' => 2, 'trash' => 1],
            'media' => ['active' => 2, 'trash' => 1],
            'categories' => ['active' => 2, 'trash' => 1],
            'tags' => ['active' => 3, 'trash' => 1],
            'users' => ['total' => 3, 'active' => 2, 'inactive' => 1],
        ]);
        $response->assertViewHas('hasAnyContent', true);

        $response->assertSeeText('Ringkasan Artikel');
        $response->assertSeeText('Kelola Artikel');
        $response->assertSeeText('Ringkasan Halaman');
        $response->assertSeeText('Kelola Halaman');
        $response->assertSeeText('Ringkasan Media');
        $response->assertSeeText('Ringkasan Kategori');
        $response->assertSeeText('Kelola Kategori');
        $response->assertSeeText('Ringkasan Tag');
        $response->assertSeeText('Kelola Tag');
        $response->assertSeeText('Ringkasan Pengguna');
        $response->assertDontSeeText('Kelola Media');
        $response->assertDontSeeText('Kelola Pengguna');
        $response->assertDontSeeText('Belum ada konten.');
    }

    public function test_editor_sees_all_content_and_taxonomy_summaries_but_not_users(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);

        Post::factory()->create(['author_id' => $author->id, 'category_id' => null, 'cover_media_id' => null, 'status' => ContentStatus::Draft]);
        Post::factory()->create(['author_id' => $editor->id, 'category_id' => null, 'cover_media_id' => null, 'status' => ContentStatus::Published, 'published_at' => now()]);
        $trashedPost = Post::factory()->create(['author_id' => $author->id, 'category_id' => null, 'cover_media_id' => null]);
        $trashedPost->delete();

        Page::factory()->create(['author_id' => $author->id, 'status' => ContentStatus::Published, 'published_at' => now()]);
        Media::factory()->create(['uploaded_by' => $author->id]);
        Category::factory()->create();
        Tag::factory()->count(2)->create();

        $response = $this->actingAs($editor, 'web')->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('stats', [
            'posts' => ['active' => 2, 'draft' => 1, 'published' => 1, 'trash' => 1],
            'pages' => ['active' => 1, 'draft' => 0, 'published' => 1, 'trash' => 0],
            'media' => ['active' => 1, 'trash' => 0],
            'categories' => ['active' => 1, 'trash' => 0],
            'tags' => ['active' => 2, 'trash' => 0],
        ]);

        $response->assertSeeText('Ringkasan Kategori');
        $response->assertSeeText('Kelola Kategori');
        $response->assertSeeText('Ringkasan Tag');
        $response->assertSeeText('Kelola Tag');
        $response->assertDontSeeText('Pengguna');
        $response->assertDontSeeText('Ringkasan Pengguna');
    }

    public function test_author_only_sees_own_content_counts_and_not_other_users_content(): void
    {
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $otherAuthor = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);

        // Author's own records
        Post::factory()->create(['author_id' => $author->id, 'status' => ContentStatus::Draft]);
        Post::factory()->count(2)->create(['author_id' => $author->id, 'status' => ContentStatus::Published, 'published_at' => now()]);
        $ownTrashedPost = Post::factory()->create(['author_id' => $author->id, 'status' => ContentStatus::Draft]);
        $ownTrashedPost->delete();

        Page::factory()->create(['author_id' => $author->id, 'status' => ContentStatus::Draft]);
        Media::factory()->create(['uploaded_by' => $author->id]);

        // Other author's records that must NOT be counted
        Post::factory()->count(4)->create(['author_id' => $otherAuthor->id, 'status' => ContentStatus::Published, 'published_at' => now()]);
        $otherTrashedPost = Post::factory()->create(['author_id' => $otherAuthor->id]);
        $otherTrashedPost->delete();

        Page::factory()->count(3)->create(['author_id' => $otherAuthor->id, 'status' => ContentStatus::Published, 'published_at' => now()]);
        $otherTrashedPage = Page::factory()->create(['author_id' => $otherAuthor->id]);
        $otherTrashedPage->delete();

        Media::factory()->count(5)->create(['uploaded_by' => $otherAuthor->id]);
        $otherTrashedMedia = Media::factory()->create(['uploaded_by' => $otherAuthor->id]);
        $otherTrashedMedia->delete();

        Category::factory()->count(2)->create();
        Tag::factory()->count(2)->create();

        $response = $this->actingAs($author, 'web')->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('stats', [
            'posts' => ['active' => 3, 'draft' => 1, 'published' => 2, 'trash' => 1],
            'pages' => ['active' => 1, 'draft' => 1, 'published' => 0, 'trash' => 0],
            'media' => ['active' => 1, 'trash' => 0],
        ]);

        $response->assertSeeText('Ringkasan Artikel');
        $response->assertSeeText('Ringkasan Halaman');
        $response->assertSeeText('Ringkasan Media');
        $response->assertDontSeeText('Kategori');
        $response->assertDontSeeText('Tag');
        $response->assertDontSeeText('Pengguna');
    }

    public function test_empty_state_is_displayed_when_author_has_no_own_content(): void
    {
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $otherAuthor = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);

        // Another user has content, but this author has none.
        Post::factory()->count(2)->create(['author_id' => $otherAuthor->id, 'status' => ContentStatus::Published, 'published_at' => now()]);
        Page::factory()->create(['author_id' => $otherAuthor->id, 'status' => ContentStatus::Draft]);
        Media::factory()->create(['uploaded_by' => $otherAuthor->id]);

        $response = $this->actingAs($author, 'web')->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('hasAnyContent', false);
        $response->assertSeeText('Belum ada konten.');
        $response->assertSeeText('Belum ada artikel.');
        $response->assertSeeText('Belum ada halaman.');
        $response->assertSeeText('Belum ada media.');
    }
}
