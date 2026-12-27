<?php

namespace App\Services\Portfolio;

use Illuminate\Support\Str;

final class ProjectDescriptionHtml
{
    public static function toHtml(?string $description): string
    {
        if ($description === null) {
            return '';
        }

        $text = trim(str_replace(["\r\n", "\r"], "\n", $description));

        if ($text === '') {
            return '';
        }

        if (preg_match('/^<(p|h[1-6]|ul|ol|div|blockquote|table|pre)\b/i', $text) === 1) {
            return $text;
        }

        /** @var array<int, string> $blocks */
        $blocks = [];
        /** @var array<int, string> $paragraphLines */
        $paragraphLines = [];
        $inList = false;

        foreach (explode("\n", $text) as $rawLine) {
            $line = trim($rawLine);

            if ($line === '') {
                if ($paragraphLines !== []) {
                    $blocks[] = self::paragraphHtml($paragraphLines);
                    $paragraphLines = [];
                }

                if ($inList) {
                    $blocks[] = '</ul>';
                    $inList = false;
                }

                continue;
            }

            if (str_starts_with($line, '- ')) {
                if ($paragraphLines !== []) {
                    $blocks[] = self::paragraphHtml($paragraphLines);
                    $paragraphLines = [];
                }

                if (! $inList) {
                    $blocks[] = '<ul>';
                    $inList = true;
                }

                $item = trim(substr($line, 2));
                $blocks[] = '<li><p>'.self::formatInline($item).'</p></li>';

                continue;
            }

            if (str_ends_with($line, ':') && mb_strlen($line) <= 130) {
                if ($paragraphLines !== []) {
                    $blocks[] = self::paragraphHtml($paragraphLines);
                    $paragraphLines = [];
                }

                if ($inList) {
                    $blocks[] = '</ul>';
                    $inList = false;
                }

                $blocks[] = '<h2>'.e($line).'</h2>';

                continue;
            }

            if ($inList) {
                $blocks[] = '</ul>';
                $inList = false;
            }

            $paragraphLines[] = $line;
        }

        if ($paragraphLines !== []) {
            $blocks[] = self::paragraphHtml($paragraphLines);
        }

        if ($inList) {
            $blocks[] = '</ul>';
        }

        return implode("\n", $blocks);
    }

    public static function render(?string $description): string
    {
        return Str::sanitizeHtml(self::toHtml($description));
    }

    public static function toPlainText(?string $description): string
    {
        $html = self::render($description);

        if ($html === '') {
            return '';
        }

        $spaced = preg_replace('/<\/(p|h[1-6]|ul|ol|li|div|blockquote|tr)>/i', ' ', $html) ?? $html;
        $plain = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/\s+/u', ' ', trim($plain)) ?? '';
    }

    /**
     * @param  array<int, string>  $lines
     */
    private static function paragraphHtml(array $lines): string
    {
        $content = implode(' ', array_map(
            static fn (string $line): string => self::formatInline($line),
            $lines,
        ));

        return '<p>'.$content.'</p>';
    }

    private static function formatInline(string $line): string
    {
        if (
            preg_match('/^([^:\s][^:\n]{1,64}):(\s+(?!\/\/).+)$/u', $line, $matches) === 1
            && ! in_array(mb_strtolower($matches[1]), ['http', 'https', 'ftp'], true)
        ) {
            return '<strong>'.e($matches[1]).':</strong>'.e($matches[2]);
        }

        return e($line);
    }
}
