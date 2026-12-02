/**
 * Copia a: src/components/PagarAseguradora.jsx
 */
import { useEffect, useMemo } from 'react';
import { useParams } from 'react-router-dom';

const URLS = {
  qualitas: 'https://www.qualitas.com.mx/web/qmx/pago-de-poliza',
  axa: 'https://cajaaxa.mitec.com.mx/cua/inicio.do?method=loginAgente&perfil=cliente',
  hdi: 'https://portalpagos.hdi.com.mx/identificaPoliza',
  chubb: 'https://clientes-seguros.mx.chubb.com/pago-poliza',
  gnp: 'https://www.gnp.com.mx/pagar-en-linea-mi-seguro-gnp',
  mapfre: 'https://mapfrepayonline.mapfre.com.mx/landing',
  allianz: 'https://www.allianz.com.mx/servicios/tramites/pago-en-linea.html',
  inbursa: 'https://asesores.inbursa.com/PortalAsesores/toEnvia.do?Acceso=1',
  monterrey: 'https://inv.mx/pagar',
  zurich: 'https://www.zurich.com.mx/es-mx/servicios/pago-en-linea',
  metlife: 'https://www.metlife.com.mx/servicios/pagos/',
  afirme: 'https://www.afirmeseguros.com/',
  atlas: 'https://www.segurosatlas.com.mx/',
  banorte: 'https://www.banorte.com/',
  general: 'https://inv.mx/pagar',
};

export default function PagarAseguradora() {
  const { slug } = useParams();
  const key = useMemo(
    () => String(slug || 'general').toLowerCase().replace(/[^a-z0-9_-]/g, ''),
    [slug]
  );
  const target = URLS[key] || URLS.general;

  useEffect(() => {
    window.location.href = target;
  }, [target]);

  return (
    <div style={{ fontFamily: 'sans-serif', padding: 24, maxWidth: 420 }}>
      <p style={{ marginTop: 0 }}>Redirigiendo al portal de pago…</p>
      <p style={{ fontSize: 14, color: '#475569' }}>Si no abre solo, toca el enlace:</p>
      <a href={target} rel="noreferrer" style={{ wordBreak: 'break-all', fontSize: 15 }}>
        {target}
      </a>
    </div>
  );
}
