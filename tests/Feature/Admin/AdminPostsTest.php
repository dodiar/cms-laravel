<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPostsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_inactive_user_cannot_access_admin_posts(): void
    {
        $this->get(route('admin.posts.index'))
            ->assertRedirect(route('admin.login'));

        $inactiveUser = User::factory()->create([
            'role' => UserRole::Editor,
            'is_active' => false,
        ]);

        $this->actingAs($inactiveUser, 'web')
            ->get(route('admin.posts.index'))
            ->assertForbidden();

        $this->assertGuest('web');
    }

    public function test_index_supports_search_status_filter_and_pagination_scoped_by_role(): void
    {
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $otherAuthor = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);

        Post::factory()->create([
            'author_id' => $author->id,
            'category_id' => null,
            'cover_media_id' => null,
            'title' => 'Panduan Laravel Blade',
            'slug' => 'panduan-laravel-blade',
            'status' => ContentStatus::Draft,
        ]);

        Post::factory()->count(16)->create([
            'author_id' => $author->id,
            'category_id' => null,
            'cover_media_id' => null,
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);

        Post::factory()->create([
            'author_id' => $otherAuthor->id,
            'category_id' => null,
            'cover_media_id' => null,
            'title' => 'Artikel Rahasia Penulis Lain',
            'slug' => 'artikel-rahasia-penulis-lain',
            'status' => ContentStatus::Draft,
        ]);

        $indexResponse = $this->actingAs($author, 'web')->get(route('admin.posts.index'));
        $indexResponse->assertOk();
        $indexResponse->assertDontSeeText('Artikel Rahasia Penulis Lain');
        $indexResponse->assertSee('page=2');

        $filteredResponse = $this->actingAs($author, 'web')->get(route('admin.posts.index', [
            'search' => 'Panduan',
            'status' => 'draft',
        ]));
        $filteredResponse->assertOk();
        $filteredResponse->assertSeeText('Panduan Laravel Blade');
        $filteredResponse->assertDontSeeText('Artikel Rahasia Penulis Lain');

        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $editorResponse = $this->actingAs($editor, 'web')->get(route('admin.posts.index', [
            'search' => 'Rahasia',
        ]));
        $editorResponse->assertOk();
        $editorResponse->assertSeeText('Artikel Rahasia Penulis Lain');
    }

    public function test_authorized_user_can_create_draft_post_without_body_and_cannot_use_trashed_relations(): void
    {
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $otherAuthor = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);

        $activeCategory = Category::factory()->create();
        $trashedCategory = Category::factory()->create();
        $trashedCategory->delete();

        $activeTag = Tag::factory()->create();
        $trashedTag = Tag::factory()->create();
        $trashedTag->delete();

        $ownMedia = Media::factory()->create(['uploaded_by' => $author->id]);
        $otherMedia = Media::factory()->create(['uploaded_by' => $otherAuthor->id]);

        $invalidResponse = $this->actingAs($author, 'web')
            ->from(route('admin.posts.create'))
            ->post(route('admin.posts.store'), [
                'title' => 'Draft Invalid Relasi',
                'slug' => 'draft-invalid-relasi',
                'category_id' => $trashedCategory->id,
                'cover_media_id' => $otherMedia->id,
                'tag_ids' => [$trashedTag->id],
            ]);

        $invalidResponse->assertRedirect(route('admin.posts.create'));
        $invalidResponse->assertSessionHasErrors(['category_id', 'cover_media_id', 'tag_ids.0']);

        $validResponse = $this->actingAs($author, 'web')->post(route('admin.posts.store'), [
            'title' => 'Draft Tanpa Isi',
            'slug' => 'draft-tanpa-isi',
            'excerpt' => 'Ringkasan singkat.',
            'body' => null,
            'category_id' => $activeCategory->id,
            'cover_media_id' => $ownMedia->id,
            'tag_ids' => [$activeTag->id],
            'author_id' => $otherAuthor->id,
            'status' => ContentStatus::Published->value,
        ]);

        $post = Post::where('slug', 'draft-tanpa-isi')->firstOrFail();

        $validResponse->assertRedirect(route('admin.posts.edit', ['id' => $post->id]));
        $this->assertSame($author->id, $post->author_id);
        $this->assertSame(ContentStatus::Draft, $post->status);
        $this->assertNull($post->published_at);
        $this->assertNull($post->body);
        $this->assertSame([$activeTag->id], $post->tags()->pluck('tags.id')->all());
    }

    public function test_publish_requires_non_empty_body_and_unpublish_reverts_to_draft(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $post = Post::factory()->create([
            'author_id' => $editor->id,
            'category_id' => null,
            'cover_media_id' => null,
            'body' => null,
            'status' => ContentStatus::Draft,
            'published_at' => null,
        ]);

        $failedPublish = $this->actingAs($editor, 'web')
            ->from(route('admin.posts.edit', ['id' => $post->id]))
            ->post(route('admin.posts.publish', ['id' => $post->id]));

        $failedPublish->assertRedirect(route('admin.posts.edit', ['id' => $post->id]));
        $failedPublish->assertSessionHasErrors('body');
        $this->assertSame(ContentStatus::Draft, $post->fresh()->status);

        $this->actingAs($editor, 'web')->put(route('admin.posts.update', ['id' => $post->id]), [
            'title' => $post->title,
            'slug' => $post->slug,
            'body' => '<p>Isi artikel lengkap.</p>',
        ])->assertRedirect(route('admin.posts.edit', ['id' => $post->id]));

        $this->actingAs($editor, 'web')
            ->from(route('admin.posts.edit', ['id' => $post->id]))
            ->post(route('admin.posts.publish', ['id' => $post->id]))
            ->assertRedirect(route('admin.posts.edit', ['id' => $post->id]));

        $publishedPost = $post->fresh();
        $this->assertSame(ContentStatus::Published, $publishedPost->status);
        $this->assertNotNull($publishedPost->published_at);

        $this->actingAs($editor, 'web')
            ->from(route('admin.posts.edit', ['id' => $post->id]))
            ->post(route('admin.posts.unpublish', ['id' => $post->id]))
            ->assertRedirect(route('admin.posts.edit', ['id' => $post->id]));

        $unpublishedPost = $post->fresh();
        $this->assertSame(ContentStatus::Draft, $unpublishedPost->status);
        $this->assertNull($unpublishedPost->published_at);
    }

    public function test_author_cannot_manage_other_authors_post_by_changing_url_id(): void
    {
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $otherAuthor = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $othersPost = Post::factory()->create([
            'author_id' => $otherAuthor->id,
            'category_id' => null,
            'cover_media_id' => null,
            'body' => 'Konten milik penulis lain.',
            'status' => ContentStatus::Draft,
        ]);

        $this->actingAs($author, 'web')
            ->get(route('admin.posts.edit', ['id' => $othersPost->id]))
            ->assertForbidden();

        $this->actingAs($author, 'web')
            ->put(route('admin.posts.update', ['id' => $othersPost->id]), [
                'title' => 'Dibajak',
                'slug' => $othersPost->slug,
                'body' => 'Isi baru',
            ])
            ->assertForbidden();

        $this->actingAs($author, 'web')
            ->post(route('admin.posts.publish', ['id' => $othersPost->id]))
            ->assertForbidden();

        $this->actingAs($author, 'web')
            ->delete(route('admin.posts.destroy', ['id' => $othersPost->id]))
            ->assertForbidden();

        $othersPost->delete();

        $this->actingAs($author, 'web')
            ->post(route('admin.posts.restore', ['id' => $othersPost->id]))
            ->assertForbidden();
    }

    public function test_soft_delete_moves_post_to_trash_with_no_js_confirmation_and_restore_brings_it_back(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $post = Post::factory()->create([
            'author_id' => $admin->id,
            'category_id' => null,
            'cover_media_id' => null,
            'title' => 'Artikel Akan Dihapus',
            'slug' => 'artikel-akan-dihapus',
        ]);

        $indexResponse = $this->actingAs($admin, 'web')->get(route('admin.posts.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('<details class="inline-confirm">', false);
        $indexResponse->assertSee('Pindahkan ke trash?');

        $this->actingAs($admin, 'web')
            ->delete(route('admin.posts.destroy', ['id' => $post->id]))
            ->assertRedirect(route('admin.posts.index'));

        $this->assertSoftDeleted('posts', ['id' => $post->id]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.posts.index'))
            ->assertDontSeeText('Artikel Akan Dihapus');

        $this->actingAs($admin, 'web')
            ->get(route('admin.posts.index', ['trash' => 1]))
            ->assertOk()
            ->assertSeeText('Artikel Akan Dihapus');

        $this->actingAs($admin, 'web')
            ->post(route('admin.posts.restore', ['id' => $post->id]))
            ->assertRedirect(route('admin.posts.index', ['trash' => 1]));

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);
    }

    public function test_editing_post_preserves_trashed_tag_pivot_until_tag_is_restored(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $activeTag = Tag::factory()->create(['name' => 'Aktif']);
        $trashedTag = Tag::factory()->create(['name' => 'Terhapus']);

        $post = Post::factory()->create([
            'author_id' => $editor->id,
            'category_id' => null,
            'cover_media_id' => null,
            'title' => 'Judul Awal',
            'slug' => 'judul-awal-tag',
        ]);
        $post->tags()->sync([$activeTag->id, $trashedTag->id]);

        $trashedTag->delete();

        $this->actingAs($editor, 'web')
            ->put(route('admin.posts.update', ['id' => $post->id]), [
                'title' => 'Judul Diubah',
                'slug' => 'judul-awal-tag',
                'tag_ids' => [$activeTag->id],
            ])
            ->assertRedirect(route('admin.posts.edit', ['id' => $post->id]));

        $trashedTag->restore();

        $this->assertEqualsCanonicalizing(
            [$activeTag->id, $trashedTag->id],
            $post->fresh()->tags()->pluck('tags.id')->all()
        );
    }

    public function test_editing_post_preserves_trashed_category_and_cover_media_until_restored(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $category = Category::factory()->create(['name' => 'Kategori Lama']);
        $media = Media::factory()->create(['uploaded_by' => $editor->id, 'original_name' => 'cover-lama.jpg']);

        $post = Post::factory()->create([
            'author_id' => $editor->id,
            'category_id' => $category->id,
            'cover_media_id' => $media->id,
            'title' => 'Artikel Relasi Trash',
            'slug' => 'artikel-relasi-trash',
        ]);

        $category->delete();
        $media->delete();

        $editResponse = $this->actingAs($editor, 'web')
            ->get(route('admin.posts.edit', ['id' => $post->id]));
        $editResponse->assertOk();
        $editResponse->assertSee('value="__keep_trashed__"', false);
        $editResponse->assertSee('[Di Trash] Kategori Lama (pertahankan)');
        $editResponse->assertSee('[Di Trash] cover-lama.jpg (pertahankan)');

        $this->actingAs($editor, 'web')
            ->put(route('admin.posts.update', ['id' => $post->id]), [
                'title' => 'Artikel Relasi Trash Diubah',
                'slug' => 'artikel-relasi-trash',
                'category_id' => '__keep_trashed__',
                'cover_media_id' => '__keep_trashed__',
            ])
            ->assertRedirect(route('admin.posts.edit', ['id' => $post->id]));

        $category->restore();
        $media->restore();

        $updatedPost = $post->fresh();
        $this->assertSame($category->id, $updatedPost->category_id);
        $this->assertSame($media->id, $updatedPost->cover_media_id);

        $this->actingAs($editor, 'web')
            ->put(route('admin.posts.update', ['id' => $post->id]), [
                'title' => 'Artikel Hapus Relasi Eksplisit',
                'slug' => 'artikel-relasi-trash',
                'category_id' => '',
                'cover_media_id' => '',
            ])
            ->assertRedirect(route('admin.posts.edit', ['id' => $post->id]));

        $clearedPost = $post->fresh();
        $this->assertNull($clearedPost->category_id);
        $this->assertNull($clearedPost->cover_media_id);
    }

    public function test_save_and_publish_on_edit_form_saves_newly_typed_body_and_publishes_together(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $post = Post::factory()->create([
            'author_id' => $editor->id,
            'category_id' => null,
            'cover_media_id' => null,
            'title' => 'Draft Kosong',
            'slug' => 'draft-kosong-publish',
            'body' => null,
            'status' => ContentStatus::Draft,
            'published_at' => null,
        ]);

        $response = $this->actingAs($editor, 'web')
            ->put(route('admin.posts.update', ['id' => $post->id]), [
                'title' => 'Draft Diisi dan Dipublish',
                'slug' => 'draft-kosong-publish',
                'body' => '<p>Konten baru yang langsung dipublish.</p>',
                'intent' => 'publish',
            ]);

        $response->assertRedirect(route('admin.posts.edit', ['id' => $post->id]));
        $response->assertSessionHasNoErrors();

        $publishedPost = $post->fresh();
        $this->assertSame('Draft Diisi dan Dipublish', $publishedPost->title);
        $this->assertSame('<p>Konten baru yang langsung dipublish.</p>', $publishedPost->body);
        $this->assertSame(ContentStatus::Published, $publishedPost->status);
        $this->assertNotNull($publishedPost->published_at);
    }
}
