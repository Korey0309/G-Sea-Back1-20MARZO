<?php

namespace Database\Seeders;

use App\Models\Tramite;
use App\Models\Workspace;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Semilla de FOLIOS (trámites) fake para pruebas del API /v1/listados/folios.
 *
 * Uso:
 *   php artisan db:seed --class=TramiteFoliosDemoSeeder --force
 *
 * Opcional: WORKSPACE_ID=1 php artisan db:seed --class=TramiteFoliosDemoSeeder --force
 *
 * Idempotente: borra solo filas con observaciones que empiezan por [DEMO-FOLIOS]
 * del workspace indicado (default: id 1 o el primero existente).
 */
class TramiteFoliosDemoSeeder extends Seeder
{
    private const MARKER = '[DEMO-FOLIOS]';

    private const COUNT = 140;

    public function run(): void
    {
        $workspaceId = (int) (env('WORKSPACE_ID') ?: 1);
        $workspace = Workspace::query()->find($workspaceId) ?? Workspace::query()->orderBy('id')->first();

        if (! $workspace) {
            $this->command?->error('No hay workspaces. Crea uno antes de sembrar folios.');

            return;
        }

        Tramite::query()
            ->where('workspace_id', $workspace->id)
            ->where('observaciones', 'like', self::MARKER.'%')
            ->delete();

        $today = Carbon::now('America/Mexico_City')->startOfDay();
        $rows = [];

        foreach ($this->catalog() as $i => $item) {
            if (count($rows) >= self::COUNT) {
                break;
            }

            $diasAlta = (int) ($item['dias_fecha_alta'] ?? max(0, 120 - ($i % 90)));
            $diasEtapa = (int) ($item['dias_etapa_actual'] ?? max(0, $diasAlta - ($i % 12)));
            $fechaAlta = $today->copy()->subDays($diasAlta);
            $fechaMod = $today->copy()->subDays(max(0, $diasEtapa))->setTime(9 + ($i % 8), ($i * 7) % 60, ($i * 3) % 60);

            $etapa = $item['etapa'] ?? 'Envío';
            $estado = $item['estado'] ?? $this->estadoFromEtapa($etapa);
            $semaforo = $item['semaforo'] ?? $this->semaforoFromDias($diasEtapa);

            $cliente = $item['cliente'] ?? 'Cliente demo '.$i;
            $folio = (string) ($item['folio'] ?? $this->fakeFolio($i, $fechaAlta));

            $rows[] = [
                'workspace_id' => $workspace->id,
                'folio' => $folio,
                'tipo' => $item['tipo'] ?? null,
                'tipo_tramite' => $item['tipo_tramite'] ?? null,
                'etapa' => $etapa,
                'estado' => $estado,
                'nombre_agente' => $item['nombre_agente'] ?? null,
                'ramo' => $item['ramo'] ?? null,
                'subramo' => $item['subramo'] ?? null,
                'poliza_referencia' => $this->clip($item['poliza_referencia'] ?? null, 100),
                'fecha_alta' => $fechaAlta->toDateString(),
                'fecha_ultima_modificacion' => $fechaMod->toDateTimeString(),
                'observaciones' => self::MARKER.' '.$cliente,
                'aseguradora' => $item['aseguradora'] ?? null,
                'dias_fecha_alta' => (string) $diasAlta,
                'dias_etapa_actual' => (string) $diasEtapa,
                'semaforo' => $semaforo,
                'centro_emisor' => $item['centro_emisor'] ?? 'Mérida',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Rellenar hasta COUNT con inventados aleatorios si el catálogo corto.
        $extra = 0;
        while (count($rows) < self::COUNT) {
            $rows[] = $this->inventRow($workspace->id, count($rows) + $extra, $today);
            $extra++;
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            Tramite::query()->insert($chunk);
        }

        $this->command?->info(sprintf(
            'Insertados %d folios demo en workspace #%d (%s).',
            count($rows),
            $workspace->id,
            $workspace->name ?? $workspace->slug ?? 'n/a'
        ));
    }

    /**
     * Combinaciones inspiradas en listados reales (Personas / Autos / Daños) + inventados.
     *
     * @return list<array<string, mixed>>
     */
    private function catalog(): array
    {
        $agentes = [
            'REY PECH AGENTE DE SEGUROS Y DE FIANZAS SA DE CV',
            'ACRO ASESORIA PATRIMONIAL AGENTE DE SEGUROS Y DE F',
            'GAP AGENTE DE SEGUROS Y DE FIANZAS SA DE CV',
            'OB AGENTE DE SEGUROS Y DE FIANZAS SAPI DE CV',
            'ALEJANDRO DE JESUS CACERES SOLIS',
            'MARTHA CELIA ESQUIVEL SOLIS',
            'MARIA JESUS CEBALLOS ESCALANTE',
            'BEATRIZ EUGENIA DEL SAGRADO CORAZON CORRALES MENDE',
            'AMRS Y ASOCIADOS AGENTE DE SEGUROS',
            'JOSE LUIS OLVERA CABALLERO',
            'KARINA DEL CARMEN GONZALEZ NUÑEZ',
            'ALEJANDRO VEGA MILKE',
            'REY DIDHIER PECH DIAZ',
            'JOSE VILLANUEVA RIVERA',
            'DIEGO ARCILA GONZALEZ',
        ];

        $centros = ['Mérida', 'Cancún', 'Campeche', 'Villahermosa', 'Ciudad de México', 'San Luis Potosí'];

        $base = [
            // Personas colectivo / individual
            ['folio' => '2741', 'cliente' => 'INDESALUD', 'tipo' => 'Cotización / Emisión Personas Colectivo', 'tipo_tramite' => 'Emisión Póliza nueva', 'etapa' => 'Envío', 'ramo' => 'Personas', 'subramo' => 'Vida Grupo', 'poliza_referencia' => 'INDESALUD JULIO', 'aseguradora' => 'INSIGNIA LIFE', 'dias_fecha_alta' => 45, 'dias_etapa_actual' => 12],
            ['folio' => '683560', 'cliente' => 'RADIAL LLANTAS', 'tipo' => 'Cotización / Emisión Personas Colectivo', 'tipo_tramite' => 'Cotización inicial', 'etapa' => 'Cotización No Aceptada', 'ramo' => 'Personas', 'subramo' => 'Vida Grupo', 'aseguradora' => 'INSIGNIA LIFE', 'dias_fecha_alta' => 86, 'dias_etapa_actual' => 26],
            ['folio' => '2026072012', 'cliente' => 'CENTRO EDUCATIVO XAIL', 'tipo' => 'Cotización / Emisión Personas Colectivo', 'tipo_tramite' => 'Cotización inicial', 'etapa' => 'Cotización No Aceptada', 'ramo' => 'Personas', 'subramo' => 'Vida Grupo', 'aseguradora' => 'INSIGNIA LIFE', 'dias_fecha_alta' => 72, 'dias_etapa_actual' => 26],
            ['folio' => '94302039', 'cliente' => 'LUCIA MORALES BARRAGA', 'tipo' => 'Movimientos Individual', 'tipo_tramite' => 'Tipo A - Rehabilitación', 'etapa' => 'Envío', 'ramo' => 'Personas', 'subramo' => 'Gastos Médicos Mayores', 'poliza_referencia' => '17003Q03', 'aseguradora' => 'AXA', 'dias_fecha_alta' => 60, 'dias_etapa_actual' => 0],
            ['folio' => '290926', 'cliente' => 'ELIZABETH MARTINEZ CARVAJAL', 'tipo' => 'Cotización / Emisión Personas Individual', 'tipo_tramite' => 'Emisión Póliza nueva', 'etapa' => 'Rechazo', 'ramo' => 'Personas', 'subramo' => 'Gastos Médicos Mayores', 'aseguradora' => 'MAPFRE', 'dias_fecha_alta' => 47, 'dias_etapa_actual' => 0],
            ['folio' => '1245944', 'cliente' => 'CECYTEC CAMPECHE', 'tipo' => 'Cotización / Emisión Personas Colectivo', 'tipo_tramite' => 'Cotización Renovación', 'etapa' => 'Cancelación', 'ramo' => 'Personas', 'subramo' => 'Vida Grupo', 'poliza_referencia' => '11101-139101', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 44, 'dias_etapa_actual' => 36],
            ['folio' => '1277126', 'cliente' => 'GILDA BEATRIZ AGUILAR MOGUEL', 'tipo' => 'Movimientos Individual', 'tipo_tramite' => 'Tipo A - Rehabilitación mayor a 45 días', 'etapa' => 'Devolución', 'ramo' => 'Personas', 'subramo' => 'Gastos Médicos Mayores', 'poliza_referencia' => '34102-5839110', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 44, 'dias_etapa_actual' => 37],
            ['folio' => '1276208', 'cliente' => 'FERNANDO FOJO NAVA', 'tipo' => 'Cotización / Emisión Personas Individual', 'tipo_tramite' => 'Emisión Póliza nueva', 'etapa' => 'Rechazo', 'ramo' => 'Personas', 'subramo' => 'Únikuz', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 43, 'dias_etapa_actual' => 2],
            ['folio' => '1279497', 'cliente' => 'COMPRARIS, S.A. DE C.V.', 'tipo' => 'Cotización / Emisión Personas Colectivo', 'tipo_tramite' => 'Cotización inicial', 'etapa' => 'Cotización Elaborada', 'ramo' => 'Personas', 'subramo' => 'GM Colectivo', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 42, 'dias_etapa_actual' => 17],
            ['folio' => '1283789', 'cliente' => 'INDESALUD', 'tipo' => 'Cotización / Emisión Personas Colectivo', 'tipo_tramite' => 'Cotización inicial', 'etapa' => 'Confirmación Cliente', 'ramo' => 'Personas', 'subramo' => 'Vida Grupo', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 38, 'dias_etapa_actual' => 3],
            ['folio' => '1283207', 'cliente' => 'ALFREDO JOSE ESPEJO SANCHEZ', 'tipo' => 'Cotización / Emisión Personas Individual', 'tipo_tramite' => 'Cotización Renovación', 'etapa' => 'Cotización Elaborada', 'ramo' => 'Personas', 'subramo' => 'Gastos Médicos Mayores', 'poliza_referencia' => '34103-0533507', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 38, 'dias_etapa_actual' => 21],
            ['folio' => '1276808', 'cliente' => 'MIGUEL ANGEL QUIJANO SANCHEZ', 'tipo' => 'Cotización / Emisión Personas Colectivo', 'tipo_tramite' => 'Renovación anticipada', 'etapa' => 'Envío', 'ramo' => 'Personas', 'subramo' => 'AP Colectivo', 'poliza_referencia' => '22101-380701', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 37, 'dias_etapa_actual' => 8],
            ['folio' => '1257906', 'cliente' => 'ADRIANA SABRINA SANCHEZ ROJANO', 'tipo' => 'Cotización / Emisión Personas Colectivo', 'tipo_tramite' => 'Emisión de Renovación', 'etapa' => 'Envío', 'ramo' => 'Personas', 'subramo' => 'AP Colectivo', 'poliza_referencia' => '23101-126002', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 35, 'dias_etapa_actual' => 30],
            ['folio' => '1294692', 'cliente' => 'ALEJANDRO ALBERTO AGUILLON MENDEZ', 'tipo' => 'Cotización / Emisión Personas Colectivo', 'tipo_tramite' => 'Emisión de Renovación', 'etapa' => 'Calidad', 'ramo' => 'Personas', 'subramo' => 'AP Colectivo', 'poliza_referencia' => '22101-382101', 'aseguradora' => 'BX+', 'centro_emisor' => 'Cancún', 'dias_fecha_alta' => 26, 'dias_etapa_actual' => 1],
            ['folio' => '1301958', 'cliente' => 'RAQUEL JACOBO BORGE', 'tipo' => 'Cotización / Emisión Personas Individual', 'tipo_tramite' => 'Emisión Póliza nueva', 'etapa' => 'Suscripción Personas Individual', 'ramo' => 'Personas', 'subramo' => 'Gastos Médicos Mayores', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 18, 'dias_etapa_actual' => 1],
            ['folio' => '1305093', 'cliente' => 'DAVID MAURICIO MIER Y TERAN CUEVAS', 'tipo' => 'Cotización / Emisión Personas Individual', 'tipo_tramite' => 'Emisión Póliza nueva', 'etapa' => 'Calidad', 'ramo' => 'Personas', 'subramo' => 'Gastos Médicos Mayores', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 14, 'dias_etapa_actual' => 1],
            ['folio' => '1310071', 'cliente' => 'JOSE ENRIQUE BAQUEIRO PACHECO', 'tipo' => 'Cotización / Emisión Personas Individual', 'tipo_tramite' => 'Cotización inicial', 'etapa' => 'Emisión de Póliza', 'ramo' => 'Personas', 'subramo' => 'Gastos Médicos Mayores', 'poliza_referencia' => '34101-0206227', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 8, 'dias_etapa_actual' => 1],
            ['folio' => '1311107', 'cliente' => 'RICARDO JOSE SOLIS CUEVAS', 'tipo' => 'Cotización / Emisión Personas Individual', 'tipo_tramite' => 'Cotización inicial', 'etapa' => 'Emisión de Póliza', 'ramo' => 'Personas', 'subramo' => 'Gastos Médicos Mayores', 'poliza_referencia' => '34101-0501617', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 7, 'dias_etapa_actual' => 1],
            ['folio' => '1291452', 'cliente' => 'JOSE RICARDO GARCIA HERNANDEZ', 'tipo' => 'Cobranza', 'tipo_tramite' => 'Devolución PLD', 'etapa' => 'Confirmación Cliente', 'ramo' => 'Personas', 'subramo' => 'Gastos médicos individual', 'poliza_referencia' => '34102-7401409', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 29, 'dias_etapa_actual' => 7],
            ['folio' => '1255589', 'cliente' => 'JAIME TEZCUCANO TAMAYO', 'tipo' => 'Programación Cuidados de Salud', 'tipo_tramite' => 'Cirugía', 'etapa' => 'Envío carta rechazo', 'ramo' => 'Personas', 'subramo' => 'Gastos Médicos Mayores', 'poliza_referencia' => '34102-1258212', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 30, 'dias_etapa_actual' => 38],
            ['folio' => '1293191', 'cliente' => 'ILEANA ALEJANDRA MENDEZ CERVERA', 'tipo' => 'Soluciones Siniestros', 'tipo_tramite' => 'Otro', 'etapa' => 'Folio Terminado', 'ramo' => 'GM y AP', 'subramo' => 'GM y AP', 'aseguradora' => 'BX+', 'centro_emisor' => 'YUC', 'dias_fecha_alta' => 7, 'dias_etapa_actual' => 20],

            // Autos / Daños
            ['folio' => '2025120938', 'cliente' => 'RADIAL LLANTAS', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cancelación', 'ramo' => 'Auto', 'subramo' => 'Automóviles residentes', 'aseguradora' => 'MAPFRE', 'dias_fecha_alta' => 110, 'dias_etapa_actual' => 136],
            ['folio' => '2025110841', 'cliente' => "MIA D'ALEXIS", 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cancelación', 'ramo' => 'Daños', 'subramo' => 'Hogar Protegido', 'aseguradora' => 'AFIRME', 'dias_fecha_alta' => 92, 'dias_etapa_actual' => 183],
            ['folio' => '202608009', 'cliente' => 'ANA HELENA DE ZAVALA TAPPAN', 'tipo' => 'Cotización / Emisión Daños', 'tipo_tramite' => 'Cotización Anticipada', 'etapa' => 'Suscripción Daños', 'ramo' => 'Daños', 'subramo' => 'Responsabilidad Civil de Agentes de Seguros', 'poliza_referencia' => '24-11247', 'aseguradora' => 'HDI', 'dias_fecha_alta' => 81, 'dias_etapa_actual' => 15],
            ['folio' => '202607018', 'cliente' => 'FERNANDO SAUCEDO CRESPI', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cotización No Aceptada', 'ramo' => 'Auto', 'subramo' => 'Automóviles residentes', 'aseguradora' => 'BXMÁS', 'dias_fecha_alta' => 73, 'dias_etapa_actual' => 17],
            ['folio' => '1228707', 'cliente' => 'REGINA FARAH SOLIS', 'tipo' => 'Cotización / Emisión Daños', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cancelación', 'ramo' => 'Daños', 'subramo' => 'Múltiple Empresarial', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 69, 'dias_etapa_actual' => 33],
            ['folio' => '202608006', 'cliente' => 'SERVICIO DE SALUD DE DURANGO', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Solicitud de Endoso', 'etapa' => 'Envío', 'ramo' => 'Auto', 'subramo' => 'Pólizas tipo flotillas', 'poliza_referencia' => '1017-263', 'aseguradora' => 'HDI', 'dias_fecha_alta' => 56, 'dias_etapa_actual' => 26],
            ['folio' => '202609013', 'cliente' => 'TRANSPORTES RAM MED', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cotización Entregada', 'ramo' => 'Auto', 'subramo' => 'Autobus DINA', 'aseguradora' => 'QUALITAS', 'dias_fecha_alta' => 52, 'dias_etapa_actual' => 37],
            ['folio' => '6822995', 'cliente' => 'MARCO ANTONIO VILLALOBOS REGALO', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cotización Entregada', 'ramo' => 'Auto', 'subramo' => 'Automóviles residentes', 'poliza_referencia' => 'KIA SPORTAGE EX 2016', 'aseguradora' => 'BXMÁS', 'dias_fecha_alta' => 41, 'dias_etapa_actual' => 41],
            ['folio' => '1284937', 'cliente' => 'TRANSPORTES RAM-MED', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización anticipada', 'etapa' => 'Cotización Entregada', 'ramo' => 'Autos', 'subramo' => 'Camiones de carga, tractocamiones y remolques', 'poliza_referencia' => '200-0000129322-00', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 36, 'dias_etapa_actual' => 7],
            ['folio' => '1276157', 'cliente' => 'INMOBILIARIA DEL RECINTO S.A. DE C.V.', 'tipo' => 'Cotización / Emisión Daños', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cotización Entregada', 'ramo' => 'Daños', 'subramo' => 'Múltiple Empresarial', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 45, 'dias_etapa_actual' => 11],
            ['folio' => '1287043', 'cliente' => 'BRANDON DANIEL BACAB GONGORA', 'tipo' => 'Cotización / Emisión Daños', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cotización Entregada', 'ramo' => 'Daños', 'subramo' => 'Responsabilidad Civil de Viajeros', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 34, 'dias_etapa_actual' => 27],
            ['folio' => '1291597', 'cliente' => 'Banca Mafiel, S.A.', 'tipo' => 'Cotización / Emisión Daños', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cotización Entregada', 'ramo' => 'Daños', 'subramo' => 'Obra civil', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 29, 'dias_etapa_actual' => 21],
            ['folio' => '202611003', 'cliente' => 'TRANSPORTES RAM-MED', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización', 'etapa' => 'Alta de trámite', 'ramo' => 'Autos', 'subramo' => 'Pólizas tipo flotillas', 'poliza_referencia' => '200-0000129322-00', 'aseguradora' => 'AXA', 'dias_fecha_alta' => 20, 'dias_etapa_actual' => 15],
            ['folio' => '1310720', 'cliente' => 'ORPALSTONE SURESTE SA DE CV', 'tipo' => 'Cotización / Emisión Daños', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cotización Entregada', 'ramo' => 'Daños', 'subramo' => 'Múltiple Empresarial', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 8, 'dias_etapa_actual' => 1],
            ['folio' => '1312084', 'cliente' => 'CARLOS ARMANDO PALMA MORALES', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Solicitud de endoso', 'etapa' => 'Aplicación', 'ramo' => 'Autos', 'subramo' => 'Automóviles residentes', 'poliza_referencia' => '222-0000560676-00', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 5, 'dias_etapa_actual' => 1],
            ['folio' => '202612001', 'cliente' => 'Pedro Celorio', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cotización Entregada', 'ramo' => 'Auto', 'subramo' => 'Automóviles residentes', 'aseguradora' => 'AXA', 'dias_fecha_alta' => 0, 'dias_etapa_actual' => 0],
            ['folio' => '202612002', 'cliente' => 'Pedro Celorio', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cotización Entregada', 'ramo' => 'Auto', 'subramo' => 'Automóviles residentes', 'aseguradora' => 'QUALITAS', 'dias_fecha_alta' => 0, 'dias_etapa_actual' => 0],
            ['folio' => '1317360', 'cliente' => 'BE GAN', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización anticipada', 'etapa' => 'Suscripción Autos', 'ramo' => 'Autos', 'subramo' => 'Camiones de carga, tractocamiones y remolques', 'poliza_referencia' => '200-0000105199-06', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 1, 'dias_etapa_actual' => 1],
            ['folio' => '1317757', 'cliente' => 'GABRIELA MORALES VILLEGAS', 'tipo' => 'Cotización / Emisión Daños', 'tipo_tramite' => 'Cotización', 'etapa' => 'Coordinación Suscripción Daños', 'ramo' => 'Daños', 'subramo' => 'Responsabilidad Civil Comercio', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 1, 'dias_etapa_actual' => 1],
        ];

        // Inventados adicionales con nombres/ramos realistas.
        $inventados = [
            ['cliente' => 'HOTELERA PENINSULAR DEL CARIBE', 'tipo' => 'Cotización / Emisión Personas Colectivo', 'tipo_tramite' => 'Cotización inicial', 'etapa' => 'Cotización Elaborada', 'ramo' => 'Personas', 'subramo' => 'GM Colectivo', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 22, 'dias_etapa_actual' => 9],
            ['cliente' => 'CONSTRUCTORA MAYAB TUN', 'tipo' => 'Cotización / Emisión Daños', 'tipo_tramite' => 'Cotización', 'etapa' => 'Envío', 'ramo' => 'Daños', 'subramo' => 'Equipo de contratista', 'aseguradora' => 'HDI', 'dias_fecha_alta' => 19, 'dias_etapa_actual' => 6],
            ['cliente' => 'TRANSPORTES XCARET LOGISTICS', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización', 'etapa' => 'Suscripción Autos', 'ramo' => 'Autos', 'subramo' => 'Póliza tipo Flotilla', 'aseguradora' => 'QUALITAS', 'dias_fecha_alta' => 11, 'dias_etapa_actual' => 4],
            ['cliente' => 'CLINICA DEL SURESTE SA DE CV', 'tipo' => 'Cotización / Emisión Personas Individual', 'tipo_tramite' => 'Emisión Póliza nueva', 'etapa' => 'Informacion Complementaria', 'ramo' => 'Personas', 'subramo' => 'Gastos Médicos Mayores', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 16, 'dias_etapa_actual' => 5],
            ['cliente' => 'MARINA YUCATAN CHARTERS', 'tipo' => 'Cotización / Emisión Daños', 'tipo_tramite' => 'Póliza nueva', 'etapa' => 'Envío', 'ramo' => 'Daños', 'subramo' => 'Barcos', 'aseguradora' => 'GMX', 'dias_fecha_alta' => 13, 'dias_etapa_actual' => 3],
            ['cliente' => 'ESCOLARES DEL MAYAB', 'tipo' => 'Cotización / Emisión Personas Colectivo', 'tipo_tramite' => 'Emisión de Renovación', 'etapa' => 'Calidad', 'ramo' => 'Personas', 'subramo' => 'AP Colectivo', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 9, 'dias_etapa_actual' => 2],
            ['cliente' => 'FERRETERIA DEL GOLFO', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cotización No Aceptada', 'ramo' => 'Auto', 'subramo' => 'Camiones pick-ups/ van de carga', 'aseguradora' => 'AFIRME', 'dias_fecha_alta' => 28, 'dias_etapa_actual' => 14],
            ['cliente' => 'INMOBILIARIA COSTA ESMERALDA', 'tipo' => 'Cotización / Emisión Daños', 'tipo_tramite' => 'Cotización Anticipada', 'etapa' => 'Cotización Entregada', 'ramo' => 'Daños', 'subramo' => 'Hogar Protegido', 'aseguradora' => 'AXA', 'dias_fecha_alta' => 17, 'dias_etapa_actual' => 8],
            ['cliente' => 'LABORATORIOS BIOMED YUCATAN', 'tipo' => 'Movimientos Individual', 'tipo_tramite' => 'Tipo A - Rehabilitación hasta 45 días', 'etapa' => 'Espera de Pago', 'ramo' => 'Personas', 'subramo' => 'Gastos Médicos Mayores', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 6, 'dias_etapa_actual' => 6],
            ['cliente' => 'OPERADORA TURISTICA CHICHEN', 'tipo' => 'Cobranza', 'tipo_tramite' => 'Prórrogas de pago', 'etapa' => 'Validación', 'ramo' => 'Personas', 'subramo' => 'Vida colectivo y grupo', 'aseguradora' => 'BX+', 'centro_emisor' => 'Cancún', 'dias_fecha_alta' => 4, 'dias_etapa_actual' => 3],
            ['cliente' => 'DISTRIBUIDORA ALIMENTOS KUKULKAN', 'tipo' => 'Facturación', 'tipo_tramite' => 'Refacturación', 'etapa' => 'Envio', 'ramo' => 'Personas', 'subramo' => null, 'poliza_referencia' => 'GMM:34102-9988771;', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 12, 'dias_etapa_actual' => 12],
            ['cliente' => 'GRUPO HOTELERO PLAYACAR', 'tipo' => 'Soluciones Siniestros', 'tipo_tramite' => 'Siniestralidad', 'etapa' => 'Folio Terminado', 'ramo' => 'GM y AP', 'subramo' => 'GM y AP', 'aseguradora' => 'BX+', 'centro_emisor' => 'ROO', 'dias_fecha_alta' => 15, 'dias_etapa_actual' => 10],
            ['cliente' => 'TALLERES MECANICOS ORIENTE', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Póliza nueva', 'etapa' => 'Emisión Autos', 'ramo' => 'Autos', 'subramo' => 'Automóviles residentes', 'aseguradora' => 'ZURICH', 'dias_fecha_alta' => 3, 'dias_etapa_actual' => 1],
            ['cliente' => 'ASOCIACION DE CONDOMINOS MONTEJO', 'tipo' => 'Cotización / Emisión Daños', 'tipo_tramite' => 'Renovación', 'etapa' => 'Envío', 'ramo' => 'Daños', 'subramo' => 'Responsabilidad Civil Actividades e Inmuebles', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 21, 'dias_etapa_actual' => 7],
            ['cliente' => 'SERVICIOS MEDICOS ITZA', 'tipo' => 'Programación Cuidados de Salud', 'tipo_tramite' => 'Medicamento a Domicilio', 'etapa' => 'Cotizacion', 'ramo' => 'Complemento', 'subramo' => 'Gastos médicos individual', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 5, 'dias_etapa_actual' => 2],
            ['cliente' => 'COMERCIALIZADORA PENINSULAR RH', 'tipo' => 'Cotización / Emisión Personas Individual', 'tipo_tramite' => 'Cotización Renovación', 'etapa' => 'Cotización Aceptada', 'ramo' => 'Personas', 'subramo' => 'Gastos Médicos Mayores', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 10, 'dias_etapa_actual' => 4],
            ['cliente' => 'FLOTA TURISTICA RIVIERA', 'tipo' => 'Cotización / Emisión Autos', 'tipo_tramite' => 'Cotización', 'etapa' => 'Rechazo', 'ramo' => 'Auto', 'subramo' => 'Autobuses', 'aseguradora' => 'QUALITAS', 'dias_fecha_alta' => 33, 'dias_etapa_actual' => 18],
            ['cliente' => 'AGROINDUSTRIAS DEL GOLFO', 'tipo' => 'Cotización / Emisión Daños', 'tipo_tramite' => 'Cotización', 'etapa' => 'Cancelación', 'ramo' => 'Daños', 'subramo' => 'Múltiple Empresarial', 'aseguradora' => 'MAPFRE', 'dias_fecha_alta' => 40, 'dias_etapa_actual' => 22],
            ['cliente' => 'UNIVERSIDAD TECNOLOGICA DEL MAYAB', 'tipo' => 'Movimientos Colectivo', 'tipo_tramite' => 'Tipo A - Alta de Asegurado', 'etapa' => 'Envío', 'ramo' => 'Personas', 'subramo' => 'AP Colectivo', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 8, 'dias_etapa_actual' => 3],
            ['cliente' => 'CONSULTORIA FISCAL SURESTE', 'tipo' => 'Cotización / Emisión Personas Individual', 'tipo_tramite' => 'Emisión Póliza nueva', 'etapa' => 'Gestión Documental', 'ramo' => 'Personas', 'subramo' => 'Únikuz', 'aseguradora' => 'BX+', 'dias_fecha_alta' => 2, 'dias_etapa_actual' => 1],
        ];

        $all = array_merge($base, $inventados);

        // Asignar agentes/centros cíclicos donde falten.
        foreach ($all as $i => &$row) {
            $row['nombre_agente'] = $row['nombre_agente'] ?? $agentes[$i % count($agentes)];
            $row['centro_emisor'] = $row['centro_emisor'] ?? $centros[$i % count($centros)];
        }
        unset($row);

        return $all;
    }

    /**
     * @return array<string, mixed>
     */
    private function inventRow(int $workspaceId, int $index, Carbon $today): array
    {
        $packs = [
            [
                'tipo' => 'Cotización / Emisión Personas Individual',
                'tipos_tramite' => ['Emisión Póliza nueva', 'Cotización Renovación', 'Cotización inicial', 'Reexpedición'],
                'etapas' => ['Envío', 'Suscripción Personas Individual', 'Cotización Elaborada', 'Informacion Complementaria', 'Calidad', 'Rechazo', 'Cancelación'],
                'ramos' => ['Personas'],
                'subramos' => ['Gastos Médicos Mayores', 'Únikuz', 'Accidentes Personales', 'Vida'],
                'aseguradoras' => ['BX+', 'AXA', 'MAPFRE', 'INSIGNIA LIFE'],
            ],
            [
                'tipo' => 'Cotización / Emisión Personas Colectivo',
                'tipos_tramite' => ['Cotización inicial', 'Emisión de Renovación', 'Emisión Póliza nueva', 'Renovación anticipada'],
                'etapas' => ['Envío', 'Cotización Elaborada', 'Confirmación Cliente', 'Cancelación', 'Suscripción Personas Colectivo'],
                'ramos' => ['Personas'],
                'subramos' => ['Vida Grupo', 'GM Colectivo', 'AP Colectivo'],
                'aseguradoras' => ['BX+', 'INSIGNIA LIFE', 'BXMÁS'],
            ],
            [
                'tipo' => 'Cotización / Emisión Autos',
                'tipos_tramite' => ['Cotización', 'Solicitud de endoso', 'Renovación', 'Póliza nueva', 'Cotización anticipada'],
                'etapas' => ['Cotización Entregada', 'Envío', 'Suscripción Autos', 'Aplicación', 'Cancelación', 'Rechazo', 'Espera de Pago'],
                'ramos' => ['Auto', 'Autos'],
                'subramos' => ['Automóviles residentes', 'Motocicletas', 'Póliza tipo Flotilla', 'Camiones pick-ups/ van de carga', 'Camiones de carga, tractocamiones y remolques'],
                'aseguradoras' => ['BX+', 'BXMÁS', 'QUALITAS', 'AXA', 'HDI', 'AFIRME', 'ZURICH'],
            ],
            [
                'tipo' => 'Cotización / Emisión Daños',
                'tipos_tramite' => ['Cotización', 'Póliza nueva', 'Renovación', 'Cotización Anticipada', 'Solicitud de endoso'],
                'etapas' => ['Cotización Entregada', 'Envío', 'Suscripción Daños', 'Cancelación', 'Rechazo', 'Cotización No Aceptada'],
                'ramos' => ['Daños'],
                'subramos' => ['Múltiple Empresarial', 'Hogar Protegido', 'Barcos', 'Responsabilidad Civil Actividades e Inmuebles', 'Obra civil', 'Múltiple Familiar'],
                'aseguradoras' => ['BX+', 'HDI', 'AXA', 'AFIRME', 'MAPFRE', 'GMX'],
            ],
            [
                'tipo' => 'Movimientos Individual',
                'tipos_tramite' => ['Tipo A - Rehabilitación hasta 45 días', 'Tipo D - Aumento de Deducible', 'MOVIMIENTOS MÚLTIPLES', 'Tipo B - Cambio de Agente'],
                'etapas' => ['Envío', 'Aplicación', 'Cancelación', 'Espera de Pago', 'Rechazo', 'Confirmación Cliente'],
                'ramos' => ['Personas'],
                'subramos' => ['Gastos Médicos Mayores', 'Vida', 'Accidentes Personales'],
                'aseguradoras' => ['BX+', 'AXA', 'MAPFRE'],
            ],
        ];

        $agentes = [
            'GAP AGENTE DE SEGUROS Y DE FIANZAS SA DE CV',
            'ACRO ASESORIA PATRIMONIAL AGENTE DE SEGUROS Y DE F',
            'REY PECH AGENTE DE SEGUROS Y DE FIANZAS SA DE CV',
            'OB AGENTE DE SEGUROS Y DE FIANZAS SAPI DE CV',
            'ALEJANDRO DE JESUS CACERES SOLIS',
            'MARTHA CELIA ESQUIVEL SOLIS',
            'DIEGO ARCILA GONZALEZ',
            'AMRS Y ASOCIADOS AGENTE DE SEGUROS',
        ];
        $centros = ['Mérida', 'Cancún', 'Campeche', 'Villahermosa', 'Mérida'];
        $clientes = [
            'DEMO OPERADORA DEL CARIBE',
            'DEMO CONSTRUCTORA ITZAMNA',
            'DEMO CLINICA MONTEJO',
            'DEMO TRANSPORTES BACALAR',
            'DEMO HOTELES PLAYA NORTE',
            'DEMO FERRETERIA CENTENARIO',
            'DEMO ESCUELA TECNICA YUCATAN',
            'DEMO MARINA PROGRESO',
            'DEMO ALIMENTOS PENINSULA',
            'DEMO INMOBILIARIA CHUBURNA',
        ];

        $pack = $packs[$index % count($packs)];
        $etapa = $pack['etapas'][$index % count($pack['etapas'])];
        $diasAlta = 1 + ($index % 55);
        $diasEtapa = max(0, $diasAlta - ($index % 9));
        $fechaAlta = $today->copy()->subDays($diasAlta);
        $fechaMod = $today->copy()->subDays($diasEtapa)->setTime(10 + ($index % 7), ($index * 11) % 60);

        $cliente = $clientes[$index % count($clientes)].' '.($index + 1);

        return [
            'workspace_id' => $workspaceId,
            'folio' => $this->fakeFolio($index + 9000, $fechaAlta),
            'tipo' => $pack['tipo'],
            'tipo_tramite' => $pack['tipos_tramite'][$index % count($pack['tipos_tramite'])],
            'etapa' => $etapa,
            'estado' => $this->estadoFromEtapa($etapa),
            'nombre_agente' => $agentes[$index % count($agentes)],
            'ramo' => $pack['ramos'][$index % count($pack['ramos'])],
            'subramo' => $pack['subramos'][$index % count($pack['subramos'])],
            'poliza_referencia' => $index % 3 === 0 ? null : sprintf('DEMO-%06d-%02d', 100000 + $index, $index % 20),
            'fecha_alta' => $fechaAlta->toDateString(),
            'fecha_ultima_modificacion' => $fechaMod->toDateTimeString(),
            'observaciones' => self::MARKER.' '.$cliente,
            'aseguradora' => $pack['aseguradoras'][$index % count($pack['aseguradoras'])],
            'dias_fecha_alta' => (string) $diasAlta,
            'dias_etapa_actual' => (string) $diasEtapa,
            'semaforo' => $this->semaforoFromDias($diasEtapa),
            'centro_emisor' => $centros[$index % count($centros)],
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function fakeFolio(int $index, Carbon $fechaAlta): string
    {
        // Mezcla estilos: numérico largo y YYYYMM####
        if ($index % 2 === 0) {
            return (string) (1300000 + $index);
        }

        return $fechaAlta->format('Ym').str_pad((string) (($index % 900) + 100), 3, '0', STR_PAD_LEFT);
    }

    private function estadoFromEtapa(string $etapa): string
    {
        $e = Str::lower($etapa);

        if (Str::contains($e, ['cancel', 'rechaz'])) {
            return 'cancelado';
        }

        if (Str::contains($e, ['terminado', 'realizado', 'cierre', 'aplicación', 'aplicacion', 'emisión de póliza', 'emision de poliza'])) {
            return 'finalizado';
        }

        return 'en_atencion';
    }

    private function semaforoFromDias(int $dias): string
    {
        if ($dias <= 7) {
            return 'verde';
        }
        if ($dias <= 21) {
            return 'amarillo';
        }

        return 'rojo';
    }

    private function clip(?string $value, int $max): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Str::limit($value, $max, '');
    }
}
