<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_detail_pages_only_show_published_non_trashed_non_future_content(): void
    {
        $author = User::factory()->author()->create(['name' => 'Penulis Publik']);

        $publishedPost = Post::factory()->for($author, 'author')->create([
            'title' => 'Artikel Publik Utama',
            'slug' => 'artikel-publik-utama',
            'body' => "Paragraf pertama.\n<script>alert('xss')</script>",
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinute(),
            'category_id' => null,
            'cover_media_id' => null,
        ]);

        $draftPost = Post::factory()->draft()->for($author, 'author')->create([
            'title' => 'Artikel Draft Rahasia',
            'slug' => 'artikel-draft-rahasia',
            'category_id' => null,
            'cover_media_id' => null,
        ]);

        $futurePost = Post::factory()->for($author, 'author')->create([
            'title' => 'Artikel Masa Depan',
            'slug' => 'artikel-masa-depan',
            'status' => ContentStatus::Published,
            'published_at' => now()->addDay(),
            'category_id' => null,
            'cover_media_id' => null,
        ]);

        $trashedPost = Post::factory()->for($author, 'author')->create([
            'title' => 'Artikel Di Trash',
            'slug' => 'artikel-di-trash',
            'status' => ContentStatus::Published,
            'published_at' => now()->subHour(),
            'category_id' => null,
            'cover_media_id' => null,
        ]);
        $trashedPost->delete();

        $publishedPage = Page::factory()->for($author, 'author')->create([
            'title' => 'Tentang CMS',
            'slug' => 'tentang-cms',
            'body' => "Info halaman.\n<b>Bold Escaped</b>",
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinute(),
        ]);

        $draftPage = Page::factory()->draft()->for($author, 'author')->create([
            'title' => 'Halaman Draft',
            'slug' => 'halaman-draft',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee($publishedPost->title)
            ->assertSee($publishedPage->title)
            ->assertDontSee($draftPost->title)
            ->assertDontSee($futurePost->title)
            ->assertDontSee($trashedPost->title);

        $this->get('/artikel')
            ->assertOk()
            ->assertSee($publishedPost->title)
            ->assertDontSee($draftPost->title)
            ->assertDontSee($futurePost->title)
            ->assertDontSee($trashedPost->title);

        $this->get("/artikel/{$publishedPost->slug}")
            ->assertOk()
            ->assertSee($publishedPost->title)
            ->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false)
            ->assertDontSee("<script>alert('xss')</script>", false)
            ->assertSee('Gambar sampul tidak tersedia untuk artikel ini.');

        $this->get("/artikel/{$draftPost->slug}")->assertNotFound()->assertSee('Halaman Tidak Ditemukan');
        $this->get("/artikel/{$futurePost->slug}")->assertNotFound();
        $this->get("/artikel/{$trashedPost->slug}")->assertNotFound();
        $this->get('/artikel/tidak-ada')->assertNotFound();

        $this->get("/halaman/{$publishedPage->slug}")
            ->assertOk()
            ->assertSee($publishedPage->title)
            ->assertSee('&lt;b&gt;Bold Escaped&lt;/b&gt;', false)
            ->assertDontSee('<b>Bold Escaped</b>', false);

        $this->get("/halaman/{$draftPage->slug}")->assertNotFound();
        $this->get('/halaman/tidak-ada')->assertNotFound();
    }

    public function test_articles_search_filters_and_pagination_work(): void
    {
        $tech = Category::factory()->create(['name' => 'Teknologi', 'slug' => 'teknologi']);
        $news = Category::factory()->create(['name' => 'Berita', 'slug' => 'berita']);
        $laravelTag = Tag::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);

        $match1 = Post::factory()->create([
            'title' => 'Panduan Laravel Pertama',
            'slug' => 'panduan-laravel-pertama',
            'category_id' => $tech->id,
            'cover_media_id' => null,
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinutes(10),
        ]);
        $match1->tags()->attach($laravelTag->id);

        $match2 = Post::factory()->create([
            'title' => 'Panduan Laravel Kedua',
            'slug' => 'panduan-laravel-kedua',
            'category_id' => $tech->id,
            'cover_media_id' => null,
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinutes(5),
        ]);
        $match2->tags()->attach($laravelTag->id);

        $other = Post::factory()->create([
            'title' => 'Berita Harian',
            'slug' => 'berita-harian',
            'category_id' => $news->id,
            'cover_media_id' => null,
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinute(),
        ]);

        $this->get('/artikel?search=Laravel&category=teknologi&tag=laravel&per_page=1')
            ->assertOk()
            ->assertSee($match2->title)
            ->assertDontSee($match1->title)
            ->assertDontSee($other->title)
            ->assertSee('rel="next"', false);

        $this->get('/artikel?search=Laravel&category=teknologi&tag=laravel&per_page=1&page=2')
            ->assertOk()
            ->assertSee($match1->title)
            ->assertDontSee($match2->title);

        $this->get('/artikel?search[]=x&category[]=y&tag[]=z')->assertOk();

        $this->get('/artikel?search=tidak-cocok-sama-sekali')
            ->assertOk()
            ->assertSee('Artikel tidak ditemukan');
    }

    public function test_trashed_relations_are_hidden_and_cover_image_has_alt_text(): void
    {
        $category = Category::factory()->create(['name' => 'Kategori Aktif', 'slug' => 'kategori-aktif']);
        $tag = Tag::factory()->create(['name' => 'Tag Aktif', 'slug' => 'tag-aktif']);
        $cover = Media::factory()->create();

        $post = Post::factory()->create([
            'title' => 'Artikel Dengan Sampul',
            'slug' => 'artikel-dengan-sampul',
            'category_id' => $category->id,
            'cover_media_id' => $cover->id,
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinute(),
        ]);
        $post->tags()->attach($tag->id);

        $this->get("/artikel/{$post->slug}")
            ->assertOk()
            ->assertSee('alt="Artikel Dengan Sampul"', false)
            ->assertSee("/api/v1/media/{$cover->id}/file")
            ->assertSee('Kategori Aktif')
            ->assertSee('#Tag Aktif');

        $category->delete();
        $tag->delete();
        $cover->delete();

        $this->get("/artikel/{$post->slug}")
            ->assertOk()
            ->assertDontSee("/api/v1/media/{$cover->id}/file")
            ->assertSee('Gambar sampul tidak tersedia untuk artikel ini.')
            ->assertDontSee('Kategori Aktif')
            ->assertDontSee('#Tag Aktif');
    }

    public function test_title_and_meta_description_escape_xss_payloads(): void
    {
        $post = Post::factory()->create([
            'title' => "</title><script>alert('title')</script>",
            'slug' => 'uji-xss-metadata',
            'excerpt' => "\"><script>alert('excerpt')</script>",
            'body' => 'Isi artikel aman.',
            'category_id' => null,
            'cover_media_id' => null,
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinute(),
        ]);

        $page = Page::factory()->create([
            'title' => "</title><script>alert('page-title')</script>",
            'slug' => 'uji-xss-halaman',
            'body' => 'Isi halaman aman.',
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinute(),
        ]);

        $this->get("/artikel/{$post->slug}")
            ->assertOk()
            ->assertDontSee("</title><script>alert('title')</script>", false)
            ->assertDontSee("\"><script>alert('excerpt')</script>", false)
            ->assertSee('&lt;/title&gt;&lt;script&gt;alert(&#039;title&#039;)&lt;/script&gt;', false)
            ->assertSee('&quot;&gt;&lt;script&gt;alert(&#039;excerpt&#039;)&lt;/script&gt;', false);

        $this->get("/halaman/{$page->slug}")
            ->assertOk()
            ->assertDontSee("</title><script>alert('page-title')</script>", false)
            ->assertSee('&lt;/title&gt;&lt;script&gt;alert(&#039;page-title&#039;)&lt;/script&gt;', false);
    }

    public function test_public_pages_index_exposes_all_published_pages_beyond_six_and_hides_draft_or_trashed(): void
    {
        $pages = Page::factory()->count(13)->sequence(
            fn ($sequence) => [
                'title' => sprintf('Halaman Publik %02d', $sequence->index + 1),
                'slug' => sprintf('halaman-publik-%02d', $sequence->index + 1),
                'status' => ContentStatus::Published,
                'published_at' => now()->subMinute(),
            ]
        )->create();

        $draftPage = Page::factory()->draft()->create(['title' => 'Halaman Draft Tersembunyi']);
        $trashedPage = Page::factory()->create([
            'title' => 'Halaman Trash Tersembunyi',
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinute(),
        ]);
        $trashedPage->delete();

        $this->get('/')
            ->assertOk()
            ->assertSee('Lihat Semua Halaman')
            ->assertSee('href="'.route('public.pages.index').'"', false);

        $this->get('/halaman')
            ->assertOk()
            ->assertSee($pages->first()->title)
            ->assertDontSee($pages->last()->title)
            ->assertDontSee($draftPage->title)
            ->assertDontSee($trashedPage->title)
            ->assertSee('rel="next"', false);

        $this->get('/halaman?page=2')
            ->assertOk()
            ->assertSee($pages->last()->title)
            ->assertDontSee($draftPage->title)
            ->assertDontSee($trashedPage->title);
    }
}
