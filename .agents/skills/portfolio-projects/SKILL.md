---
name: portfolio-projects
description: Entrevistar al usuario sobre proyectos pasados y publicar/actualizar proyectos del portafolio en local (portofolio.test) y producción (andrespinto.com) usando la API /api/v1/portfolio y fotos/capturas de una carpeta local. Activate when the user wants to add, interview about, enrich, edit, preview or publish portfolio projects, attach screenshots from a local folder, or sync skills/gallery/covers on the portfolio site.
---

# Portfolio Projects — Entrevista y actualización agentica del portafolio

Este skill convierte una entrevista conversacional con el usuario (dueño del portafolio, desarrollador fullstack senior) en proyectos publicados en `andrespinto.com` y verificables en local (`http://portofolio.test`), usando imágenes desde una carpeta local del usuario.

## Arquitectura real del proyecto (verificada)

- **Modelo `Project`**: `title_es`/`title_en` (máx. 200), `excerpt_es`/`excerpt_en` (máx. 500), `description_es`/`description_en` (longText), `slug` único, `image_url`, `project_url`, `repo_url`, `sector` (string), `is_featured`, `is_visible`, `published_at`, `sort_order`.
- **Renderizado de descripción — CRÍTICO**: `resources/views/livewire/pages/projects/show.blade.php` renderiza HTML sanitizado (`$project->description_html` → `Str::sanitizeHtml`) con los estilos `.prose-neo.prose-project` (párrafos y viñetas justificados por CSS, títulos `h2`/`h3` a la izquierda).
  - **Formato preferido para nuevos proyectos/actualizaciones: HTML semántico** (`<p>`, `<h2>` para títulos de sección — NO uses `<h1>` porque el título del proyecto ya es `h1` —, `<ul><li><p>...</p></li></ul>` para viñetas, `<strong>` para etiquetas destacadas, `<em>`, `<a href>`). NO uses Markdown (`##`, `**`): sale literalmente en pantalla.
  - El **texto plano legacy** (párrafos con `\n\n`, líneas terminadas en `:` como títulos y viñetas `- `) sigue soportado automáticamente por compatibilidad (la vista lo convierte a HTML y Filament lo convierte al abrir editar), pero para contenido nuevo envía HTML directamente.
  - No pongas `<img>` dentro de `description` (las imágenes van en `cover_media_id` y `gallery`). El justificado ya lo aplica el CSS global: no hace falta `style` inline.
- **`image_url`** se renderiza con `asset($project->image_url)`. La API la rellena automáticamente con `storage/media/...` cuando pasas `cover_media_id`.
- **`is_visible`**: si es `false`, la ruta pública `/projects/{slug}` devuelve **404** (`Show::mount` hace `abort_unless($project->is_visible, 404)`).
- **`sector`**: los botones de filtro en `/projects` están **hardcodeados** a `['government', 'enterprise']` (en BD hay también proyectos con `fintech`). Avisar al usuario si elige otro sector (no tendrá pestaña de filtro propia en `/projects`, aunque sí salga en "All" y en su página).
- **Skills**: relación muchos-a-muchos con `skills`. `Skill.is_visible` controla si aparece en la sección de skills del **Home**. Al sincronizar skills por nombre (`skills: ["PHP", ...]`), la API:
  - Reutiliza skills existentes (búsqueda case-insensitive por `name_en` o `name_es`, ej. `"laravel"` → `Laravel`, `"APIs REST"` → `REST APIs`).
  - Crea las que falten con `is_visible = false` (no ensucian el Home; etiquetan solo el proyecto).
- **Galería**: hasta **12 imágenes** (`max_gallery_images`), cada una referencia `media_id` de un registro `Media` creado vía `POST /media`. La rejilla usa `aspect-[4/3]` y `object-cover`, y el lightbox muestra la imagen completa (`object-contain`).
- **Producción (Coolify)**:
  - App Laravel en `https://andrespinto.com` (y `www.andrespinto.com`). API bajo `https://andrespinto.com/api/v1/portfolio`.
  - La base de datos MariaDB es persistente y `RUN_SEEDER=false` (los deploys **no** sobrescriben proyectos con seeders).
  - Los archivos de Media Library viven en un volumen persistente (`/app/storage/app/public`), por lo que subir imágenes por API **no** se pierde en futuros deploys.
  - Las actualizaciones por API **no requieren git commit, git push ni redeploy**.

## Archivos de este skill

