<?php

namespace Tests\Unit;

use App\Support\AseguradoraPagoLinks;
use PHPUnit\Framework\TestCase;

class AseguradoraPagoLinksTest extends TestCase
{
    public function test_exact_and_partial_names_resolve_to_insurer_slug(): void
    {
        $this->assertSame('hdi', AseguradoraPagoLinks::slugFor('HDI'));
        $this->assertSame('hdi', AseguradoraPagoLinks::slugFor('HDI Seguros'));
        $this->assertSame('hdi', AseguradoraPagoLinks::slugFor('HDI SEGUROS S.A.'));
        $this->assertSame('axa', AseguradoraPagoLinks::slugFor('AXA Seguros'));
        $this->assertSame('qualitas', AseguradoraPagoLinks::slugFor('Qualitas Compañía de Seguros'));
        $this->assertSame('gnp', AseguradoraPagoLinks::slugFor('GNP'));
        $this->assertSame('chubb', AseguradoraPagoLinks::slugFor('CHUBB'));
        $this->assertSame('monterrey', AseguradoraPagoLinks::slugFor('Seguros Monterrey New York Life'));
        $this->assertSame('zurich', AseguradoraPagoLinks::slugFor('ZURICH'));
        $this->assertSame('metlife', AseguradoraPagoLinks::slugFor('METLIFE'));
    }

    public function test_unmapped_insurers_fall_back_to_general(): void
    {
        $this->assertSame('general', AseguradoraPagoLinks::slugFor('BX+'));
        $this->assertSame('general', AseguradoraPagoLinks::slugFor('Ve por Más'));
        $this->assertSame('general', AseguradoraPagoLinks::slugFor('Gore K'));
        $this->assertSame('general', AseguradoraPagoLinks::slugFor('INSIGNIA'));
        $this->assertSame('general', AseguradoraPagoLinks::slugFor(null));
        $this->assertSame('general', AseguradoraPagoLinks::slugFor(''));
    }

    public function test_url_for_slug(): void
    {
        $this->assertSame(
            'https://portalpagos.hdi.com.mx/identificaPoliza',
            AseguradoraPagoLinks::urlForSlug('hdi')
        );
        $this->assertSame(
            'https://inv.mx/pagar',
            AseguradoraPagoLinks::urlForSlug('general')
        );
        $this->assertSame(
            'https://inv.mx/pagar',
            AseguradoraPagoLinks::urlForSlug('bx')
        );
    }
}
