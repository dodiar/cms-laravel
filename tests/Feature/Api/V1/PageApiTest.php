<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ContentStatus;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PageApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_and_inactive_users_are_rejected_on_page_routes(): void
    {
        $page = Page::factory()->create();

        $this->getJson('/api/v1/admin/pages')->assertUnauthorized();
        $this->postJson('/api/v1/admin/pages', [])->assertUnauthorized();
        $this->getJson("/api/v1/admin/pages/{$page->id}")->assertUnauthorized();
        $this->putJson("/api/v1/admin/pages/{$page->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/v1/admin/pages/{$page->id}")->assertUnauthorized();
        $this->postJson("/api/v1/admin/pages/{$page->id}/restore")->assertUnauthorized();

        $inactiveEditor = User::factory()->editor()->inactive()->create();
        Sanctum::actingAs($inactiveEditor);

        $this->getJson('/api/v1/admin/pages')->assertForbidden();
        $this->postJson('/api/v1/admin/pages', ['title' => 'T', 'slug' => 't'])->assertForbidden();
        $this->getJson("/api/v1/admin/pages/{$page->id}")->assertForbidden();
        $this->putJson("/api/v1/admin/pages/{$page->id}", ['title' => 'T', 'slug' => 't'])->assertForbidden();
        $this->deleteJson("/api/v1/admin/pages/{$page->id}")->assertForbidden();
        $this->postJson("/api/v1/admin/pages/{$page->id}/restore")->assertForbidden();
    }

    public function test_author_can_only_access_and_manage_own_pages_while_editor_and_admin_can_manage_all(): void
    {
        $author = User::factory()->author()->create();
        $otherAuthor = User::factory()->author()->create();
        $editor = User::factory()->editor()->create();
        $admin = User::factory()->admin()->create();

        $ownPage = Page::factory()->for($author, 'author')->create();
        $otherPage = Page::factory()->for($otherAuthor, 'author')->create();

        Sanctum::actingAs($author);

        $this->getJson('/api/v1/admin/pages')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownPage->id);

        $this->getJson("/api/v1/admin/pages/{$ownPage->id}")->assertOk();
        $this->getJson("/api/v1/admin/pages/{$otherPage->id}")->assertForbidden();
        $this->putJson("/api/v1/admin/pages/{$otherPage->id}", [])->assertForbidden();
        $this->deleteJson("/api/v1/admin/pages/{$otherPage->id}")->assertForbidden();

        $ownPage->delete();
        $otherPage->delete();

        $this->getJson('/api/v1/admin/pages?trash=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownPage->id);

        $this->postJson("/api/v1/admin/pages/{$otherPage->id}/restore")->assertForbidden();

        $ownPage->restore();

        Sanctum::actingAs($editor);

        $this->postJson("/api/v1/admin/pages/{$otherPage->id}/restore")->assertOk();
        $this->getJson('/api/v1/admin/pages')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        Sanctum::actingAs($admin);

        $this->getJson("/api/v1/admin/pages/{$otherPage->id}")->assertOk();
        $this->deleteJson("/api/v1/admin/pages/{$otherPage->id}")->assertNoContent();
    }

    public function test_create_and_update_draft_page_enforce_server_fields_and_allow_empty_body(): void
    {
        $author = User::factory()->author()->create();
        $otherUser = User::factory()->admin()->create();

        Sanctum::actingAs($author);

        $createResponse = $this->postJson('/api/v1/admin/pages', [
            'title' => 'Tentang Kami',
            'slug' => 'tentang-kami',
            'body' => null,
            'author_id' => $otherUser->id,
            'status' => 'published',
            'published_at' => '2026-01-01T00:00:00Z',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.author_id', $author->id)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.published_at', null)
            ->assertJsonPath('data.body', null)
            ->assertJsonPath('data.author.id', $author->id);

        $pageId = $createResponse->json('data.id');

        $updateResponse = $this->putJson("/api/v1/admin/pages/{$pageId}", [
            'title' => 'Tentang Kami Diperbarui',
            'slug' => 'tentang-kami-diperbarui',
            'body' => '<p>Profil perusahaan</p>',
            'author_id' => $otherUser->id,
            'status' => 'published',
            'published_at' => '2026-01-01T00:00:00Z',
        ]);

        $updateResponse->assertOk()
            ->assertJsonPath('data.author_id', $author->id)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.published_at', null)
            ->assertJsonPath('data.title', 'Tentang Kami Diperbarui');
    }

    public function test_page_validation_rejects_invalid_slug_trashed_slug_and_blank_body_on_published_page(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $trashedPage = Page::factory()->create(['slug' => 'halaman-trash']);
        $trashedPage->delete();

        $this->postJson('/api/v1/admin/pages', [
            'title' => '',
            'slug' => 'Invalid Page Slug!',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'slug']);

        $this->postJson('/api/v1/admin/pages', [
            'title' => 'Bentrok Trash',
            'slug' => 'halaman-trash',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);

        $this->putJson('/api/v1/admin/pages/999999', [])->assertNotFound();
        $this->putJson("/api/v1/admin/pages/{$trashedPage->id}", [])->assertNotFound();
        $this->deleteJson('/api/v1/admin/pages/999999')->assertNotFound();

        $publishedPage = Page::factory()->published()->for($editor, 'author')->create([
            'slug' => 'halaman-terbit',
            'body' => 'Isi awal halaman terbit',
        ]);

        $this->postJson("/api/v1/admin/pages/{$publishedPage->id}/restore")->assertNotFound();

        $this->putJson("/api/v1/admin/pages/{$publishedPage->id}", [
            'title' => 'Tanpa Body',
            'slug' => 'tanpa-body',
            'body' => null,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);

        $this->putJson("/api/v1/admin/pages/{$publishedPage->id}", [
            'title' => 'Body Spasi',
            'slug' => 'body-spasi',
            'body' => '   ',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);

        $this->putJson("/api/v1/admin/pages/{$publishedPage->id}", [
            'title' => 'Halaman Terbit Diperbarui',
            'slug' => 'halaman-terbit',
            'body' => '<p>Isi valid yang diperbarui</p>',
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Halaman Terbit Diperbarui')
            ->assertJsonPath('data.slug', 'halaman-terbit')
            ->assertJsonPath('data.status', 'published');
    }

    public function test_concurrent_slug_conflict_during_store_and_update_returns_422(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $insertedConflict = false;
        Page::creating(function (Page $page) use (&$insertedConflict, $editor): void {
            if (! $insertedConflict && $page->slug === 'konflik-page') {
                $insertedConflict = true;
                DB::table('pages')->insert([
                    'author_id' => $editor->id,
                    'title' => 'Pemenang Race',
                    'slug' => 'konflik-page',
                    'status' => ContentStatus::Draft->value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $this->postJson('/api/v1/admin/pages', [
            'title' => 'Kalah Race',
            'slug' => 'konflik-page',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);

        $existing = Page::factory()->for($editor, 'author')->create(['slug' => 'page-awal']);

        $updatedConflict = false;
        Page::updating(function (Page $page) use (&$updatedConflict, $editor): void {
            if (! $updatedConflict && $page->slug === 'konflik-update-page') {
                $updatedConflict = true;
                DB::table('pages')->insert([
                    'author_id' => $editor->id,
                    'title' => 'Pemenang Update',
                    'slug' => 'konflik-update-page',
                    'status' => ContentStatus::Draft->value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $this->putJson("/api/v1/admin/pages/{$existing->id}", [
            'title' => 'Kalah Update',
            'slug' => 'konflik-update-page',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_search_status_pagination_trash_and_restore_work(): void
    {
        $editor = User::factory()->editor()->create();
        Sanctum::actingAs($editor);

        $draftMatch = Page::factory()->draft()->for($editor, 'author')->create([
            'title' => 'Kebijakan Privasi',
            'slug' => 'kebijakan-privasi',
        ]);

        $publishedOther = Page::factory()->published()->for($editor, 'author')->create([
            'title' => 'Syarat Layanan',
            'slug' => 'syarat-layanan',
        ]);

        $trashedPages = Page::factory()->count(3)->for($editor, 'author')->create();
        $trashedPages->each->delete();

        $this->getJson('/api/v1/admin/pages?search=Privasi&status=draft')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $draftMatch->id);

        $this->getJson('/api/v1/admin/pages?search[]=privasi')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/admin/pages?status=published')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $publishedOther->id);

        $trashPageOne = $this->getJson('/api/v1/admin/pages?trash=1&per_page=2');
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

        $this->deleteJson("/api/v1/admin/pages/{$draftMatch->id}")->assertNoContent();
        $this->assertSoftDeleted('pages', ['id' => $draftMatch->id]);

        $this->getJson("/api/v1/admin/pages/{$draftMatch->id}")->assertNotFound();

        $this->postJson("/api/v1/admin/pages/{$draftMatch->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $draftMatch->id)
            ->assertJsonPath('data.deleted_at', null)
            ->assertJsonPath('data.title', 'Kebijakan Privasi');
    }
}