- `scripts/portfolio-api.ps1` — Cliente PowerShell 5.1 para la API. Nunca imprime el token. Lee las URLs desde `.env.coolify` (fallback a `http://portofolio.test` y `https://andrespinto.com`) y `PORTFOLIO_API_TOKEN` desde `.env.coolify` (fallback `.env`).
- `scripts/prepare-image.php` — Pre-optimiza imágenes locales a WebP recortadas/redimensionadas (usa `ImageProcessor` GD del proyecto, sin DB). El cliente lo llama automáticamente en `upload-media` (salvo GIF o `-SkipPrepare`).
- `references/api.md` — Referencia de endpoints, parámetros del script y ejemplos de payloads JSON.
- `references/interview-guide.md` — Guion de entrevista por fases, reglas de redacción senior en ES/EN y selección de capturas.

## Credenciales y configuración requerida

En `.env.coolify` (gitignored, nunca commitear):
```
PORTFOLIO_API_TOKEN=<token compartido con PORTFOLIO_API_TOKEN del servidor>
PORTFOLIO_API_LOCAL_URL=http://portofolio.test
PORTFOLIO_API_PROD_URL=https://andrespinto.com
```
Y en `.env` local (servidor local): `PORTFOLIO_API_TOKEN=<mismo valor>`.
En producción la variable `PORTFOLIO_API_TOKEN` está en las env vars de la aplicación en Coolify.

Verificación rápida de conexión (desde la raíz del proyecto):
```powershell
powershell -ExecutionPolicy Bypass -NoProfile -File .agents/skills/portfolio-projects/scripts/portfolio-api.ps1 -Target local -Action ping
powershell -ExecutionPolicy Bypass -NoProfile -File .agents/skills/portfolio-projects/scripts/portfolio-api.ps1 -Target production -Action ping
```
Si `ping` a `production` falla con `401`, pedir al usuario que revise que el token en `.env.coolify` coincide con `PORTFOLIO_API_TOKEN` en Coolify. Si devuelve `503`, la variable no está puesta en el entorno correspondiente.

## Trampa UTF-8 en Windows PowerShell 5.1 (IMPORTANTE)

- **NUNCA** escribas textos con tildes, `ñ`, comillas tipográficas o guiones largos (`–`) dentro de here-strings de un `.ps1` sin BOM ejecutado con `powershell -File`: PS 5.1 lee `.ps1` sin BOM como ANSI y corrompe los caracteres antes de enviarlos a la API.
- Escribe siempre los archivos JSON de payload y de `alt` **directamente con la herramienta `write`** (UTF-8 limpio) en una ruta temporal, y pásalos con `-JsonFile` (el script los lee en UTF-8 explícito y los envía sin BOM).
- Para subir imágenes con textos alt en español, pasa también `-JsonFile alt.json` con `{ "alt_es": "...", "alt_en": "..." }` (tiene prioridad sobre `-AltEs`/`-AltEn`).
- Para invocar la API desde tus scripts, llámala en el mismo proceso (`& $api ...`) en lugar de anidar `powershell -File ... | ConvertFrom-Json`.

## Reglas de seguridad y control del usuario (OBLIGATORIO)

1. **Nunca inventes datos reales**: no inventes métricas, nombres de clientes, años, resultados económicos, URLs ni tecnologías que el usuario no haya mencionado. Si no se sabe, pregunta o deja el campo opcional en `null`. Puedes redactar mejor lo que el usuario cuenta, no añadir logros falsos.
2. **Confidencialidad (NDA)**:
   - Pregunta si se pueden nombrar clientes institucionales o si debe anonimizarse ("dependencia gubernamental estatal", "organismo municipal").
   - Antes de subir capturas, **mira las imágenes con la herramienta `read`**. Si detectas datos personales de terceros (nombres, RFC, CURP, direcciones, correos), contraseñas, tokens, IPs internas o datos sensibles del cliente, **avisa al usuario** antes de subirlas y sugiere otra captura o recorte.
3. **Flujo por defecto: Local preview → aprobación → Publicar en producción**.
   - Primero aplica en `-Target local` para que el usuario vea la página renderizada en `http://portofolio.test`.
   - En local, para poder ver la vista previa pública (`/projects/{slug}`), el proyecto local puede guardarse con `is_visible: true` (es solo accesible en la máquina local del usuario). Indica claramente que está visible **solo en local**.
   - En producción **nunca** crees o publiques (`is_visible: true`) sin confirmación explícita del usuario. Si el usuario pide dejarlo oculto en vivo, sube con `is_visible: false`.
