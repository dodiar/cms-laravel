<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('filesystems.media_disk', 'local'));
    }

    public function test_guest_and_inactive_user_cannot_access_admin_media(): void
    {
        $this->get(route('admin.media.index'))->assertRedirect(route('admin.login'));

        $inactiveAuthor = User::factory()->create([
            'role' => UserRole::Author,
            'is_active' => false,
        ]);

        $this->actingAs($inactiveAuthor, 'web')
            ->get(route('admin.media.index'))
            ->assertForbidden();
    }

    public function test_valid_image_upload_succeeds_with_safe_filename_and_finfo_mime(): void
    {
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $file = UploadedFile::fake()->createWithContent('../../banner-promo.png', $this->minimalPngBinary());

        $response = $this->actingAs($author, 'web')->post(route('admin.media.store'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('admin.media.index'));
        $response->assertSessionHasNoErrors();

        $media = Media::firstOrFail();
        $this->assertSame($author->id, $media->uploaded_by);
        $this->assertSame('banner-promo.png', $media->original_name);
        $this->assertSame('image/png', $media->mime_type);
        Storage::disk($media->disk)->assertExists($media->path);
    }

    public function test_invalid_corrupted_or_oversized_upload_is_rejected(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);

        $corrupted = UploadedFile::fake()->createWithContent('fake.jpg', 'not-an-image', 'image/jpeg');
        $this->actingAs($editor, 'web')
            ->from(route('admin.media.index'))
            ->post(route('admin.media.store'), ['file' => $corrupted])
            ->assertRedirect(route('admin.media.index'))
            ->assertSessionHasErrors('file');

        $oversized = UploadedFile::fake()->create('too-big.png', 5121, 'image/png');
        $this->actingAs($editor, 'web')
            ->from(route('admin.media.index'))
            ->post(route('admin.media.store'), ['file' => $oversized])
            ->assertRedirect(route('admin.media.index'))
            ->assertSessionHasErrors('file');

        $unsupported = UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf');
        $this->actingAs($editor, 'web')
            ->from(route('admin.media.index'))
            ->post(route('admin.media.store'), ['file' => $unsupported])
            ->assertRedirect(route('admin.media.index'))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Media::count());
    }

    public function test_author_cannot_view_delete_or_restore_other_users_media_by_url_id(): void
    {
        $author = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);
        $otherAuthor = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);

        $otherMedia = Media::factory()->create([
            'uploaded_by' => $otherAuthor->id,
            'original_name' => 'milik-orang-lain.png',
        ]);
        Storage::disk($otherMedia->disk)->put($otherMedia->path, 'image-bytes');

        $this->actingAs($author, 'web')
            ->get(route('admin.media.index'))
            ->assertOk()
            ->assertDontSeeText('milik-orang-lain.png');

        $this->actingAs($author, 'web')
            ->get(route('admin.media.file', ['id' => $otherMedia->id]))
            ->assertForbidden();

        $this->actingAs($author, 'web')
            ->delete(route('admin.media.destroy', ['id' => $otherMedia->id]))
            ->assertForbidden();

        $otherMedia->delete();

        $this->actingAs($author, 'web')
            ->post(route('admin.media.restore', ['id' => $otherMedia->id]))
            ->assertForbidden();
    }

    public function test_soft_delete_keeps_physical_file_hides_cover_option_and_restore_makes_it_available(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $file = UploadedFile::fake()->createWithContent('cover-artikel.jpg', $this->minimalJpegBinary());

        $this->actingAs($editor, 'web')->post(route('admin.media.store'), ['file' => $file]);
        $media = Media::firstOrFail();

        $indexResponse = $this->actingAs($editor, 'web')->get(route('admin.media.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('<details class="inline-confirm">', false);

        $this->actingAs($editor, 'web')
            ->get(route('admin.media.file', ['id' => $media->id]))
            ->assertOk();

        $this->actingAs($editor, 'web')
            ->delete(route('admin.media.destroy', ['id' => $media->id]))
            ->assertRedirect(route('admin.media.index'));

        $this->assertSoftDeleted('media', ['id' => $media->id]);
        Storage::disk($media->disk)->assertExists($media->path);

        $this->actingAs($editor, 'web')
            ->get(route('admin.posts.create'))
            ->assertDontSeeText('cover-artikel.jpg');

        $this->actingAs($editor, 'web')
            ->get(route('admin.media.index', ['trash' => 1]))
            ->assertOk()
            ->assertSeeText('cover-artikel.jpg');

        $this->actingAs($editor, 'web')
            ->post(route('admin.media.restore', ['id' => $media->id]))
            ->assertRedirect(route('admin.media.index', ['trash' => 1]));

        $this->assertNotSoftDeleted('media', ['id' => $media->id]);

        $this->actingAs($editor, 'web')
            ->get(route('admin.posts.create'))
            ->assertSeeText('cover-artikel.jpg');
    }

    private function minimalJpegBinary(): string
    {
        return base64_decode(
            '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////'
            .'wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='
        );
    }

    private function minimalPngBinary(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );
    }
}
