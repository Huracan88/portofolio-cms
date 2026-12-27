# Guía de entrevista y redacción — Portafolio de desarrollador senior

Objetivo: extraer historias reales y sólidas del pasado profesional del usuario y convertirlas en proyectos bilingües convincentes para clientes/empleadores técnicos, sin inventar datos.

Perfil del autor: desarrollador fullstack senior con **17+ años de experiencia** (desde ~2008), fuerte en PHP/Laravel y ecosistema mexicano de gobierno/empresa (trámites, catastro, FIEL/SAT, CFDI, nómina, logística), además de otros stacks que cuente.

## Principios de entrevista agentica
1. **Escuchar primero, preguntar poco cada vez**: bloques de 3–5 preguntas máximo por turno. Si el usuario da respuestas largas, resume lo entendido en 2 líneas y avanza.
2. **Si el usuario pega documentación** (PDFs convertidos a texto, README, specs, memoria técnica, correo descriptivo): extráelo todo y salta las preguntas ya respondidas.
3. **Profundizar donde un senior brilla**: no se trata solo de "qué hace el sistema", sino de **problema real**, **decisiones técnicas**, **dificultades superadas** y **resultado**.
4. **Respetar el NDA**: ofrece siempre opciones de anonimato (sin nombre de organismo/empresa, sin capturas de datos sensibles).
5. **Terminar con propuesta concreta**: nunca dejes una entrevista colgada sin pasar a redacción y preview.

---

## Fase A — Encuadre y confidencialidad (2–3 preguntas)
1. ¿Es un proyecto **nuevo** o quieres enriquecer uno de los 10 que ya están? (Si es enriquecer, lista los existentes en producción para que elija fácil).
2. ¿Podemos mencionar el **cliente/institución** por nombre, o prefieres anonimizar ("un municipio", "dependencia estatal", "empresa logística internacional")? ¿Hay restricciones de NDA?
3. ¿En qué **época/año** se desarrolló? (Se puede reflejar en `published_at` o solo mencionarlo en contexto — ver notas abajo sobre `published_at`).

> Nota sobre fechas: `published_at` se muestra en orden/admin pero en las tarjetas públicas actuales no se renderiza una fecha de proyecto (solo badges de sector y FEATURED). Si quieres incluir el año o rango (ej. "2021–2023") en la ficha, hazlo naturalmente en el texto de descripción ("Proyecto desarrollado en 2021...") o como dato del relato, no inventes `published_at` exactos sin sentido — puedes usar una fecha representativa del año de cierre si el usuario la confirma.

## Fase B — El núcleo del proyecto (3–4 preguntas)
1. **Problema antes**: ¿Cómo se hacía antes el proceso (papel, Excel, procesos manuales, sistemas obsoletos)? ¿Qué dolía más (tiempos, errores, falta de trazabilidad)?
2. **Qué construiste**: Describe el sistema y sus **módulos principales** (portal ciudadano, motor de cálculo, back-office, app móvil, integraciones externas...).
3. **Tu rol exacto**: ¿Líder técnico, arquitecto y dev principal, único desarrollador, parte de un equipo? ¿De cuántas personas era el equipo si aplica?
4. **Usuario final y escala**: ¿Quiénes lo usaban (ciudadanos, funcionarios, clientes internos) y cuántos aproximadamente? ¿Volumen orientativo (expedientes/mes, predios, empleados, guías/día)? Solo cifras aproximadas que el usuario confirme como reales.

## Fase C — Profundidad técnica y diferenciadores (3 preguntas)
1. **Stack real**: Lenguajes, frameworks, BD, librerías de mapas/reportes/firma, infraestructura (Linux, Docker, Nginx, Windows Server), integraciones externas (SAT/PAC, pasarelas Stripe/Conekta, GIS/Leaflet/PostGIS, RFID, biométricos).
2. **El reto técnico más interesante**: ¿Qué fue lo más complejo de resolver y cómo lo resolviste? (Integraciones legacy sin documentación, concurrencia, rendimiento de consultas GIS, seguridad/cadena de custodia documental, alta disponibilidad, reglas fiscales cambiantes).
3. **Sector y ubicación en el portafolio**:
   - Sector: `government` (gobierno/trámites/catastro), `enterprise` (empresa/nómina/logística) u otro como `fintech` (avisar que los botones de filtro de `/projects` actualmente solo muestran `government` y `enterprise` — preguntar si prefiere usar uno de esos dos para que tenga pestaña propia).
   - ¿Es **proyecto destacado** (`is_featured`, aparece en Home)? ¿En qué **orden** (`sort_order` — menores primero)?

