# Referencia de API `/api/v1/portfolio`

Base URLs:
- Local: `http://portofolio.test/api/v1/portfolio`
- Producción: `https://andrespinto.com/api/v1/portfolio`

Autenticación: `Authorization: Bearer <PORTFOLIO_API_TOKEN>` y `Accept: application/json`.
Rate limit: `120` peticiones/minuto. Formato de respuesta JSON estándar de Laravel API Resources: objeto único y colecciones vienen envueltos en `{"data": ...}`.

## Uso del script `scripts/portfolio-api.ps1`

Invocar siempre desde la raíz del proyecto con Herd PowerShell (sin bloques de comandos inline con comillas dobles anidadas; mejor usar `-JsonFile`):

```powershell
$api = ".agents/skills/portfolio-projects/scripts/portfolio-api.ps1"
powershell -ExecutionPolicy Bypass -NoProfile -File $api -Target local -Action ping
```

| Action | Endpoint | Parámetros adicionales |
| --- | --- | --- |
| `ping` | `GET /projects` | Devuelve `{ok, target, base_url, projects_count}` (o error JSON y exit 1). |
| `list-projects` | `GET /projects` | `-Query texto` (filtra por título o slug). Incluye borradores ocultos. |
| `get-project` | `GET /projects/{slug}` | `-Slug obligatorio` |
| `list-skills` | `GET /skills` | Lista todos los skills (incluye `is_visible: false`). |
| `create-skill` | `POST /skills` | `-JsonFile path.json` con `{name_en, name_es?, level?, group?, is_visible?}`. |
| `create-project` | `POST /projects` | `-JsonFile path.json` → devuelve `201` con `data`. |
| `update-project` | `PATCH /projects/{slug}` | `-Slug obligatorio`, `-JsonFile path.json` (parcial, solo campos enviados). |
| `upload-media` | `POST /media` (multipart) | `-FilePath ruta` (obligatorio), `-Preset cover\|standard\|square\|free`, `-AltEs texto`, `-AltEn texto`, `-MaxWidth 1600`, `-Quality 80`, `-SkipPrepare`. |
| `update-media` | `PATCH /media/{id}` | `-Id obligatorio`, `-JsonFile` con `{alt_es?, alt_en?, collection?}`. |
| `delete-media` | `DELETE /media/{id}` | `-Id obligatorio`. Devuelve `409` si la imagen está en portada o galería. |

### Notas sobre `upload-media`
- Por defecto **pre-optimiza en local a WebP** usando `scripts/prepare-image.php` (recorte centrado según preset + resize a `MaxWidth` + calidad `Quality`), luego sube el `.webp` pequeño (rápido y sin límites de `upload_max_filesize`). Enviar al servidor con `preset=free` para no volver a recortar.
- `-Preset cover`: recorte **16:9** (recomendado para portada).
- `-Preset standard`: recorte **4:3** (coincide con la rejilla de galería).
- `-Preset square`: recorte **1:1**.
- `-Preset free`: sin recorte, solo resize y WebP.
- GIFs no se pre-procesan ni convierten a WebP (se conservan animados).

Si un comando falla, el script imprime JSON con `{"ok": false, "error": "API error (HTTP 422) ...: {...}"}` y termina con código de salida `1`. Lee el cuerpo del error (`errors.campo`) para corregir el payload.

## Payloads de Project

### Crear (`create-project`)
Campos requeridos: `title_en` (string ≤200). Todo lo demás es opcional.

