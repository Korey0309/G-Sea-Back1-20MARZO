<?php

namespace App\Support;

/**
 * Sufijo del botón "Pagar mi póliza" (plantilla g_pruebas) → portal de la aseguradora.
 * WhatsApp abre https://gsea.company/pagar/{slug}.
 *
 * Catálogo local actual: AFIRME, ATLAS, AXA, BANORTE, BX+, CHUBB, GNP, Gore K,
 * HDI, INBURSA, INSIGNIA, MAPFRE, METLIFE, QUALITAS, SEGUROS MONTERREY, ZURICH.
 */
class AseguradoraPagoLinks
{
    /** @var array<string, string> nombre normalizado => slug */
    private const SLUGS = [
        'QUALITAS' => 'qualitas',
        'AXA' => 'axa',
        'HDI' => 'hdi',
        'CHUBB' => 'chubb',
        'GNP' => 'gnp',
        'MAPFRE' => 'mapfre',
        'ALLIANZ' => 'allianz',
        'ALIANZ' => 'allianz',
        'INBURSA' => 'inbursa',
        'SEGUROS MONTERREY' => 'monterrey',
        'MONTERREY' => 'monterrey',
        'NEW YORK LIFE' => 'monterrey',
        'ZURICH' => 'zurich',
        'METLIFE' => 'metlife',
        'AFIRME' => 'afirme',
        'ATLAS' => 'atlas',
        'BANORTE' => 'banorte',
    ];

    /** @var array<string, string> */
    private const URLS = [
        'qualitas' => 'https://www.qualitas.com.mx/web/qmx/pago-de-poliza',
        'axa' => 'https://cajaaxa.mitec.com.mx/cua/inicio.do?method=loginAgente&perfil=cliente',
        'hdi' => 'https://portalpagos.hdi.com.mx/identificaPoliza',
        'chubb' => 'https://clientes-seguros.mx.chubb.com/pago-poliza',
        'gnp' => 'https://www.gnp.com.mx/pagar-en-linea-mi-seguro-gnp',
        'mapfre' => 'https://mapfrepayonline.mapfre.com.mx/landing',
        'allianz' => 'https://www.allianz.com.mx/servicios/tramites/pago-en-linea.html',
        'inbursa' => 'https://asesores.inbursa.com/PortalAsesores/toEnvia.do?Acceso=1',
        'monterrey' => 'https://inv.mx/pagar',
        'zurich' => 'https://www.zurich.com.mx/es-mx/servicios/pago-en-linea',
        'metlife' => 'https://www.metlife.com.mx/servicios/pagos/',
        'afirme' => 'https://www.afirmeseguros.com/',
        'atlas' => 'https://www.segurosatlas.com.mx/',
        'banorte' => 'https://www.banorte.com/',
        'general' => 'https://inv.mx/pagar',
    ];

    public static function slugFor(?string $nombreAseguradora): string
    {
        $key = self::normalize($nombreAseguradora);
        if ($key === '') {
            return 'general';
        }

        if (isset(self::SLUGS[$key])) {
            return self::SLUGS[$key];
        }

        // Match por contención, clave más larga primero.
        $candidates = self::SLUGS;
        uksort($candidates, static fn (string $a, string $b): int => mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8'));

        foreach ($candidates as $needle => $slug) {
            if ($needle !== '' && str_contains($key, $needle)) {
                return $slug;
            }
        }

        // BX+, Gore K, Insignia y demás sin portal propio → general
        return 'general';
    }

    public static function urlForSlug(?string $slug): string
    {
        $slug = strtolower(trim((string) $slug));

        return self::URLS[$slug] ?? self::URLS['general'];
    }

    /** @return array<string, string> */
    public static function catalogUrls(): array
    {
        return self::URLS;
    }

    private static function normalize(?string $nombre): string
    {
        $nombre = trim((string) $nombre);
        $nombre = mb_strtoupper($nombre, 'UTF-8');
        $nombre = strtr($nombre, [
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
        ]);
        // Quitar ruido de razón social: "HDI SEGUROS S.A. DE C.V." → "HDI"
        $nombre = preg_replace('/[^A-Z0-9+\s]/', ' ', $nombre) ?? $nombre;
        $nombre = preg_replace('/\b(COMPANIA|COMPAÑIA|SEGUROS|SEGURO|SA|S A|DE|CV|C V|MEXICO|MEXICANA)\b/u', ' ', $nombre) ?? $nombre;
        $nombre = preg_replace('/\s+/', ' ', $nombre) ?? $nombre;

        return trim($nombre);
    }
}
