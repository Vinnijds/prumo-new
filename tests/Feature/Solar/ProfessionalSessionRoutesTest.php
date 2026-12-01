<?php

namespace Tests\Feature\Solar;

use App\Support\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Toda rota do app restrita ao profissional precisa estar num endereço da sessão do profissional
 * (Portal::sessionArea = 'pro'). Fora dela o navegador manda o cookie do cliente, o profissional
 * aparece deslogado e o formulário não salva (foi o que aconteceu com os dados do veículo).
 */
class ProfessionalSessionRoutesTest extends TestCase
{
    public function test_every_professional_route_uses_the_professional_session()
    {
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            if (!in_array('is_professional', $route->gatherMiddleware(), true)) {
                continue;
            }
            $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
            $this->assertSame('pro', Portal::sessionArea(Request::create('/' . $uri)), "Rota fora da sessão do profissional: /{$uri}");
            $checked++;
        }

        $this->assertGreaterThan(5, $checked);
    }
}