- `title_es` (si se omite o null, se copia `title_en`)
- `slug` (string `alpha_dash` ≤250, único; si se omite se genera desde `title_en` con sufijos `-2`, `-3` automáticos)
- `excerpt_es`, `excerpt_en` (string ≤500 o null)
- `description_es`, `description_en` (**texto plano**, saltos `\n`, máx. 50000)
- `cover_media_id` (ID de `Media` existente no borrado — tiene prioridad sobre `image_url`) o `image_url` (string ≤500, también admite `images/projects/fallback.jpg`)
- `project_url`, `repo_url` (URL válida con `http://` o `https://` o null)
- `sector` (string ≤50 o null — ej. `"government"`, `"enterprise"`, `"fintech"`)
- `is_featured` (bool, default `false`)
- `is_visible` (bool, default **`false`** en el API si no lo indicas)
- `published_at` (fecha ISO opcional; si `is_visible=true` y no se envía, el servidor pone `now()`)
- `sort_order` (int ≥0; si no se envía al crear, usa `max(sort_order) + 1` para anexar al final)
- `skills` (array de strings con nombres, ej. `["PHP", "Laravel", "PostgreSQL"]` — matchea existentes case-insensitive o crea nuevos con `is_visible=false`)
- `skill_ids` (array opcional de IDs enteros existentes — se fusionan con `skills`)
- `gallery` (array de hasta 12 objetos; **si se envía en PATCH, reemplaza toda la galería**; omitir la clave `gallery` en PATCH la deja intacta):
  - `media_id` (entero obligatorio, único dentro del array)
  - `caption_es` (string ≤255 o null)
  - `caption_en` (string ≤255 o null)
  - `alt_es`, `alt_en` (opcionales — actualizan el `alt` del registro `Media` subyacente)

### Ejemplo completo de JSON de creación local
```json
{
  "title_en": "Municipal Cadastre and Property Valuation Platform",
  "title_es": "Plataforma Municipal de Catastro y Valuación Predial",
  "excerpt_en": "Geospatial cadastre platform with interactive maps, property valuation and public registry integration for Mexican municipalities.",
  "excerpt_es": "Plataforma catastral geoespacial con mapas interactivos, valuación predial e integración con el Registro Público para municipios mexicanos.",
  "description_en": "Comprehensive cadastral administration system built for Mexican municipalities, connecting digital cartography with fiscal property management.\n\nKey features:\n- Interactive cadastral map with parcel georeferencing\n- Property valuation engine compliant with state regulations\n- Property account management and referenced payments\n\nMy contribution:\nDesigned and led backend architecture in Laravel, valuation engine development and public registry integrations.",
  "description_es": "Sistema integral de gestión catastral desarrollado para municipios mexicanos, conectando cartografía digital y administración fiscal.\n\nFuncionalidades principales:\n- Mapa catastral interactivo con georreferenciación de predios\n- Motor de valuación conforme a normativa estatal\n- Gestión de cuenta predial y pagos referenciados\n\nMi contribución:\nLideré la arquitectura backend en Laravel, el desarrollo del motor de valuación y las integraciones con el Registro Público.",
  "sector": "government",
  "project_url": null,
  "repo_url": null,
  "is_featured": true,
  "is_visible": true,
  "sort_order": 2,
  "skills": ["PHP", "Laravel", "MySQL / MariaDB", "JavaScript ES6+", "REST APIs"],
  "cover_media_id": 12,
  "gallery": [
    { "media_id": 13, "caption_es": "Mapa catastral interactivo", "caption_en": "Interactive cadastral map" },
    { "media_id": 14, "caption_es": "Módulo de valuación predial", "caption_en": "Property valuation module" }
  ]
}
```

### Actualización parcial (`update-project`)
Solo se modifican los campos incluidos en el JSON:
- `{"is_visible": true}` → publica un borrador.
- `{"is_featured": true, "sort_order": 1}` → destacar y ordenar.
- `{"skills": ["PHP", "Laravel"]}` → reemplaza los skills asignados por esos.
- Omitir `skills` → no cambia los skills actuales. Omitir `gallery` → no cambia la galería actual.

## Estructura de `data` en la respuesta de Project
```json
{
  "id": 15,
  "slug": "...",
  "title_es": "...",
  "title_en": "...",
  "image_url": "storage/media/<uuid>.webp",
  "is_visible": true,
  "skills": [{ "id": 2, "name_en": "Laravel", "name_es": "Laravel" }],
  "gallery": [{ "id": 1, "media_id": 13, "caption_es": "...", "caption_en": "...", "url": "https://...", "relative_url": "storage/media/..." }],
  "urls": {
    "public": "https://andrespinto.com/projects/slug",
    "admin": "http://portofolio.test/admin/projects/15/edit",
    "image": "https://.../storage/media/<uuid>.webp"
  }
}
```
