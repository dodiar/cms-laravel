<?php

namespace Tests\Feature\Api\V1;

use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MediaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_and_inactive_users_are_rejected_on_media_routes(): void
    {
        $media = Media::factory()->create();

        $this->getJson('/api/v1/admin/media')->assertUnauthorized();
        $this->postJson('/api/v1/admin/media')->assertUnauthorized();
        $this->getJson("/api/v1/admin/media/{$media->id}/file")->assertUnauthorized();
        $this->deleteJson("/api/v1/admin/media/{$media->id}")->assertUnauthorized();
        $this->postJson("/api/v1/admin/media/{$media->id}/restore")->assertUnauthorized();

        $inactiveAuthor = User::factory()->author()->inactive()->create();
        Sanctum::actingAs($inactiveAuthor);

        $this->getJson('/api/v1/admin/media')->assertForbidden();
        $this->postJson('/api/v1/admin/media')->assertForbidden();
        $this->getJson("/api/v1/admin/media/{$media->id}/file")->assertForbidden();
        $this->deleteJson("/api/v1/admin/media/{$media->id}")->assertForbidden();
        $this->postJson("/api/v1/admin/media/{$media->id}/restore")->assertForbidden();
    }

    public function test_valid_image_uploads_succeed_with_random_path_and_authenticated_uploader(): void
    {
        Storage::fake('local');

        $author = User::factory()->author()->create();
        $otherUser = User::factory()->editor()->create();
        Sanctum::actingAs($author);

        $jpeg = UploadedFile::fake()->createWithContent('hero-banner.jpg', $this->minimalJpegBinary());
        $png = UploadedFile::fake()->createWithContent('logo.png', $this->minimalPngBinary());
        $webp = UploadedFile::fake()->createWithContent('photo.webp', $this->minimalWebpBinary());

        foreach ([$jpeg, $png, $webp] as $file) {
            $response = $this->post('/api/v1/admin/media', [
                'file' => $file,
                'uploaded_by' => $otherUser->id,
            ]);

            $response->assertCreated()
                ->assertJsonPath('data.uploaded_by', $author->id)
                ->assertJsonPath('data.disk', 'local')
                ->assertJsonPath('data.original_name', $file->getClientOriginalName());

            $storedPath = $response->json('data.path');
            $this->assertNotSame($file->getClientOriginalName(), basename($storedPath));
            Storage::disk('local')->assertExists($storedPath);
        }

        $this->assertDatabaseCount('media', 3);
    }

    public function test_long_and_unsanitized_original_filename_is_clamped_safely(): void
    {
        Storage::fake('local');

        $author = User::factory()->author()->create();
        Sanctum::actingAs($author);

        $longName = 'C:\\fakepath\\'.str_repeat('gambar-panjang-', 20)."akhir\n.png";
        $file = UploadedFile::fake()->createWithContent($longName, $this->minimalPngBinary());

        $response = $this->post('/api/v1/admin/media', [
            'file' => $file,
        ])->assertCreated();

        $savedOriginalName = $response->json('data.original_name');
        $this->assertLessThanOrEqual(255, mb_strlen($savedOriginalName, 'UTF-8'));
        $this->assertStringEndsWith('.png', $savedOriginalName);
        $this->assertStringNotContainsString('\\', $savedOriginalName);
        $this->assertStringNotContainsString("\n", $savedOriginalName);
    }

    public function test_invalid_dangerous_corrupted_or_oversized_uploads_are_rejected_with_422(): void
    {
        Storage::fake('local');

        $author = User::factory()->author()->create();
        Sanctum::actingAs($author);

        $this->postJson('/api/v1/admin/media', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        $phpPayload = UploadedFile::fake()->createWithContent('shell.php', '<?php echo "pwn"; ?>');
        $this->post('/api/v1/admin/media', ['file' => $phpPayload])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        $disguisedText = UploadedFile::fake()->createWithContent('fake.jpg', 'not-a-real-image');
        $this->post('/api/v1/admin/media', ['file' => $disguisedText])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        $corruptedJpeg = UploadedFile::fake()->createWithContent('corrupt.jpg', "\xFF\xD8\xFF\xE0corrupt-bytes");
        $this->post('/api/v1/admin/media', ['file' => $corruptedJpeg])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        $jpegBinary = $this->minimalJpegBinary();
        $oversizedValidJpeg = UploadedFile::fake()->createWithContent(
            'too-big.jpg',
            $jpegBinary.str_repeat("\0", (5121 * 1024) - strlen($jpegBinary))
        );
        $oversizedResponse = $this->post('/api/v1/admin/media', ['file' => $oversizedValidJpeg])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
        $this->assertStringContainsString('5120', $oversizedResponse->json('errors.file.0'));

        $this->assertDatabaseCount('media', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_list_and_trash_respect_role_and_ownership_with_pagination(): void
    {
        $author = User::factory()->author()->create();
        $otherAuthor = User::factory()->author()->create();
        $editor = User::factory()->editor()->create();

        $ownActive = Media::factory()->for($author, 'uploader')->create();
        $otherActive = Media::factory()->for($otherAuthor, 'uploader')->create();

        $ownTrashed = Media::factory()->for($author, 'uploader')->create();
        $ownTrashed->delete();

        $otherTrashed = Media::factory()->for($otherAuthor, 'uploader')->create();
        $otherTrashed->delete();

        Sanctum::actingAs($author);

        $this->getJson('/api/v1/admin/media')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownActive->id);

        $this->getJson('/api/v1/admin/media?trash=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownTrashed->id);

        Sanctum::actingAs($editor);

        $this->getJson('/api/v1/admin/media')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $trashResponse = $this->getJson('/api/v1/admin/media?trash=1&per_page=1');
        $trashResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2);

        $nextUrl = $trashResponse->json('links.next');
        $this->assertNotNull($nextUrl);
        $this->assertStringContainsString('trash=1', $nextUrl);

        $this->getJson($nextUrl)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2);

        $this->assertNotSame($ownActive->id, $otherActive->id);
        $this->assertNotSame($ownTrashed->id, $otherTrashed->id);
    }

    public function test_author_cannot_delete_or_restore_others_media_while_admin_and_editor_can(): void
    {
        Storage::fake('public');

        $author = User::factory()->author()->create();
        $otherAuthor = User::factory()->author()->create();
        $editor = User::factory()->editor()->create();
        $admin = User::factory()->admin()->create();

        $otherPath = 'media/other-user.jpg';
        Storage::disk('public')->put($otherPath, 'image-bytes');
        $otherMedia = Media::factory()->for($otherAuthor, 'uploader')->create(['path' => $otherPath]);

        Sanctum::actingAs($author);

        $this->deleteJson("/api/v1/admin/media/{$otherMedia->id}")->assertForbidden();

        $otherMedia->delete();

        $this->postJson("/api/v1/admin/media/{$otherMedia->id}/restore")->assertForbidden();

        Sanctum::actingAs($editor);

        $this->postJson("/api/v1/admin/media/{$otherMedia->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $otherMedia->id);

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/admin/media/{$otherMedia->id}")->assertNoContent();
        $this->assertSoftDeleted('media', ['id' => $otherMedia->id]);
        Storage::disk('public')->assertExists($otherPath);
    }

    public function test_admin_media_preview_enforces_ownership_and_policy(): void
    {
        Storage::fake('local');

        $author = User::factory()->author()->create();
        $otherAuthor = User::factory()->author()->create();
        $editor = User::factory()->editor()->create();

        Sanctum::actingAs($author);

        $pngBinary = $this->minimalPngBinary();
        $upload = $this->post('/api/v1/admin/media', [
            'file' => UploadedFile::fake()->createWithContent('draft-only.png', $pngBinary),
        ])->assertCreated();

        $mediaId = $upload->json('data.id');
        $previewUrl = $upload->json('data.url');

        $ownerPreview = $this->get($previewUrl);
        $ownerPreview->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($pngBinary, $ownerPreview->streamedContent());

        Sanctum::actingAs($otherAuthor);
        $this->getJson($previewUrl)->assertForbidden();

        Sanctum::actingAs($editor);
        $this->get($previewUrl)->assertOk();

        $this->deleteJson("/api/v1/admin/media/{$mediaId}")->assertNoContent();
        $this->getJson($previewUrl)->assertNotFound();
    }

    public function test_soft_delete_and_restore_preserve_file_and_hide_cover_while_trashed(): void
    {
        Storage::fake('local');

        $author = User::factory()->author()->create();
        Sanctum::actingAs($author);

        $upload = $this->post('/api/v1/admin/media', [
            'file' => UploadedFile::fake()->createWithContent('cover.png', $this->minimalPngBinary()),
        ])->assertCreated();

        $mediaId = $upload->json('data.id');
        $path = $upload->json('data.path');
        $media = Media::findOrFail($mediaId);

        $post = Post::factory()->for($author, 'author')->create([
            'cover_media_id' => $media->id,
        ]);

        $this->deleteJson("/api/v1/admin/media/{$mediaId}")->assertNoContent();

        $this->assertSoftDeleted('media', ['id' => $mediaId]);
        Storage::disk('local')->assertExists($path);
        $this->assertNull($post->fresh('coverMedia')->coverMedia);

        $this->deleteJson("/api/v1/admin/media/{$mediaId}")->assertNotFound();
        $this->deleteJson('/api/v1/admin/media/999999')->assertNotFound();

        $this->postJson("/api/v1/admin/media/{$mediaId}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $mediaId)
            ->assertJsonPath('data.path', $path)
            ->assertJsonPath('data.deleted_at', null);

        Storage::disk('local')->assertExists($path);
        $this->assertTrue($post->fresh('coverMedia')->coverMedia->is($media));

        $this->postJson("/api/v1/admin/media/{$mediaId}/restore")->assertNotFound();
        $this->postJson('/api/v1/admin/media/999999/restore')->assertNotFound();
    }

    /**
     * Minimal valid 1x1 JPEG binary so finfo and getimagesize accept it.
     */
    private function minimalJpegBinary(): string
    {
        return base64_decode(
            '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////'
            .'wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='
        );
    }

    /**
     * Minimal valid 1x1 PNG binary so finfo and getimagesize accept it.
     */
    private function minimalPngBinary(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );
    }

    /**
     * Minimal valid 1x1 lossless WebP binary so finfo and getimagesize accept it.
     */
    private function minimalWebpBinary(): string
    {
        return base64_decode('UklGRh4AAABXRUJQVlA4TBEAAAAvAAAAAAfQ//73v/+BiOh/AAA=');
    }
}