4. **Los 10 proyectos existentes en producción son del usuario: conservar y enriquecer.** No los sobrescribas masivamente ni cambies `slug` de un proyecto existente salvo que el usuario lo pida (cambiar `slug` cambia su URL pública).
   - No hay endpoint `DELETE /projects` por diseño. Despublicar = `PATCH is_visible: false`, solo si el usuario lo pide.
   - `DELETE /media` solo borra media **no referenciada** en portada o galería (si está en uso devuelve `409`); úsalo solo con permiso del usuario tras reemplazar una imagen.
5. **IDs de `Media` son distintos en local y en producción.** Los `media_id` devueltos por subidas en `-Target local` solo valen en local. Al publicar en `-Target production`, **vuelve a subir** las imágenes originales a producción y usa los nuevos `data.id` que devuelva producción.
6. **No hagas `git commit` ni `git push`** para actualizar contenido del portafolio: la API escribe directamente en BD y Media Library. Solo haz commit si el usuario lo pide explícitamente.

## Flujo de trabajo completo

### Paso 1 — Determinar si es proyecto nuevo o enriquecer uno existente
- Lista los proyectos actuales de producción:
  ```powershell
  powershell -ExecutionPolicy Bypass -NoProfile -File .agents/skills/portfolio-projects/scripts/portfolio-api.ps1 -Target production -Action list-projects
  ```
- Si el usuario quiere **enriquecer uno existente**, trae su ficha completa (`get-project -Target production -Slug <slug>`) y:
  - Úsala como base para la entrevista: muestra al usuario un resumen breve de lo que ya hay y pregunta solo lo que falta o lo que quiere mejorar (no vuelvas a preguntar lo que ya está bien).
  - Si lo vas a previsualizar en local y ese `slug` no existe en local, créalo primero en local con los datos de producción (`create-project -Target local`) para luego actualizarlo con lo nuevo.

### Paso 2 — Entrevistar (modo guiado o brain-dump)
- Sigue `references/interview-guide.md`. Adáptate al estilo del usuario:
  - **Modo entrevista**: bloques cortos de 3–5 preguntas por turno (usa la herramienta `question` para opciones cerradas como `sector`, `is_featured`, selección de portada, o pregunta abierta conversacional para relatos).
  - **Brain-dump**: si el usuario pega textos, documentos o notas largas, extrae los datos sin hacerle repetir nada y pregúntale únicamente por huecos importantes (problema, tu rol, stack, resultados, confidencialidad, imágenes).

### Paso 3 — Redactar contenido bilingüe de calidad
- Redacta **ES y EN de forma nativa** (no traducción literal palabra por palabra): tono profesional de desarrollador fullstack senior, claro, concreto, orientado a problema → solución → impacto.
- Longitudes recomendadas:
  - `excerpt_*`: 140–280 caracteres (máximo técnico 500).
  - `description_*`: 2–5 párrafos cortos (`<p>...</p>`) y/o bloques con títulos `<h2>` seguidos de listas de 4–8 viñetas (`<ul><li><p>...</p></li></ul>`), todo en **HTML semántico** (puedes unir bloques con `\n`). Los títulos `h2` se escriben como títulos limpios, **sin `:` final**. Ejemplo:
    ```html
    <p>Plataforma geoespacial desarrollada para la administración catastral municipal, integrando cartografía digital y gestión tributaria.</p>
    <h2>Funcionalidades principales</h2>
    <ul>
    <li><p>Mapa interactivo con georreferenciación de predios</p></li>
    <li><p>Motor de valuación conforme a normativa estatal</p></li>
    <li><p>Integración con el Registro Público de la Propiedad</p></li>
    </ul>
    <h2>Mi contribución</h2>
    <p>Lideré el diseño de la arquitectura backend en Laravel, el motor de cálculo predial y las integraciones externas.</p>
    ```
- Mapea `skills` a nombres `name_en` existentes obtenidos con `list-skills` (para reutilizar IDs e iconos). Propón entre 4 y 8 skills principales del proyecto (no una lista infinita).

