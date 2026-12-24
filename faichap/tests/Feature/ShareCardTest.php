<?php

namespace Tests\Feature;

use App\Enums\PartnerStatus;
use App\Models\Partner;
use App\Models\Product;
use App\Services\ShareCardGenerator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Cartes de partage 9:16 et page produit partageable (section 4.5). */
class ShareCardTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->dir = storage_path('framework/testing/share-cards');
        File::deleteDirectory($this->dir);
        config(['faichap.share_cards_path' => $this->dir]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function product(string $slug = 'chawarma-poulet'): Product
    {
        return Product::where('slug', $slug)->firstOrFail();
    }

    private function cardUrl(Product $product): string
    {
        return route('product.card', [$product->partner, $product], false);
    }

    public function test_card_is_a_1080x1920_jpeg(): void
    {
        $response = $this->get($this->cardUrl($this->product()))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        [$width, $height, $type] = getimagesize($response->baseResponse->getFile()->getPathname());
        $this->assertSame([1080, 1920, IMAGETYPE_JPEG], [$width, $height, $type]);
    }

    public function test_card_is_cached_and_regenerated_when_the_product_changes(): void
    {
        $cards = app(ShareCardGenerator::class);
        $product = $this->product();

        $first = $cards->path($product);
        $this->assertSame($first, $cards->path($product->fresh())); // même empreinte : pas de régénération

        $product->update(['public_price' => 1700]);
        $second = $cards->path($product->fresh());

        $this->assertNotSame($first, $second);
        $this->assertFileDoesNotExist($first); // l'ancienne version est supprimée
        $this->assertCount(1, glob($this->dir.'/'.$product->id.'-*.jpg'));
    }

    public function test_long_names_still_render(): void
    {
        $product = $this->product();
        $product->update(['name' => 'Grande assiette de riz au gras, poulet braisé, alloco, salade et sauce piment maison du chef']);

        $this->get($this->cardUrl($product->fresh()))->assertOk();
    }

    public function test_download_variant_is_an_attachment(): void
    {
        $this->get($this->cardUrl($this->product()).'?telecharger=1')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=faichap-jojo-chawarma-poulet.jpg');
    }

    public function test_hidden_products_and_inactive_partners_have_no_card(): void
    {
        $hidden = Product::where('status', 'masque')->firstOrFail();
        $this->get($this->cardUrl($hidden))->assertNotFound();

        $product = $this->product();
        $product->partner->update(['status' => PartnerStatus::Suspendu]);
        $this->get($this->cardUrl($product))->assertNotFound();
    }

    public function test_product_must_belong_to_the_partner_in_the_url(): void
    {
        $other = Partner::where('slug', 'ola')->first();
        $this->get("/r/{$other->slug}/chawarma-poulet/carte.jpg")->assertNotFound();
        $this->get("/r/{$other->slug}/chawarma-poulet")->assertNotFound();
    }

    public function test_product_page_exposes_open_graph_preview(): void
    {
        $product = $this->product();

        $this->get(route('product', [$product->partner, $product]))
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.route('product.card', [$product->partner, $product]).'">', false)
            ->assertSee('<meta property="og:title" content="Chawarma poulet — Jojo Grill">', false)
            ->assertSee('Partager l’image');
    }
}