## Fase D — Resultados e impacto (1–3 preguntas, NO inventar)
1. ¿Qué resultados medibles hubo? (Ej. reducción de tiempos de trámite de X a Y, % menos papel/errores, número de usuarios o transacciones procesadas, cobertura de N municipios). **Si no recuerda cifras exactas**, ofrece usar impacto cualitativo real ("eliminó el manejo físico de expedientes entre departamentos", "automatizó la conciliación bancaria diaria") en vez de cifras inventadas.
2. Links públicos: ¿Tiene URL en vivo (`project_url`) o repositorio público (`repo_url`)? Si son privados o intranet, déjalos en `null` (no mostrar botones vacíos).

---

## Transformación a campos del CMS

### Títulos (`title_en` / `title_es`)
- Claros y específicos, evitar nombres genéricos de tesis.
- ES: `"Sistema Municipal de Catastro y Valuación Predial"`, EN: `"Municipal Cadastre and Property Valuation System"`.

### Excerpts (`excerpt_en` / `excerpt_es`)
- 1–2 frases (140–280 caracteres): qué es + para quién + principal beneficio.
- Revisar límite estricto de **500 caracteres** antes de enviar.

### Descripciones (`description_en` / `description_es`) — HTML SEMÁNTICO
Estructura recomendada (~200–450 palabras por idioma, adaptable):
```html
<p>[Contexto, problema y solución general, con quién lo necesitaba y tu rol si cabe]</p>

<h2>[Título de sección limpio — ej. Funcionalidades principales / Key features]</h2>
<ul>
<li><p>[Módulo o funcionalidad clave 1, concreta]</p></li>
<li><p>[Módulo 2]</p></li>
<li><p>[Integración técnica relevante]</p></li>
<li><p>[Seguridad / firma / trazabilidad / rendimiento]</p></li>
</ul>

<h2>[Desafío técnico / Technical challenge]</h2>
<p>[1 párrafo breve explicando un reto real y su solución; puedes usar <strong>etiqueta:</strong> al inicio]</p>

<h2>[Mi rol / Impacto — solo si el usuario dio datos o impacto real]</h2>
<p>[Párrafo corto o lista <ul><li><p>...</p></li></ul> con resultados reales]</p>
```
Reglas de formato:
- Usa **HTML semántico**: `<p>` para contexto y párrafos, `<h2>` para secciones (títulos limpios sin `:` obligatorio), `<ul><li><p>` para módulos/viñetas, `<strong>` para etiquetas destacadas y `<em>` / `<a href>` cuando aporten.
- Prohibido dentro de `description_*`:
  - Encabezados `<h1>` (el título del proyecto ya es `h1`) ni `<img>` (las imágenes van en `cover_media_id` y `gallery`).
  - Sintaxis Markdown (`**negrita**`, `## encabezados`, `[link](url)` — sale literal; para URLs usa `<a href="...">` o el campo `project_url`).
- El sitio **justifica automáticamente párrafos y listas por CSS**, por lo que no hace falta poner `style="text-align: justify"` inline (los títulos `h2`/`h3` quedan alineados a la izquierda).

### Mapeo de skills
- Llama a `list-skills` antes de mapear para usar exactamente los `name_en` existentes (ej. usar `"REST APIs"` en lugar de `"API"` o `"API REST"`, y `"MySQL / MariaDB"` en lugar de `"MySQL"` para reutilizar el skill e icono existentes).
- Mantén entre **4 y 8 skills** representativos del proyecto (los que un reclutador/cliente buscaría ver primero). Los que falten en el catálogo la API los crea con `is_visible=false` para no alterar la sección de skills del Home.

---

## Selección de imágenes desde carpeta local

1. Recibe la ruta de carpeta. Lista archivos ordenados naturalmente (por número o nombre).
2. Inspecciona **visualmente** las imágenes con la herramienta `read` (puedes leer varias en paralelo si no son demasiadas — lotes de 3–4).
3. Evalúa para cada imagen:
   - ¿Qué pantalla o módulo muestra? ¿Es clara, está nítida, tiene datos de relleno o datos reales?
   - ¿Contiene información sensible? (RFCs, CURPs, nombres y domicilios reales de ciudadanos, salarios de empleados, credenciales, tokens en URL/barras de navegador, IPs internas). Si sí, avisa explícitamente al usuario y pide captura limpia o permiso.
   - ¿Es horizontal/landscape o vertical? Para portada preferir landscape ≥ 16:10.
4. Propuesta al usuario (en tabla o lista corta):
   - Portada sugerida (archivo X + preset `cover` 16:9 o `free`) y por qué.
   - Lista ordenada de galería (archivo → caption ES / EN). Máximo 12 (si hay más, sugerir las 8–12 mejores).
5. Si `preset: cover` recorta mucho una interfaz vertical o corta encabezados importantes, usa `-Preset free` (CSS de portada usa `object-cover max-h-96` y en tarjetas `h-full` con `object-cover`, así que igual se verá bien; verifica visualmente abriendo local).
