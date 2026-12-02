<?php

namespace App\Console\Commands;

use App\Models\IntegrationApiKey;
use App\Models\Workspace;
use Illuminate\Console\Command;

class IssueIntegrationApiKeyCommand extends Command
{
    protected $signature = 'gsea:api-key
        {workspace_id : ID del workspace dueño del catálogo}
        {--name=GSEA : Nombre descriptivo}
        {--ability=listados.folios : Ability (puede repetirse)}';

    protected $description = 'Emite una API key de integración (listados externos). Solo se muestra una vez.';

    public function handle(): int
    {
        $workspaceId = (int) $this->argument('workspace_id');
        $workspace = Workspace::query()->find($workspaceId);

        if (! $workspace) {
            $this->error("Workspace {$workspaceId} no existe.");

            return self::FAILURE;
        }

        $abilities = (array) $this->option('ability');
        if ($abilities === []) {
            $abilities = [IntegrationApiKey::ABILITY_LISTADOS_FOLIOS];
        }

        $issued = IntegrationApiKey::issue(
            $workspaceId,
            (string) $this->option('name'),
            $abilities
        );

        $this->info('API key creada. Guárdala ahora; no se vuelve a mostrar.');
        $this->line('workspace: '.$workspace->nombre.' (id '.$workspace->id.')');
        $this->line('name: '.$issued['model']->name);
        $this->line('abilities: '.implode(', ', $abilities));
        $this->newLine();
        $this->warn($issued['plain']);

        return self::SUCCESS;
    }
}
