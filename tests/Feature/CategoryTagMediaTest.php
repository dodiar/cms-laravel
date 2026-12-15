<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Media;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryTagMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_soft_delete_and_restore_work_and_slug_remains_reserved_in_trash(): void
    {
        $category = Category::factory()->create([
            'name' => 'Teknologi',
            'slug' => 'teknologi',
        ]);

        $category->delete();

        $this->assertSoftDeleted('categories', ['id' => $category->id]);

        try {
            Category::factory()->create([
                'name' => 'Teknologi Baru',
                'slug' => 'teknologi',
            ]);
            $this->fail('Expected QueryException when reusing soft-deleted category slug.');
        } catch (QueryException $exception) {
            $this->assertNotEmpty($exception->getMessage());
        }

        $category->restore();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'slug' => 'teknologi',
            'deleted_at' => null,
        ]);
    }

    public function test_tag_soft_delete_and_restore_work_and_slug_remains_reserved_in_trash(): void
    {
        $tag = Tag::factory()->create([
            'name' => 'Laravel',
            'slug' => 'laravel',
        ]);

        $tag->delete();

        $this->assertSoftDeleted('tags', ['id' => $tag->id]);

        try {
            Tag::factory()->create([
                'name' => 'Laravel Lain',
                'slug' => 'laravel',
            ]);
            $this->fail('Expected QueryException when reusing soft-deleted tag slug.');
        } catch (QueryException $exception) {
            $this->assertNotEmpty($exception->getMessage());
        }

        $tag->restore();

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'slug' => 'laravel',
            'deleted_at' => null,
        ]);
    }

    public function test_media_uploader_relationship_and_unique_path_work(): void
    {
        $user = User::factory()->editor()->create();

        $media = Media::factory()->for($user, 'uploader')->create([
            'path' => 'media/banner-utama.png',
        ]);

        $this->assertTrue($media->uploader->is($user));
        $this->assertTrue($user->media->contains($media));

        $this->expectException(QueryException::class);

        Media::factory()->for($user, 'uploader')->create([
            'path' => 'media/banner-utama.png',
        ]);
    }

    public function test_media_soft_delete_and_restore_preserve_physical_file(): void
    {
        Storage::fake('public');

        $path = 'media/dokumen-uji.pdf';
        Storage::disk('public')->put($path, 'dummy-content');

        $media = Media::factory()->create([
            'disk' => 'public',
            'path' => $path,
            'original_name' => 'dokumen-uji.pdf',
            'mime_type' => 'application/pdf',
            'size' => 13,
        ]);

        $media->delete();

        $this->assertSoftDeleted('media', ['id' => $media->id]);
        Storage::disk('public')->assertExists($path);

        $media->restore();

        $this->assertDatabaseHas('media', [
            'id' => $media->id,
            'deleted_at' => null,
        ]);
        Storage::disk('public')->assertExists($path);
    }
}
