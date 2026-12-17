<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Enums\UserRole;
use App\Models\Page;
use App\Models\User;
use App\Services\ContentPublicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_inactive_user_cannot_access_admin_pages(): void
    {
        $this->get(route('admin.pages.index'))
            ->assertRedirect(route('admin.login'));

        $inactiveUser = User::factory()->create([
            'role' => UserRole::Editor,
            'is_active' => false,
        ]);

        $this->actingAs($inactiveUser, 'web')
            ->get(route('admin.pages.index'))
            ->assertForbidden();

        $this->assertGuest('web');
    }

    public function test_index_supports_search_status_filter_and_pagination_scoped_by_role(): void
    {
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $otherAuthor = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);

        Page::factory()->create([
            'author_id' => $author->id,
            'title' => 'Tentang Kami',
            'slug' => 'tentang-kami',
            'status' => ContentStatus::Draft,
        ]);

        Page::factory()->count(16)->create([
            'author_id' => $author->id,
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);

        Page::factory()->create([
            'author_id' => $otherAuthor->id,
            'title' => 'Halaman Rahasia Penulis Lain',
            'slug' => 'halaman-rahasia-penulis-lain',
            'status' => ContentStatus::Draft,
        ]);

        $indexResponse = $this->actingAs($author, 'web')->get(route('admin.pages.index'));
        $indexResponse->assertOk();
        $indexResponse->assertDontSeeText('Halaman Rahasia Penulis Lain');
        $indexResponse->assertSee('page=2');

        $filteredResponse = $this->actingAs($author, 'web')->get(route('admin.pages.index', [
            'search' => 'Tentang',
            'status' => 'draft',
        ]));
        $filteredResponse->assertOk();
        $filteredResponse->assertSeeText('Tentang Kami');
        $filteredResponse->assertDontSeeText('Halaman Rahasia Penulis Lain');

        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $editorResponse = $this->actingAs($editor, 'web')->get(route('admin.pages.index', [
            'search' => 'Rahasia',
        ]));
        $editorResponse->assertOk();
        $editorResponse->assertSeeText('Halaman Rahasia Penulis Lain');
    }

    public function test_authorized_user_can_create_draft_page_without_body_and_cannot_override_author_or_status(): void
    {
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $otherAuthor = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);

        $response = $this->actingAs($author, 'web')->post(route('admin.pages.store'), [
            'title' => 'Halaman Draft Kosong',
            'slug' => 'halaman-draft-kosong',
            'body' => null,
            'author_id' => $otherAuthor->id,
            'status' => ContentStatus::Published->value,
        ]);

        $page = Page::where('slug', 'halaman-draft-kosong')->firstOrFail();

        $response->assertRedirect(route('admin.pages.edit', ['id' => $page->id]));
        $this->assertSame($author->id, $page->author_id);
        $this->assertSame(ContentStatus::Draft, $page->status);
        $this->assertNull($page->published_at);
        $this->assertNull($page->body);
    }

    public function test_publish_requires_non_empty_body_and_save_with_publish_and_unpublish_work(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $page = Page::factory()->create([
            'author_id' => $editor->id,
            'title' => 'Kontak',
            'slug' => 'kontak',
            'body' => null,
            'status' => ContentStatus::Draft,
            'published_at' => null,
        ]);

        $failedPublish = $this->actingAs($editor, 'web')
            ->from(route('admin.pages.edit', ['id' => $page->id]))
            ->post(route('admin.pages.publish', ['id' => $page->id]));

        $failedPublish->assertRedirect(route('admin.pages.edit', ['id' => $page->id]));
        $failedPublish->assertSessionHasErrors('body');
        $this->assertSame(ContentStatus::Draft, $page->fresh()->status);

        $saveAndPublish = $this->actingAs($editor, 'web')
            ->put(route('admin.pages.update', ['id' => $page->id]), [
                'title' => 'Hubungi Kami',
                'slug' => 'kontak',
                'body' => '<p>Alamat dan kontak resmi.</p>',
                'intent' => 'publish',
            ]);

        $saveAndPublish->assertRedirect(route('admin.pages.edit', ['id' => $page->id]));
        $saveAndPublish->assertSessionHasNoErrors();

        $publishedPage = $page->fresh();
        $this->assertSame('Hubungi Kami', $publishedPage->title);
        $this->assertSame(ContentStatus::Published, $publishedPage->status);
        $this->assertNotNull($publishedPage->published_at);

        $this->actingAs($editor, 'web')
            ->from(route('admin.pages.edit', ['id' => $page->id]))
            ->post(route('admin.pages.unpublish', ['id' => $page->id]))
            ->assertRedirect(route('admin.pages.edit', ['id' => $page->id]));

        $unpublishedPage = $page->fresh();
        $this->assertSame(ContentStatus::Draft, $unpublishedPage->status);
        $this->assertNull($unpublishedPage->published_at);
    }

    public function test_author_cannot_manage_other_authors_page_by_changing_url_id(): void
    {
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $otherAuthor = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $othersPage = Page::factory()->create([
            'author_id' => $otherAuthor->id,
            'body' => 'Konten milik penulis lain.',
            'status' => ContentStatus::Draft,
        ]);

        $this->actingAs($author, 'web')
            ->get(route('admin.pages.edit', ['id' => $othersPage->id]))
            ->assertForbidden();

        $this->actingAs($author, 'web')
            ->put(route('admin.pages.update', ['id' => $othersPage->id]), [
                'title' => 'Dibajak',
                'slug' => $othersPage->slug,
                'body' => 'Isi baru',
            ])
            ->assertForbidden();

        $this->actingAs($author, 'web')
            ->post(route('admin.pages.publish', ['id' => $othersPage->id]))
            ->assertForbidden();

        $this->actingAs($author, 'web')
            ->delete(route('admin.pages.destroy', ['id' => $othersPage->id]))
            ->assertForbidden();

        $othersPage->delete();

        $this->actingAs($author, 'web')
            ->post(route('admin.pages.restore', ['id' => $othersPage->id]))
            ->assertForbidden();
    }

    public function test_soft_delete_moves_page_to_trash_with_no_js_confirmation_and_restore_brings_it_back(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $page = Page::factory()->create([
            'author_id' => $admin->id,
            'title' => 'Halaman Akan Dihapus',
            'slug' => 'halaman-akan-dihapus',
        ]);

        $indexResponse = $this->actingAs($admin, 'web')->get(route('admin.pages.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('<details class="inline-confirm">', false);
        $indexResponse->assertSee('Pindahkan ke trash?');

        $this->actingAs($admin, 'web')
            ->delete(route('admin.pages.destroy', ['id' => $page->id]))
            ->assertRedirect(route('admin.pages.index'));

        $this->assertSoftDeleted('pages', ['id' => $page->id]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.pages.index'))
            ->assertDontSeeText('Halaman Akan Dihapus');

        $this->actingAs($admin, 'web')
            ->get(route('admin.pages.index', ['trash' => 1]))
            ->assertOk()
            ->assertSeeText('Halaman Akan Dihapus');

        $this->actingAs($admin, 'web')
            ->post(route('admin.pages.restore', ['id' => $page->id]))
            ->assertRedirect(route('admin.pages.index', ['trash' => 1]));

        $this->assertNotSoftDeleted('pages', ['id' => $page->id]);
    }

    public function test_save_and_publish_with_empty_body_is_rejected_without_persisting_draft_changes(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $page = Page::factory()->create([
            'author_id' => $editor->id,
            'title' => 'Judul Draft Lama',
            'slug' => 'judul-draft-lama',
            'body' => null,
            'status' => ContentStatus::Draft,
            'published_at' => null,
        ]);

        $response = $this->actingAs($editor, 'web')
            ->from(route('admin.pages.edit', ['id' => $page->id]))
            ->put(route('admin.pages.update', ['id' => $page->id]), [
                'title' => 'Judul Draft Baru',
                'slug' => 'judul-draft-lama',
                'body' => null,
                'intent' => 'publish',
            ]);

        $response->assertRedirect(route('admin.pages.edit', ['id' => $page->id]));
        $response->assertSessionHasErrors('body');

        $freshPage = $page->fresh();
        $this->assertSame('Judul Draft Lama', $freshPage->title);
        $this->assertSame(ContentStatus::Draft, $freshPage->status);
    }

    public function test_save_and_unpublish_allows_empty_body_and_transitions_to_draft_atomically(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $page = Page::factory()->create([
            'author_id' => $editor->id,
            'title' => 'Halaman Terbit',
            'slug' => 'halaman-terbit',
            'body' => '<p>Isi awal.</p>',
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);

        $response = $this->actingAs($editor, 'web')
            ->put(route('admin.pages.update', ['id' => $page->id]), [
                'title' => 'Halaman Kembali Draft',
                'slug' => 'halaman-terbit',
                'body' => null,
                'intent' => 'unpublish',
            ]);

        $response->assertRedirect(route('admin.pages.edit', ['id' => $page->id]));
        $response->assertSessionHasNoErrors();

        $freshPage = $page->fresh();
        $this->assertSame('Halaman Kembali Draft', $freshPage->title);
        $this->assertNull($freshPage->body);
        $this->assertSame(ContentStatus::Draft, $freshPage->status);
        $this->assertNull($freshPage->published_at);
    }

    public function test_save_and_unpublish_rolls_back_all_changes_when_publication_step_fails(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $page = Page::factory()->create([
            'author_id' => $editor->id,
            'title' => 'Judul Terbit Asli',
            'slug' => 'judul-terbit-asli',
            'body' => '<p>Isi asli.</p>',
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);

        $this->mock(ContentPublicationService::class, function ($mock): void {
            $mock->shouldReceive('unpublish')
                ->once()
                ->andThrow(new RuntimeException('Simulated unpublish failure'));
        });

        $response = $this->actingAs($editor, 'web')
            ->put(route('admin.pages.update', ['id' => $page->id]), [
                'title' => 'Judul Tidak Boleh Terbit',
                'slug' => 'judul-terbit-asli',
                'body' => '<p>Isi baru tidak boleh tersimpan.</p>',
                'intent' => 'unpublish',
            ]);

        $response->assertStatus(500);

        $freshPage = $page->fresh();
        $this->assertSame('Judul Terbit Asli', $freshPage->title);
        $this->assertSame('<p>Isi asli.</p>', $freshPage->body);
        $this->assertSame(ContentStatus::Published, $freshPage->status);
    }
}
