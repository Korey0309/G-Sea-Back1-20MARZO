# Integrar el listado de FOLIOS de G-SEA

Guía para sistemas externos (mismo patrón que BalamCore → pólizas).
El catálogo de **folios** en G-SEA corresponde a los **trámites** de una promotoría (workspace).

---

## 1. CONFIGURAR ESTAS VARIABLES

En las variables privadas del servidor/backend **de ustedes** (el consumidor), configuren:

```env
GSEA_API_URL=https://gsea.company/api
GSEA_API_KEY=gsea_live_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

> La key la emite G-SEA con:
> `php artisan gsea:api-key {workspace_id} --name="GSEA"`
> **No** usen prefijos públicos (`VITE_`, `NEXT_PUBLIC_`). La key solo vive en el backend.

---

## 2. DESDE EL BACKEND DE USTEDES

El backend de ustedes debe consultar este endpoint:

```http
GET ${GSEA_API_URL}/v1/listados/folios
```

Envíen estos headers:

```http
Accept: application/json
X-API-Key: valor de GSEA_API_KEY
```

Ejemplo en JavaScript del servidor:

```js
const response = await fetch(
  `${process.env.GSEA_API_URL}/v1/listados/folios`,
  {
    headers: {
      Accept: 'application/json',
      'X-API-Key': process.env.GSEA_API_KEY,
    },
  }
);

if (!response.ok) {
  throw new Error(`G-SEA respondió HTTP ${response.status}`);
}

const resultado = await response.json();
// Las filas vienen en resultado.data
```

Ejemplo en PHP (Laravel):

```php
$response = Http::withHeaders([
    'Accept' => 'application/json',
    'X-API-Key' => config('services.gsea.api_key'),
])->get(rtrim(config('services.gsea.base_url'), '/').'/v1/listados/folios');

if (! $response->successful()) {
    throw new RuntimeException('G-SEA respondió HTTP '.$response->status());
}

$folios = $response->json('data');
```

---

## 3. DESDE EL FRONTEND DE USTEDES

El navegador debe llamar a **una ruta del backend de ustedes**, por ejemplo:

```http
GET /api/folios
```

Esa ruta consulta G-SEA en el servidor y devuelve `resultado.data` al frontend.

```js
const response = await fetch('/api/folios');
if (!response.ok) {
  throw new Error(`Error al cargar folios: HTTP ${response.status}`);
}

const resultado = await response.json();
setFolios(resultado.data);
```

**No** llamen a G-SEA directamente desde el navegador con `X-API-Key`: cualquier usuario podría inspeccionar y copiar la key.

---

## 4. CAMPOS QUE RECIBE EL FRONTEND EN CADA FOLIO

| Campo | Descripción |
|-------|-------------|
| `folio` | Folio / referencia del trámite |
| `tipo` | Tipo |
| `tipo_tramite` | Tipo de trámite |
| `etapa` | Etapa actual |
| `estado` | Estado |
| `semaforo` | Semáforo (verde / amarillo / rojo…) |
| `nombre_agente` | Agente |
| `ramo` | Ramo |
| `subramo` | Subramo |
| `poliza_referencia` | Referencia de póliza |
| `aseguradora` | Aseguradora (texto) |
| `fecha_alta` | Alta (`Y-m-d`) |
| `fecha_ultima_modificacion` | Última modificación (ISO-8601) |
| `centro_emisor` | Centro emisor |
| `dias_fecha_alta` | Días desde el alta |
| `dias_etapa_actual` | Días en la etapa actual |

El acceso está limitado a los folios del **workspace asociado a la key**.  
No se devuelven IDs internos, `workspace_id`, observaciones ni datos de otros tenants.

Ejemplo de respuesta:

```json
{
  "success": true,
  "total": 2,
  "data": [
    {
      "folio": "TR-1042",
      "tipo": "Emisión",
      "tipo_tramite": null,
      "etapa": "Revisión",
      "estado": null,
      "semaforo": "verde",
      "nombre_agente": "Ana Pérez",
      "ramo": "Autos",
      "subramo": "Tradicional",
      "poliza_referencia": "888555-333",
      "aseguradora": "QUALITAS",
      "fecha_alta": "2026-11-01",
      "fecha_ultima_modificacion": "2026-12-01T17:20:00-06:00",
      "centro_emisor": null,
      "dias_fecha_alta": 30,
      "dias_etapa_actual": 2
    }
  ],
  "consultado_at": "2026-12-02T18:00:00-06:00"
}
```

---

## 5. ERRORES

| HTTP | Significado |
|------|-------------|
| **401** | Falta la key, es incorrecta, está revocada o expirada. |
| **403** | La key no tiene permiso para el listado (`listados.folios`) o no tiene workspace asociado. |

---

## Emisión de keys (lado G-SEA)

```bash
php artisan migrate
php artisan gsea:api-key 1 --name="GSEA"
```

La consola imprime la key **una sola vez** (`gsea_live_…`). Entrégala por canal seguro.
