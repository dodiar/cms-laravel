<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class PublicLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_starter_page_renders_accessible_layout_and_components(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Lewati ke konten utama')
            ->assertSee('aria-label="Navigasi utama"', false)
            ->assertSee('data-nav-toggle', false)
            ->assertSee('aria-controls="primary-navigation"', false)
            ->assertSee('id="main-content"', false)
            ->assertSee('role="contentinfo"', false);
    }

    public function test_reusable_public_blade_components_render_post_card_pagination_and_ui_states(): void
    {
        $author = User::factory()->author()->create(['name' => 'Penulis Uji']);
        $category = Category::factory()->create(['name' => 'Teknologi']);
        $media = Media::factory()->for($author, 'uploader')->create();

        $post = Post::factory()
            ->for($author, 'author')
            ->for($category, 'category')
            ->for($media, 'coverMedia')
            ->create([
                'title' => 'Artikel Komponen Blade',
                'slug' => 'artikel-komponen-blade',
                'excerpt' => 'Ringkasan komponen Blade publik.',
                'status' => ContentStatus::Published,
                'published_at' => now(),
            ]);

        $paginator = new LengthAwarePaginator(
            collect([$post]),
            25,
            10,
            2,
            ['path' => '/artikel']
        );

        $renderedCard = Blade::render('<x-public.post-card :post="$post" href="/artikel/artikel-komponen-blade" />', [
            'post' => $post->load(['author', 'category', 'coverMedia']),
        ]);

        $this->assertStringContainsString('Artikel Komponen Blade', $renderedCard);
        $this->assertStringContainsString('Teknologi', $renderedCard);
        $this->assertStringContainsString('Penulis Uji', $renderedCard);
        $this->assertStringContainsString("/api/v1/media/{$media->id}/file", $renderedCard);

        $renderedPagination = Blade::render('<x-public.pagination :paginator="$paginator" />', [
            'paginator' => $paginator,
        ]);

        $this->assertStringContainsString('aria-label="Navigasi halaman"', $renderedPagination);
        $this->assertStringContainsString('aria-current="page"', $renderedPagination);
        $this->assertStringContainsString('rel="prev"', $renderedPagination);
        $this->assertStringContainsString('rel="next"', $renderedPagination);

        $renderedAlert = Blade::render('<x-public.alert type="success">Berhasil disimpan.</x-public.alert>');
        $this->assertStringContainsString('alert-success', $renderedAlert);
        $this->assertStringContainsString('Berhasil disimpan.', $renderedAlert);
    }
}
