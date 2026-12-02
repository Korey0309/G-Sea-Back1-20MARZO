<?php

namespace Tests\Feature;

use App\Models\IntegrationApiKey;
use App\Models\Tramite;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ListadosFoliosApiTest extends TestCase
{
    use RefreshDatabase;

    private string $plainKey;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = User::query()->create([
            'name' => 'Owner',
            'email' => 'owner-folios@test.com',
            'password' => Hash::make('secret'),
        ]);

        $this->workspace = Workspace::query()->create([
            'nombre' => 'Promotoria Test',
            'owner_id' => $owner->id,
            'slug' => 'promotoria-test-folios',
        ]);

        $other = Workspace::query()->create([
            'nombre' => 'Otro WS',
            'owner_id' => $owner->id,
            'slug' => 'otro-ws-folios',
        ]);

        Tramite::query()->create([
            'workspace_id' => $this->workspace->id,
            'folio' => 'F-OK',
            'etapa' => 'Revisión',
            'semaforo' => 'verde',
            'nombre_agente' => 'Ana',
            'observaciones' => 'SECRETO',
        ]);
        Tramite::query()->create([
            'workspace_id' => $other->id,
            'folio' => 'F-AJENO',
            'etapa' => 'Cerrado',
            'semaforo' => 'rojo',
        ]);

        $issued = IntegrationApiKey::issue(
            (int) $this->workspace->id,
            'Test key',
            [IntegrationApiKey::ABILITY_LISTADOS_FOLIOS]
        );
        $this->plainKey = $issued['plain'];
    }

    public function test_requiere_api_key(): void
    {
        $this->getJson('/api/v1/listados/folios')
            ->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_lista_solo_folios_del_workspace_de_la_key(): void
    {
        $res = $this->getJson('/api/v1/listados/folios', [
            'X-API-Key' => $this->plainKey,
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.folio', 'F-OK');

        $this->assertArrayNotHasKey('observaciones', $res->json('data.0'));
        $this->assertArrayNotHasKey('id', $res->json('data.0'));
        $this->assertArrayNotHasKey('workspace_id', $res->json('data.0'));
    }

    public function test_key_sin_ability_devuelve_403(): void
    {
        $issued = IntegrationApiKey::issue((int) $this->workspace->id, 'Sin ability', ['otra.cosa']);

        $this->getJson('/api/v1/listados/folios', [
            'X-API-Key' => $issued['plain'],
        ])->assertStatus(403);
    }
}
