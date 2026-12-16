<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicContentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_endpoints_only_expose_published_non_trashed_non_future_content(): void
    {
        $author = User::factory()->author()->create(['name' => 'Penulis Publik']);

        $publishedPost = Post::factory()->for($author, 'author')->create([
            'title' => 'Artikel Terbit',
            'slug' => 'artikel-terbit',
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinute(),
            'category_id' => null,
            'cover_media_id' => null,
        ]);

        $draftPost = Post::factory()->draft()->for($author, 'author')->create([
            'slug' => 'artikel-draft',
            'category_id' => null,
            'cover_media_id' => null,
        ]);

        $futurePost = Post::factory()->for($author, 'author')->create([
            'slug' => 'artikel-masa-depan',
            'status' => ContentStatus::Published,
            'published_at' => now()->addHour(),
            'category_id' => null,
            'cover_media_id' => null,
        ]);

        $nullDatePublishedPost = Post::factory()->for($author, 'author')->create([
            'slug' => 'artikel-tanpa-tanggal',
            'status' => ContentStatus::Published,
            'published_at' => null,
            'category_id' => null,
            'cover_media_id' => null,
        ]);

        $trashedPost = Post::factory()->for($author, 'author')->create([
            'slug' => 'artikel-trash',
            'status' => ContentStatus::Published,
            'published_at' => now()->subHour(),
            'category_id' => null,
            'cover_media_id' => null,
        ]);
        $trashedPost->delete();

        $publishedPage = Page::factory()->for($author, 'author')->create([
            'title' => 'Halaman Terbit',
            'slug' => 'halaman-terbit',
            'body' => 'Isi halaman biasa',
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinute(),
        ]);

        $draftPage = Page::factory()->draft()->for($author, 'author')->create(['slug' => 'halaman-draft']);
        $futurePage = Page::factory()->for($author, 'author')->create([
            'slug' => 'halaman-masa-depan',
            'status' => ContentStatus::Published,
            'published_at' => now()->addDay(),
        ]);
        $trashedPage = Page::factory()->for($author, 'author')->create([
            'slug' => 'halaman-trash',
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);
        $trashedPage->delete();

        $listResponse = $this->getJson('/api/v1/posts');
        $listResponse->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta'])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $publishedPost->id)
            ->assertJsonPath('data.0.author.name', 'Penulis Publik')
            ->assertJsonMissingPath('data.0.author.email')
            ->assertJsonMissingPath('data.0.author.is_active');

        $this->getJson("/api/v1/posts/{$publishedPost->slug}")
            ->assertOk()
            ->assertJsonPath('data.id', $publishedPost->id);

        $this->getJson("/api/v1/posts/{$draftPost->slug}")->assertNotFound();
        $this->getJson("/api/v1/posts/{$futurePost->slug}")->assertNotFound();
        $this->getJson("/api/v1/posts/{$nullDatePublishedPost->slug}")->assertNotFound();
        $this->getJson("/api/v1/posts/{$trashedPost->slug}")->assertNotFound();

        $this->getJson("/api/v1/pages/{$publishedPage->slug}")
            ->assertOk()
            ->assertJsonPath('data.id', $publishedPage->id)
            ->assertJsonPath('data.body', 'Isi halaman biasa')
            ->assertJsonMissingPath('data.author.email');

        $this->getJson("/api/v1/pages/{$draftPage->slug}")->assertNotFound();
        $this->getJson("/api/v1/pages/{$futurePage->slug}")->assertNotFound();
        $this->getJson("/api/v1/pages/{$trashedPage->slug}")->assertNotFound();
    }

    public function test_public_posts_ordering_filters_and_per_page_clamping_work(): void
    {
        $techCategory = Category::factory()->create(['slug' => 'teknologi']);
        $newsCategory = Category::factory()->create(['slug' => 'berita']);
        $laravelTag = Tag::factory()->create(['slug' => 'laravel']);
        $phpTag = Tag::factory()->create(['slug' => 'php']);

        $olderPost = Post::factory()->create([
            'title' => 'Dasar PHP Modern',
            'slug' => 'dasar-php-modern',
            'category_id' => $newsCategory->id,
            'cover_media_id' => null,
            'status' => ContentStatus::Published,
            'published_at' => now()->subDays(2),
        ]);
        $olderPost->tags()->attach($phpTag->id);

        $newerPost = Post::factory()->create([
            'title' => 'Membangun CMS dengan Laravel',
            'slug' => 'membangun-cms-laravel',
            'category_id' => $techCategory->id,
            'cover_media_id' => null,
            'status' => ContentStatus::Published,
            'published_at' => now()->subHour(),
        ]);
        $newerPost->tags()->attach($laravelTag->id);

        $ordered = $this->getJson('/api/v1/posts?per_page=999');
        $ordered->assertOk()
            ->assertJsonPath('meta.per_page', 50)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newerPost->id)
            ->assertJsonPath('data.1.id', $olderPost->id);

        $this->getJson('/api/v1/posts?search=Laravel')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $newerPost->id);

        $this->getJson('/api/v1/posts?category=teknologi&tag=laravel')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $newerPost->id);

        $this->getJson('/api/v1/posts?search[]=x&category[]=y&tag[]=z')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $paginated = $this->getJson('/api/v1/posts?per_page=1');
        $paginated->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('data.0.id', $newerPost->id);

        $nextUrl = $paginated->json('links.next');
        $this->assertNotNull($nextUrl);
        $this->assertStringContainsString('per_page=1', $nextUrl);

        $this->getJson($nextUrl)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $olderPost->id);
    }

    public function test_trashed_category_tag_and_cover_media_are_hidden_until_restored(): void
    {
        $category = Category::factory()->create(['slug' => 'panduan']);
        $tag = Tag::factory()->create(['slug' => 'tutorial']);
        $coverMedia = Media::factory()->create();

        $post = Post::factory()->create([
            'slug' => 'artikel-dengan-relasi',
            'category_id' => $category->id,
            'cover_media_id' => $coverMedia->id,
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinute(),
        ]);
        $post->tags()->attach($tag->id);

        $category->delete();
        $tag->delete();
        $coverMedia->delete();

        $this->getJson('/api/v1/posts?category=panduan')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/posts?tag=tutorial')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson("/api/v1/posts/{$post->slug}")
            ->assertOk()
            ->assertJsonPath('data.category', null)
            ->assertJsonPath('data.cover_media', null)
            ->assertJsonCount(0, 'data.tags');

        $category->restore();
        $tag->restore();
        $coverMedia->restore();

        $this->getJson('/api/v1/posts?category=panduan&tag=tutorial')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category.id', $category->id)
            ->assertJsonPath('data.0.cover_media.id', $coverMedia->id)
            ->assertJsonPath('data.0.tags.0.id', $tag->id);

        $this->getJson("/api/v1/posts/{$post->slug}")
            ->assertOk()
            ->assertJsonPath('data.category.slug', 'panduan')
            ->assertJsonPath('data.cover_media.id', $coverMedia->id)
            ->assertJsonPath('data.tags.0.slug', 'tutorial');
    }
}
