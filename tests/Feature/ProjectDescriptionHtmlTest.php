<?php

use App\Services\Portfolio\ProjectDescriptionHtml;

it('returns an empty string for null or blank descriptions', function (): void {
    expect(ProjectDescriptionHtml::toHtml(null))->toBe('')
        ->and(ProjectDescriptionHtml::toHtml(''))->toBe('')
        ->and(ProjectDescriptionHtml::toHtml("  \r\n\t  "))->toBe('')
        ->and(ProjectDescriptionHtml::render(null))->toBe('')
        ->and(ProjectDescriptionHtml::toPlainText(null))->toBe('');
});

it('converts legacy plain text into paragraphs headings and lists', function (): void {
    $text = implode("\n", [
        'Plataforma de gestión de trámites para dependencias públicas.',
        '',
        'Funcionalidades principales:',
        '- Mapa interactivo con georreferenciación',
        '- Motor de cálculo predial',
        '',
        'Mi contribución:',
        'Lideré la arquitectura backend.',
    ]);

    $expected = implode("\n", [
        '<p>Plataforma de gestión de trámites para dependencias públicas.</p>',
        '<h2>Funcionalidades principales:</h2>',
        '<ul>',
        '<li><p>Mapa interactivo con georreferenciación</p></li>',
        '<li><p>Motor de cálculo predial</p></li>',
        '</ul>',
        '<h2>Mi contribución:</h2>',
        '<p>Lideré la arquitectura backend.</p>',
    ]);

    expect(ProjectDescriptionHtml::toHtml($text))->toBe($expected);
});

it('parses section titles separated from bullets by a single newline', function (): void {
    $text = "Funcionalidades:\n- Uno\n- Dos\n\nImpacto:\nResultado medible.";

    $html = ProjectDescriptionHtml::toHtml($text);

    expect($html)->toContain('<h2>Funcionalidades:</h2>')
        ->and($html)->toContain('<ul>')
        ->and($html)->toContain('<li><p>Uno</p></li>')
        ->and($html)->toContain('<li><p>Dos</p></li>')
        ->and($html)->toContain('</ul>')
        ->and($html)->toContain('<h2>Impacto:</h2>')
        ->and($html)->toContain('<p>Resultado medible.</p>')
        ->and(substr_count($html, '<ul>'))->toBe(1);
});

it('emits uniform h2 headings and keeps overlong colon lines as paragraphs', function (): void {
    $maxHeadingLine = str_repeat('a', 129).':';
    $overlongLine = str_repeat('b', 130).':';

    $html = ProjectDescriptionHtml::toHtml("Sección corta:\nTexto\n\n{$overlongLine}");

    expect(mb_strlen($maxHeadingLine))->toBe(130)
        ->and(mb_strlen($overlongLine))->toBe(131)
        ->and(ProjectDescriptionHtml::toHtml($maxHeadingLine))->toBe('<h2>'.$maxHeadingLine.'</h2>')
        ->and($html)->toContain('<h2>Sección corta:</h2>')
        ->and($html)->toContain('<p>'.e($overlongLine).'</p>')
        ->and($html)->not->toContain('<h3>')
        ->and($html)->not->toContain('<h1>');
});

it('applies strong lead-in formatting in bullets and paragraphs without breaking urls', function (): void {
    $text = implode("\n", [
        '- Integración SAT: conexión con el PAC autorizado',
        '- Simple bullet without label',
        '',
        'Reto técnico: escalar el cálculo de impuestos.',
        '',
        'https://example.com/ruta',
        '',
        'http://example.com',
        '',
        'https: //example.com con espacio',
        '',
        'Nota: // comentario protegido',
    ]);

    $html = ProjectDescriptionHtml::toHtml($text);

    expect($html)->toContain('<li><p><strong>Integración SAT:</strong> conexión con el PAC autorizado</p></li>')
        ->and($html)->toContain('<li><p>Simple bullet without label</p></li>')
        ->and($html)->toContain('<p><strong>Reto técnico:</strong> escalar el cálculo de impuestos.</p>')
        ->and($html)->toContain('https://example.com/ruta')
        ->and($html)->not->toContain('<strong>https</strong>')
        ->and($html)->not->toContain('<strong>http</strong>')
        ->and($html)->toContain('<p>https: //example.com con espacio</p>')
        ->and($html)->toContain('<p>Nota: // comentario protegido</p>');
});

it('joins multi-line paragraphs with spaces and normalizes CRLF line endings', function (): void {
    $text = "Primera línea del párrafo\r\nsegunda línea del mismo párrafo.\r\n\r\nOtro párrafo.";

    expect(ProjectDescriptionHtml::toHtml($text))
        ->toBe("<p>Primera línea del párrafo segunda línea del mismo párrafo.</p>\n<p>Otro párrafo.</p>");
});

it('is idempotent when converting plain text and html', function (): void {
    $legacy = "Intro del proyecto.\n\nMódulos:\n- Módulo A: detalle\n- Módulo B\n\nReto técnico: explicación breve.";

    $firstPass = ProjectDescriptionHtml::toHtml($legacy);

    expect(ProjectDescriptionHtml::toHtml($firstPass))->toBe($firstPass);
});

