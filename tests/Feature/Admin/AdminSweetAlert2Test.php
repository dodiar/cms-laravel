<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSweetAlert2Test extends TestCase
{
    use RefreshDatabase;

    public function test_all_admin_delete_forms_render_sweetalert2_attributes_and_no_js_fallback(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);

        $post = Post::factory()->create([
            'author_id' => $editor->id,
            'category_id' => null,
            'cover_media_id' => null,
            'title' => 'Artikel Konfirmasi Hapus',
        ]);
        $page = Page::factory()->create([
            'author_id' => $editor->id,
            'title' => 'Halaman Konfirmasi Hapus',
        ]);
        $category = Category::factory()->create(['name' => 'Kategori Konfirmasi']);
        $tag = Tag::factory()->create(['name' => 'Tag Konfirmasi']);
        $media = Media::factory()->create([
            'uploaded_by' => $editor->id,
            'original_name' => 'media-konfirmasi.png',
        ]);

        $cases = [
            [route('admin.posts.index'), 'Artikel Konfirmasi Hapus', 'artikel'],
            [route('admin.posts.edit', ['id' => $post->id]), 'Artikel Konfirmasi Hapus', 'artikel'],
            [route('admin.pages.index'), 'Halaman Konfirmasi Hapus', 'halaman'],
            [route('admin.pages.edit', ['id' => $page->id]), 'Halaman Konfirmasi Hapus', 'halaman'],
            [route('admin.categories.index'), 'Kategori Konfirmasi', 'kategori'],
            [route('admin.categories.edit', ['id' => $category->id]), 'Kategori Konfirmasi', 'kategori'],
            [route('admin.tags.index'), 'Tag Konfirmasi', 'tag'],
            [route('admin.tags.edit', ['id' => $tag->id]), 'Tag Konfirmasi', 'tag'],
            [route('admin.media.index'), 'media-konfirmasi.png', 'media'],
        ];

        foreach ($cases as [$url, $itemName, $itemType]) {
            $response = $this->actingAs($editor, 'web')->get($url);

            $response->assertOk();
            $response->assertSee('<details class="inline-confirm">', false);
            $response->assertSee('data-confirm-delete', false);
            $response->assertSee('data-item-name="'.$itemName.'"', false);
            $response->assertSee('data-item-type="'.$itemType.'"', false);
            $response->assertSee('name="_token"', false);
            $response->assertSee('name="_method" value="DELETE"', false);
            $response->assertSee('Ya, Hapus ke Trash');
        }
    }

    public function test_flash_status_and_error_messages_render_for_both_html_and_sweetalert2(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $post = Post::factory()->create([
            'author_id' => $editor->id,
            'category_id' => null,
            'cover_media_id' => null,
            'title' => 'Artikel Flash',
        ]);

        $deleteResponse = $this->actingAs($editor, 'web')
            ->followingRedirects()
            ->delete(route('admin.posts.destroy', ['id' => $post->id]));

        $deleteResponse->assertOk();
        $deleteResponse->assertSee('class="alert alert-success"', false);
        $deleteResponse->assertSee('Artikel berhasil dipindahkan ke trash.');
        $deleteResponse->assertSee('data-status="Artikel berhasil dipindahkan ke trash."', false);

        $errorResponse = $this->actingAs($editor, 'web')
            ->from(route('admin.categories.create'))
            ->followingRedirects()
            ->post(route('admin.categories.store'), [
                'name' => 'Invalid',
                'slug' => 'INVALID SLUG',
            ]);

        $errorResponse->assertOk();
        $errorResponse->assertSee('class="alert alert-danger"', false);
        $errorResponse->assertSee('id="admin-flash-data"', false);
        $errorResponse->assertSee('data-error="', false);
    }

    public function test_server_policy_still_blocks_unauthorized_soft_delete(): void
    {
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $otherAuthor = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);

        $othersPost = Post::factory()->create([
            'author_id' => $otherAuthor->id,
            'category_id' => null,
            'cover_media_id' => null,
        ]);

        $this->actingAs($author, 'web')
            ->delete(route('admin.posts.destroy', ['id' => $othersPost->id]))
            ->assertForbidden();

        $this->assertNotSoftDeleted('posts', ['id' => $othersPost->id]);
    }
}