### Paso 4 — Selección y verificación visual de imágenes desde carpeta local
1. Pide la ruta de la carpeta local al usuario (p. ej. `C:\Users\Andres\Pictures\catastro` o una ruta relativa). Verifica que existe.
2. Lista los archivos de imagen (`*.png`, `*.jpg`, `*.jpeg`, `*.webp`, `*.gif`, `*.avif`) ordenados por nombre.
3. **Abre las imágenes con la herramienta `read`** para entender qué muestra cada una, descartar duplicados/malas capturas, proponer la mejor portada y ordenar la galería con una narrativa lógica.
4. Propón al usuario: cuál usar de portada, cuáles van a galería y en qué orden, con `caption_es`/`caption_en` y `alt_es`/`alt_en` propuestos. Deja que el usuario ajuste nombres/orden con una pregunta sencilla.
5. Para la portada (`preset: cover` recorta a 16:9 centrado), **comprueba que el recorte no corta elementos clave**:
   - Puedes pre-generar el WebP local con `scripts/prepare-image.php` y abrir el `.webp` resultante con `read` antes de subir.
   - Si la imagen tiene texto/pestañas importantes arriba o abajo y el recorte 16:9 las corta, usa `preset: free` (mantiene proporción; en tarjetas y hero ya usa CSS `object-cover`) y avisa al usuario.

### Paso 5 — Aplicar en local y previsualizar
1. Sube portada y galería en local (`upload-media -Target local`), guardando los `data.id` devueltos.
   - Portada: `-Preset cover` (o `free` si aplica).
   - Galería: `-Preset standard` (4:3, coincide con la rejilla) o `-Preset free` si el usuario prefiere conservar el encuadre completo.
2. Guarda un archivo `project-payload.json` temporal (fuera de git, p. ej. en `$env:TEMP`, o en `.tmp-portfolio/` que borres después) con los campos del proyecto. Incluye `cover_media_id`, `skills` (array de strings), `gallery` (array ordenado de `{media_id, caption_es, caption_en}`) e `is_visible: true` **solo en local** (para que la URL de preview responda 200).
3. Crea (`create-project`) o actualiza (`update-project -Slug ...`) en `-Target local`.
4. Verifica por HTTP (usa `curl.exe` con la URL completa):
   - `http://portofolio.test/projects/<slug>?lang=es` → **200**
   - `http://portofolio.test/projects/<slug>?lang=en` → **200**
   - La URL de la imagen de portada (`urls.image` de la respuesta de la API) → **200**
5. Muestra al usuario un resumen claro en español (o su idioma) con:
   - Títulos ES/EN, slug, sector, skills asociados (marca cuáles son nuevos), nº de imágenes en galería.
   - Links locales para abrir en navegador:
     - `http://portofolio.test/projects/<slug>?lang=es`
     - `http://portofolio.test/projects/<slug>?lang=en`
     - Panel Filament local: `urls.admin` devuelto por la API.
6. Pregunta explícitamente con la herramienta `question`: **Publicar en producción ahora / Seguir editando antes de publicar / Subir a producción como oculto (`is_visible: false`)**.

### Paso 6 — Publicar en producción (solo tras aprobación explícita)
1. Si el usuario pide cambios en chat, vuelve a aplicar en local, actualiza el resumen y repite la confirmación.
2. Cuando apruebe publicar (o publicar oculto):
   - Sube portada y cada imagen de galería en `-Target production` (desde los archivos originales o los WebP preparados, nunca reusando `media_id` de local). Recoge los nuevos `data.id`.
   - Construye el payload de producción con esos `media_id` de producción e `is_visible: true` (o `false` si pidió oculto).
   - Para proyecto **nuevo**: `create-project -Target production` (si el `slug` ya existe en producción, detente y pregunta si debe actualizar ese existente con `update-project` en vez de crear otro).
   - Para proyecto **existente**: `update-project -Target production -Slug <slug_original>` con solo los campos a actualizar + `cover_media_id` + `gallery` + `skills` (recuerda: `skills` y `gallery` reemplazan la lista completa cuando se envían — pásalos completos para conservarlos).
3. Verifica en producción con `curl.exe`:
   - `https://andrespinto.com/projects/<slug>?lang=es` → **200**
   - `https://andrespinto.com/projects/<slug>?lang=en` → **200**
   - URL de imagen de portada (`https://andrespinto.com/storage/media/...`) → **200**
   - Si tienes URLs en galería en la respuesta de la API, verifica también que al menos una devuelve **200**.
4. Entrega al usuario los links finales en vivo (`https://andrespinto.com/projects/<slug>`) y el link de edición en Filament producción (`urls.admin` de la respuesta de producción). Limpia los archivos temporales JSON que hayas creado.