it('passes through existing block html unchanged in toHtml', function (): void {
    $html = "<h2>Sección</h2>\n<p>Hola <strong>mundo</strong> &amp; más</p>\n<ul><li><p>Uno</p></li></ul>";

    expect(ProjectDescriptionHtml::toHtml($html))->toBe($html)
        ->and(ProjectDescriptionHtml::toHtml('  '.$html.'  '))->toBe($html);
});

it('preserves exact words and punctuation after converting legacy descriptions', function (): void {
    $samples = [
        implode("\n", [
            'Sistema de catastro municipal desarrollado para municipios mexicanos, integrando cartografía digital y administración fiscal.',
            '',
            'Funcionalidades principales:',
            '- Mapa catastral interactivo con georreferenciación de predios & capas GIS',
            '- Motor de valuación conforme a normativa estatal ("valuación" \'unitaria\')',
            '- Integración con el Registro Público de la Propiedad',
            '- Gestión de RFC, CURP y pagos referenciados al 100%',
            '',
            'Reto técnico: integrar sistemas legacy sin documentación con reglas fiscales cambiantes y validaciones del SAT.',
            '',
            'Mi contribución:',
            'Lideré la arquitectura backend en Laravel 12 & PHP 8.3; diseñé las APIs REST y la capa de seguridad.',
        ]),
        implode("\n", [
            'Plataforma logística para envíos internacionales "puerta a puerta" con rastreo en tiempo real.',
            'Soporte multi-transportista, cálculo de tarifas y generación de guías aéreas y marítimas.',
            '',
            'Componentes clave:',
            '- Cotizador multi-moneda (MXN, USD & EUR)',
            '- Rastreo en vivo vía webhooks (disponible en https://example.com/track)',
            '- Dashboard operativo con KPIs de entrega (SLA > 98%)',
            '',
            'Resultados reales:',
            'Reducción del 35% en tiempos de captura y eliminación del uso de papel en sucursales.',
        ]),
        "Párrafo único con caracteres especiales: comillas \"dobles\" y 'simples', signos < & >, acentos áéíóú ñ y símbolo ©.",
    ];

    $normalize = static function (string $text): string {
        $lines = preg_split('/\R/u', $text) ?: [];
        $cleaned = array_map(
            static fn (string $line): string => preg_replace('/^\s*-\s+/u', '', trim($line)) ?? '',
            $lines,
        );

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $cleaned)) ?? '');
    };

    foreach ($samples as $sample) {
        $html = ProjectDescriptionHtml::toHtml($sample);
        $extracted = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        expect($normalize($extracted))->toBe($normalize($sample));
    }
});

it('render removes scripts and dangerous attributes while keeping safe html and justify style', function (): void {
    $dirty = '<p style="text-align: justify" onclick="evil()"><strong>Hola</strong> mundo</p>'
        .'<script>alert(1)</script>'
        .'<a href="javascript:alert(2)" onmouseover="x()">enlace</a>';

    $clean = ProjectDescriptionHtml::render($dirty);

    expect($clean)->not->toContain('<script')
        ->and($clean)->not->toContain('alert(1)')
        ->and($clean)->not->toContain('alert(2)')
        ->and($clean)->not->toContain('onclick')
        ->and($clean)->not->toContain('onmouseover')
        ->and($clean)->toContain('<strong>Hola</strong>')
        ->and($clean)->toContain('text-align: justify');
});

it('render escapes plain text input safely', function (): void {
    $clean = ProjectDescriptionHtml::render('Uso de PHP & MySQL con <b>negrita</b> en texto plano.');

    expect($clean)->not->toContain('<b>')
        ->and($clean)->toContain('&lt;b&gt;negrita&lt;/b&gt;')
        ->and($clean)->toContain('PHP &amp; MySQL');
});

it('toPlainText separates blocks with spaces and removes all tags', function (): void {
    $legacy = "Intro corta.\n\nCaracterísticas:\n- Uno\n- Dos";
    $plain = ProjectDescriptionHtml::toPlainText($legacy);

    expect($plain)->toBe('Intro corta. Características: Uno Dos')
        ->and($plain)->not->toContain('<')
        ->and($plain)->not->toContain("\n");

    $fromHtml = ProjectDescriptionHtml::toPlainText('<h2>Título</h2><p>Párrafo con <strong>negrita</strong> &amp; más</p>');
    expect($fromHtml)->toBe('Título Párrafo con negrita & más');
});

it('treats plain text mentioning block tags mid-sentence as escaped text not html passthrough', function (): void {
    $text = 'Menciona una etiqueta <p> y <ul> dentro de una frase normal.';

    expect(ProjectDescriptionHtml::toHtml($text))->toBe('<p>'.e($text).'</p>')
        ->and(ProjectDescriptionHtml::render($text))->toContain('&lt;p&gt;');
});

it('toPlainText keeps inline punctuation intact and strips script contents', function (): void {
    expect(ProjectDescriptionHtml::toPlainText('<p><strong>Hola</strong>, mundo</p><p>Otro</p>'))
        ->toBe('Hola, mundo Otro')
        ->and(ProjectDescriptionHtml::toPlainText('<p>Texto válido</p><script>alert(1)</script>'))
        ->toBe('Texto válido');
});
