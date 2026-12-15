<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostAndPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_relations_and_nullable_fields_work(): void
    {
        $author = User::factory()->author()->create();
        $category = Category::factory()->create();
        $coverMedia = Media::factory()->for($author, 'uploader')->create();
        $tags = Tag::factory()->count(2)->create();

        $post = Post::factory()
            ->published()
            ->for($author, 'author')
            ->for($category, 'category')
            ->for($coverMedia, 'coverMedia')
            ->create();

        $post->tags()->attach($tags->pluck('id'));

        $freshPost = $post->fresh(['author', 'category', 'coverMedia', 'tags']);

        $this->assertSame(ContentStatus::Published, $freshPost->status);
        $this->assertNotNull($freshPost->published_at);
        $this->assertTrue($freshPost->author->is($author));
        $this->assertTrue($freshPost->category->is($category));
        $this->assertTrue($freshPost->coverMedia->is($coverMedia));
        $this->assertCount(2, $freshPost->tags);

        $this->assertTrue($author->posts->contains($freshPost));
        $this->assertTrue($category->posts->contains($freshPost));
        $this->assertTrue($coverMedia->coverPosts->contains($freshPost));
        $this->assertTrue($tags->first()->posts->contains($freshPost));

        $minimalPost = Post::factory()->for($author, 'author')->create([
            'category_id' => null,
            'cover_media_id' => null,
            'excerpt' => null,
        ]);

        $this->assertNull($minimalPost->category_id);
        $this->assertNull($minimalPost->cover_media_id);
        $this->assertNull($minimalPost->excerpt);
        $this->assertSame(ContentStatus::Draft, $minimalPost->status);
    }

    public function test_page_relations_and_statuses_work(): void
    {
        $editor = User::factory()->editor()->create();

        $draftPage = Page::factory()->draft()->for($editor, 'author')->create();
        $publishedPage = Page::factory()->published()->for($editor, 'author')->create();

        $this->assertSame(ContentStatus::Draft, $draftPage->status);
        $this->assertNull($draftPage->published_at);

        $this->assertSame(ContentStatus::Published, $publishedPage->status);
        $this->assertNotNull($publishedPage->published_at);
        $this->assertTrue($publishedPage->author->is($editor));
        $this->assertTrue($editor->pages->contains($publishedPage));
    }

    public function test_draft_post_and_page_can_be_saved_without_body(): void
    {
        $author = User::factory()->author()->create();

        $draftPost = Post::create([
            'author_id' => $author->id,
            'title' => 'Draft Tanpa Isi',
            'slug' => 'draft-tanpa-isi',
            'body' => null,
            'status' => ContentStatus::Draft,
        ]);

        $draftPage = Page::create([
            'author_id' => $author->id,
            'title' => 'Halaman Draft Tanpa Isi',
            'slug' => 'halaman-draft-tanpa-isi',
            'body' => null,
            'status' => ContentStatus::Draft,
        ]);

        $this->assertNull($draftPost->fresh()->body);
        $this->assertSame(ContentStatus::Draft, $draftPost->fresh()->status);
        $this->assertNull($draftPage->fresh()->body);
        $this->assertSame(ContentStatus::Draft, $draftPage->fresh()->status);
    }

    public function test_post_and_page_slugs_remain_unique_when_soft_deleted(): void
    {
        $author = User::factory()->author()->create();
        $category = Category::factory()->create();
        $coverMedia = Media::factory()->for($author, 'uploader')->create();

        $post = Post::factory()
            ->for($author, 'author')
            ->for($category, 'category')
            ->for($coverMedia, 'coverMedia')
            ->create(['slug' => 'artikel-pertama']);
        $post->delete();
        $this->assertSoftDeleted('posts', ['id' => $post->id]);

        try {
            Post::create([
                'author_id' => $author->id,
                'category_id' => $category->id,
                'cover_media_id' => $coverMedia->id,
                'title' => 'Artikel Duplikat',
                'slug' => 'artikel-pertama',
                'body' => 'Isi artikel duplikat.',
                'status' => ContentStatus::Draft,
            ]);
            $this->fail('Expected QueryException when reusing soft-deleted post slug.');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->errorInfo[0] ?? null);
            $this->assertSame(1062, $exception->errorInfo[1] ?? null);
            $this->assertStringContainsString('posts_slug_unique', $exception->getMessage());
        }

        $page = Page::factory()->for($author, 'author')->create(['slug' => 'tentang-kami']);
        $page->delete();
        $this->assertSoftDeleted('pages', ['id' => $page->id]);

        try {
            Page::create([
                'author_id' => $author->id,
                'title' => 'Halaman Duplikat',
                'slug' => 'tentang-kami',
                'body' => 'Isi halaman duplikat.',
                'status' => ContentStatus::Draft,
            ]);
            $this->fail('Expected QueryException when reusing soft-deleted page slug.');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->errorInfo[0] ?? null);
            $this->assertSame(1062, $exception->errorInfo[1] ?? null);
            $this->assertStringContainsString('pages_slug_unique', $exception->getMessage());
        }
    }

    public function test_post_and_page_can_be_soft_deleted_and_restored_with_relations_intact(): void
    {
        $author = User::factory()->author()->create();
        $category = Category::factory()->create();
        $coverMedia = Media::factory()->for($author, 'uploader')->create();
        $tag = Tag::factory()->create();

        $post = Post::factory()
            ->for($author, 'author')
            ->for($category, 'category')
            ->for($coverMedia, 'coverMedia')
            ->create();
        $post->tags()->attach($tag->id);

        $page = Page::factory()->for($author, 'author')->create();

        $post->delete();
        $page->delete();

        $this->assertSoftDeleted('posts', ['id' => $post->id]);
        $this->assertSoftDeleted('pages', ['id' => $page->id]);

        $post->restore();
        $page->restore();

        $restoredPost = Post::with(['author', 'category', 'coverMedia', 'tags'])->findOrFail($post->id);
        $restoredPage = Page::with('author')->findOrFail($page->id);

        $this->assertNull($restoredPost->deleted_at);
        $this->assertTrue($restoredPost->author->is($author));
        $this->assertTrue($restoredPost->category->is($category));
        $this->assertTrue($restoredPost->coverMedia->is($coverMedia));
        $this->assertTrue($restoredPost->tags->contains($tag));

        $this->assertNull($restoredPage->deleted_at);
        $this->assertTrue($restoredPage->author->is($author));
    }

    public function test_post_tag_pivot_prevents_duplicate_pairs(): void
    {
        $post = Post::factory()->create();
        $tag = Tag::factory()->create();

        $post->tags()->attach($tag->id);

        $this->expectException(QueryException::class);

        DB::table('post_tag')->insert([
            'post_id' => $post->id,
            'tag_id' => $tag->id,
        ]);
    }
}
