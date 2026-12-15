<?php

namespace Tests\Feature\Authorization;

use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyAndScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_all_resources_including_users(): void
    {
        $admin = User::factory()->admin()->create();
        $otherUser = User::factory()->author()->create();
        $post = Post::factory()->for($otherUser, 'author')->create();
        $page = Page::factory()->for($otherUser, 'author')->create();
        $category = Category::factory()->create();
        $tag = Tag::factory()->create();
        $media = Media::factory()->for($otherUser, 'uploader')->create();

        foreach (['viewAny', 'create'] as $ability) {
            $this->assertTrue($admin->can($ability, Post::class));
            $this->assertTrue($admin->can($ability, Page::class));
            $this->assertTrue($admin->can($ability, Category::class));
            $this->assertTrue($admin->can($ability, Tag::class));
            $this->assertTrue($admin->can($ability, Media::class));
            $this->assertTrue($admin->can($ability, User::class));
        }

        foreach (['view', 'update', 'publish', 'delete', 'restore'] as $ability) {
            $this->assertTrue($admin->can($ability, $post));
            $this->assertTrue($admin->can($ability, $page));
        }

        foreach (['view', 'update', 'delete', 'restore'] as $ability) {
            $this->assertTrue($admin->can($ability, $category));
            $this->assertTrue($admin->can($ability, $tag));
        }

        foreach (['view', 'delete', 'restore'] as $ability) {
            $this->assertTrue($admin->can($ability, $media));
        }

        foreach (['view', 'update'] as $ability) {
            $this->assertTrue($admin->can($ability, $otherUser));
        }

        $this->assertFalse($admin->can('delete', $otherUser));
        $this->assertFalse($admin->can('forceDelete', $post));
        $this->assertFalse($admin->can('forceDelete', $page));
        $this->assertFalse($admin->can('forceDelete', $category));
        $this->assertFalse($admin->can('forceDelete', $tag));
        $this->assertFalse($admin->can('forceDelete', $media));
    }

    public function test_editor_can_manage_content_taxonomies_and_media_but_not_users(): void
    {
        $editor = User::factory()->editor()->create();
        $otherUser = User::factory()->author()->create();
        $post = Post::factory()->for($otherUser, 'author')->create();
        $page = Page::factory()->for($otherUser, 'author')->create();
        $category = Category::factory()->create();
        $tag = Tag::factory()->create();
        $media = Media::factory()->for($otherUser, 'uploader')->create();

        foreach (['view', 'update', 'publish', 'delete', 'restore'] as $ability) {
            $this->assertTrue($editor->can($ability, $post));
            $this->assertTrue($editor->can($ability, $page));
        }

        foreach (['view', 'update', 'delete', 'restore'] as $ability) {
            $this->assertTrue($editor->can($ability, $category));
            $this->assertTrue($editor->can($ability, $tag));
        }

        foreach (['view', 'delete', 'restore'] as $ability) {
            $this->assertTrue($editor->can($ability, $media));
        }

        $this->assertFalse($editor->can('forceDelete', $post));
        $this->assertFalse($editor->can('forceDelete', $page));
        $this->assertFalse($editor->can('forceDelete', $category));
        $this->assertFalse($editor->can('forceDelete', $tag));
        $this->assertFalse($editor->can('forceDelete', $media));

        $this->assertFalse($editor->can('viewAny', User::class));
        $this->assertFalse($editor->can('create', User::class));
        $this->assertFalse($editor->can('view', $otherUser));
        $this->assertFalse($editor->can('update', $otherUser));
        $this->assertFalse($editor->can('delete', $otherUser));
    }

    public function test_author_can_only_manage_own_posts_pages_and_media(): void
    {
        $author = User::factory()->author()->create();
        $otherAuthor = User::factory()->author()->create();

        $ownPost = Post::factory()->for($author, 'author')->create();
        $otherPost = Post::factory()->for($otherAuthor, 'author')->create();

        $ownPage = Page::factory()->for($author, 'author')->create();
        $otherPage = Page::factory()->for($otherAuthor, 'author')->create();

        $ownMedia = Media::factory()->for($author, 'uploader')->create();
        $otherMedia = Media::factory()->for($otherAuthor, 'uploader')->create();

        $category = Category::factory()->create();
        $tag = Tag::factory()->create();

        $this->assertTrue($author->can('viewAny', Post::class));
        $this->assertTrue($author->can('create', Post::class));
        $this->assertTrue($author->can('viewAny', Page::class));
        $this->assertTrue($author->can('create', Page::class));
        $this->assertTrue($author->can('viewAny', Media::class));
        $this->assertTrue($author->can('create', Media::class));

        foreach (['view', 'update', 'publish', 'delete', 'restore'] as $ability) {
            $this->assertTrue($author->can($ability, $ownPost));
            $this->assertFalse($author->can($ability, $otherPost));
            $this->assertTrue($author->can($ability, $ownPage));
            $this->assertFalse($author->can($ability, $otherPage));
        }

        foreach (['view', 'delete', 'restore'] as $ability) {
            $this->assertTrue($author->can($ability, $ownMedia));
            $this->assertFalse($author->can($ability, $otherMedia));
        }

        $this->assertFalse($author->can('forceDelete', $ownPost));
        $this->assertFalse($author->can('forceDelete', $ownPage));
        $this->assertFalse($author->can('forceDelete', $ownMedia));

        foreach (['viewAny', 'create'] as $ability) {
            $this->assertFalse($author->can($ability, Category::class));
            $this->assertFalse($author->can($ability, Tag::class));
            $this->assertFalse($author->can($ability, User::class));
        }

        $this->assertFalse($author->can('view', $category));
        $this->assertFalse($author->can('update', $category));
        $this->assertFalse($author->can('delete', $category));
        $this->assertFalse($author->can('view', $tag));
        $this->assertFalse($author->can('update', $tag));
        $this->assertFalse($author->can('delete', $tag));
        $this->assertFalse($author->can('view', $otherAuthor));
    }

    public function test_inactive_users_are_denied_all_policies_regardless_of_role(): void
    {
        $inactiveAdmin = User::factory()->admin()->inactive()->create();
        $inactiveEditor = User::factory()->editor()->inactive()->create();
        $inactiveAuthor = User::factory()->author()->inactive()->create();

        $post = Post::factory()->for($inactiveAuthor, 'author')->create();
        $page = Page::factory()->for($inactiveAuthor, 'author')->create();
        $media = Media::factory()->for($inactiveAuthor, 'uploader')->create();
        $category = Category::factory()->create();
        $tag = Tag::factory()->create();

        foreach ([$inactiveAdmin, $inactiveEditor, $inactiveAuthor] as $user) {
            $this->assertFalse($user->can('viewAny', Post::class));
            $this->assertFalse($user->can('view', $post));
            $this->assertFalse($user->can('update', $post));
            $this->assertFalse($user->can('publish', $post));
            $this->assertFalse($user->can('view', $page));
            $this->assertFalse($user->can('delete', $media));
            $this->assertFalse($user->can('view', $category));
            $this->assertFalse($user->can('view', $tag));
            $this->assertFalse($user->can('viewAny', User::class));
        }
    }

    public function test_visible_to_scopes_restrict_authors_and_inactive_users(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->editor()->create();
        $author = User::factory()->author()->create();
        $otherAuthor = User::factory()->author()->create();
        $inactiveAuthor = User::factory()->author()->inactive()->create();

        $ownPost = Post::factory()->for($author, 'author')->create(['cover_media_id' => null]);
        $otherPost = Post::factory()->for($otherAuthor, 'author')->create(['cover_media_id' => null]);
        $inactivePost = Post::factory()->for($inactiveAuthor, 'author')->create(['cover_media_id' => null]);

        $ownPage = Page::factory()->for($author, 'author')->create();
        $otherPage = Page::factory()->for($otherAuthor, 'author')->create();

        $ownMedia = Media::factory()->for($author, 'uploader')->create();
        $otherMedia = Media::factory()->for($otherAuthor, 'uploader')->create();

        $this->assertCount(3, Post::query()->visibleTo($admin)->get());
        $this->assertCount(3, Post::query()->visibleTo($editor)->get());
        $this->assertEquals([$ownPost->id], Post::query()->visibleTo($author)->pluck('id')->all());
        $this->assertCount(0, Post::query()->visibleTo($inactiveAuthor)->get());

        $this->assertCount(2, Page::query()->visibleTo($admin)->get());
        $this->assertCount(2, Page::query()->visibleTo($editor)->get());
        $this->assertEquals([$ownPage->id], Page::query()->visibleTo($author)->pluck('id')->all());
        $this->assertCount(0, Page::query()->visibleTo($inactiveAuthor)->get());

        $this->assertCount(2, Media::query()->visibleTo($admin)->get());
        $this->assertCount(2, Media::query()->visibleTo($editor)->get());
        $this->assertEquals([$ownMedia->id], Media::query()->visibleTo($author)->pluck('id')->all());
        $this->assertCount(0, Media::query()->visibleTo($inactiveAuthor)->get());

        $this->assertNotEquals($ownPost->id, $otherPost->id);
        $this->assertNotEquals($ownPost->id, $inactivePost->id);
        $this->assertNotEquals($ownPage->id, $otherPage->id);
        $this->assertNotEquals($ownMedia->id, $otherMedia->id);
    }
}
