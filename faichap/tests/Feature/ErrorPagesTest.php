<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Pages d'erreur et page hors connexion : une phrase claire en français et une seule action. */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public static function errors(): array
    {
        return [
            [403, 'Accès réservé', 'Retour à l’accueil'], [404, 'Adresse introuvable', 'Voir les restaurants'], [419, 'Page expirée', 'Réessayer'],
            [429, 'Trop d’essais', 'Réessayer'], [500, 'Petite panne', 'Réessayer'], [503, 'On revient vite', 'Réessayer'],
        ];
    }

    #[DataProvider('errors')]
    public function test_each_error_has_its_page(int $code, string $title, string $action): void
    {
        config(['app.debug' => false]);
        Route::get('/essai-erreur', fn () => abort($code));

        $this->get('/essai-erreur')->assertStatus($code)->assertSee($title)->assertSee($action)->assertSee('/images/entetes/', false);
    }

    public function test_the_way_back_leads_to_the_right_space(): void
    {
        $this->get('/livreur/nulle-part')->assertNotFound()->assertSee('Retour à mes courses');
        $this->get('/nulle-part')->assertNotFound()->assertSee('Voir les restaurants');

        // Un client qui ouvre l'espace livreur n'y est pas renvoyé en boucle.
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('phone', '0163000003')->firstOrFail())
            ->get('/livreur')->assertForbidden()->assertSee('Retour à l’accueil')->assertDontSee('Retour à mes courses');
    }

    public function test_the_retry_link_never_leaves_the_site(): void
    {
        config(['app.debug' => false]);
        Route::post('/essai-erreur', fn () => abort(419));

        $this->post('/essai-erreur', [], ['referer' => 'https://ailleurs.example/piege'])->assertStatus(419)->assertDontSee('ailleurs.example');
        $this->post('/essai-erreur', [], ['referer' => url('/panier')])->assertStatus(419)->assertSee(url('/panier'));
    }

    public function test_the_offline_page_only_uses_files_kept_on_the_phone(): void
    {
        $page = file_get_contents(public_path('hors-ligne.html'));
        $kept = file_get_contents(public_path('sw.js'));

        preg_match_all('/src="([^"]+)"/', $page, $files);
        $this->assertNotEmpty($files[1]);
        foreach ($files[1] as $file) {
            $this->assertFileExists(public_path($file));
            $this->assertStringContainsString("'{$file}'", $kept);
        }
        $this->assertStringNotContainsString('/build/', $page);
    }
}
