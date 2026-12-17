<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTaxonomiesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_inactive_user_cannot_access_category_or_tag_management(): void
    {
        $this->get(route('admin.categories.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.tags.index'))->assertRedirect(route('admin.login'));

        $inactiveEditor = User::factory()->create([
            'role' => UserRole::Editor,
            'is_active' => false,
        ]);

        $this->actingAs($inactiveEditor, 'web')
            ->get(route('admin.categories.index'))
            ->assertForbidden();

        $this->actingAs($inactiveEditor, 'web')
            ->get(route('admin.tags.index'))
            ->assertForbidden();
    }

    public function test_author_is_forbidden_from_all_category_and_tag_management_actions(): void
    {
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $category = Category::factory()->create();
        $tag = Tag::factory()->create();

        $this->actingAs($author, 'web')->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($author, 'web')->get(route('admin.categories.create'))->assertForbidden();
        $this->actingAs($author, 'web')->post(route('admin.categories.store'), ['name' => 'Cat', 'slug' => 'cat'])->assertForbidden();
        $this->actingAs($author, 'web')->get(route('admin.categories.edit', ['id' => $category->id]))->assertForbidden();
        $this->actingAs($author, 'web')->put(route('admin.categories.update', ['id' => $category->id]), ['name' => 'Cat 2', 'slug' => 'cat-2'])->assertForbidden();
        $this->actingAs($author, 'web')->delete(route('admin.categories.destroy', ['id' => $category->id]))->assertForbidden();

        $category->delete();
        $this->actingAs($author, 'web')->post(route('admin.categories.restore', ['id' => $category->id]))->assertForbidden();

        $this->actingAs($author, 'web')->get(route('admin.tags.index'))->assertForbidden();
        $this->actingAs($author, 'web')->get(route('admin.tags.create'))->assertForbidden();
        $this->actingAs($author, 'web')->post(route('admin.tags.store'), ['name' => 'Tag', 'slug' => 'tag'])->assertForbidden();
        $this->actingAs($author, 'web')->get(route('admin.tags.edit', ['id' => $tag->id]))->assertForbidden();
        $this->actingAs($author, 'web')->put(route('admin.tags.update', ['id' => $tag->id]), ['name' => 'Tag 2', 'slug' => 'tag-2'])->assertForbidden();
        $this->actingAs($author, 'web')->delete(route('admin.tags.destroy', ['id' => $tag->id]))->assertForbidden();

        $tag->delete();
        $this->actingAs($author, 'web')->post(route('admin.tags.restore', ['id' => $tag->id]))->assertForbidden();
    }

    public function test_admin_and_editor_can_crud_validate_slug_soft_delete_and_restore_categories(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);

        $this->actingAs($editor, 'web')
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => 'Berita Utama',
                'slug' => 'INVALID SLUG!',
            ])
            ->assertRedirect(route('admin.categories.create'))
            ->assertSessionHasErrors('slug');

        $this->actingAs($editor, 'web')
            ->post(route('admin.categories.store'), [
                'name' => 'Berita Utama',
                'slug' => 'berita-utama',
            ])
            ->assertRedirect();

        $category = Category::where('slug', 'berita-utama')->firstOrFail();

        $indexResponse = $this->actingAs($editor, 'web')->get(route('admin.categories.index', ['search' => 'Berita']));
        $indexResponse->assertOk();
        $indexResponse->assertSeeText('Berita Utama');
        $indexResponse->assertSee('<details class="inline-confirm">', false);

        $this->actingAs($editor, 'web')
            ->put(route('admin.categories.update', ['id' => $category->id]), [
                'name' => 'Berita Nasional',
                'slug' => 'berita-nasional',
            ])
            ->assertRedirect(route('admin.categories.edit', ['id' => $category->id]));

        $this->assertSame('Berita Nasional', $category->fresh()->name);

        $post = Post::factory()->create([
            'author_id' => $editor->id,
            'category_id' => $category->id,
            'cover_media_id' => null,
        ]);

        $this->actingAs($editor, 'web')
            ->delete(route('admin.categories.destroy', ['id' => $category->id]))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSoftDeleted('categories', ['id' => $category->id]);

        // Trashed slug stays reserved and trashed item is hidden from active post form options.
        $this->actingAs($editor, 'web')
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => 'Duplikat',
                'slug' => 'berita-nasional',
            ])
            ->assertSessionHasErrors('slug');

        $this->actingAs($editor, 'web')
            ->get(route('admin.posts.create'))
            ->assertDontSeeText('Berita Nasional');

        $this->actingAs($editor, 'web')
            ->get(route('admin.categories.index', ['trash' => 1]))
            ->assertOk()
            ->assertSeeText('Berita Nasional');

        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $this->actingAs($admin, 'web')
            ->post(route('admin.categories.restore', ['id' => $category->id]))
            ->assertRedirect(route('admin.categories.index', ['trash' => 1]));

        $this->assertNotSoftDeleted('categories', ['id' => $category->id]);
        $this->assertSame($category->id, $post->fresh()->category_id);

        $this->actingAs($editor, 'web')
            ->get(route('admin.posts.create'))
            ->assertSeeText('Berita Nasional');
    }

    public function test_admin_and_editor_can_crud_validate_slug_soft_delete_and_restore_tags(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        $this->actingAs($admin, 'web')
            ->from(route('admin.tags.create'))
            ->post(route('admin.tags.store'), [
                'name' => 'Laravel',
                'slug' => 'INVALID_TAG',
            ])
            ->assertRedirect(route('admin.tags.create'))
            ->assertSessionHasErrors('slug');

        $this->actingAs($admin, 'web')
            ->post(route('admin.tags.store'), [
                'name' => 'Laravel',
                'slug' => 'laravel',
            ])
            ->assertRedirect();

        $tag = Tag::where('slug', 'laravel')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->put(route('admin.tags.update', ['id' => $tag->id]), [
                'name' => 'Laravel PHP',
                'slug' => 'laravel-php',
            ])
            ->assertRedirect(route('admin.tags.edit', ['id' => $tag->id]));

        $post = Post::factory()->create([
            'author_id' => $admin->id,
            'category_id' => null,
            'cover_media_id' => null,
        ]);
        $post->tags()->attach($tag->id);

        $this->actingAs($admin, 'web')
            ->delete(route('admin.tags.destroy', ['id' => $tag->id]))
            ->assertRedirect(route('admin.tags.index'));

        $this->assertSoftDeleted('tags', ['id' => $tag->id]);

        $this->actingAs($admin, 'web')
            ->from(route('admin.tags.create'))
            ->post(route('admin.tags.store'), [
                'name' => 'Duplikat Tag',
                'slug' => 'laravel-php',
            ])
            ->assertSessionHasErrors('slug');

        $this->actingAs($admin, 'web')
            ->get(route('admin.posts.create'))
            ->assertDontSeeText('Laravel PHP');

        $this->actingAs($admin, 'web')
            ->get(route('admin.tags.index', ['trash' => 1]))
            ->assertOk()
            ->assertSeeText('Laravel PHP');

        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $this->actingAs($editor, 'web')
            ->post(route('admin.tags.restore', ['id' => $tag->id]))
            ->assertRedirect(route('admin.tags.index', ['trash' => 1]));

        $this->assertNotSoftDeleted('tags', ['id' => $tag->id]);
        $this->assertSame([$tag->id], $post->fresh()->tags()->pluck('tags.id')->all());

        $this->actingAs($editor, 'web')
            ->get(route('admin.posts.create'))
            ->assertSeeText('Laravel PHP');
    }

    public function test_taxonomy_pagination_uses_admin_pagination_view_without_tailwind_svg_markup(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        Category::factory()->count(17)->create();

        $response = $this->actingAs($editor, 'web')->get(route('admin.categories.index'));

        $response->assertOk();
        $response->assertSee('class="admin-pagination-nav"', false);
        $response->assertSeeText('Halaman 1 dari 2 (17 total)');
        $response->assertSeeText('Berikutnya');
        $response->assertDontSee('<svg', false);
    }

    public function test_out_of_range_page_shows_back_link_preserving_filters_and_trash(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $trashedTag = Tag::factory()->create(['name' => 'FilterCocok']);
        $trashedTag->delete();

        $response = $this->actingAs($editor, 'web')->get(route('admin.tags.index', [
            'trash' => 1,
            'search' => 'FilterCocok',
            'page' => 2,
        ]));

        $response->assertOk();
        $response->assertSeeText('Halaman 2 berada di luar jangkauan hasil.');
        $response->assertSeeText('Kembali ke Halaman 1');
        $response->assertSee('trash=1', false);
        $response->assertSee('search=FilterCocok', false);
        $response->assertSee('page=1', false);
    }
}
