<?php
declare(strict_types=1);

namespace Portal;

// Einfache Textauszeichnung für Newsletter: # Überschrift, - Liste, **fett**, [Text](https://…).
// Alles wird zuerst maskiert; fertiges HTML aus der Eingabe kommt nie durch.
final class Markup
{
    public static function html(string $text): string
    {
        $out = '';
        foreach (preg_split('/\n\s*\n/', trim(str_replace("\r", '', $text))) ?: [] as $block) {
            if (trim($block) === '') {
                continue;
            }
            if (preg_match('/^(#{1,2}) (.+)$/', trim($block), $m)) {
                $size = $m[1] === '#' ? 22 : 18;
                $out .= "<h2 style=\"margin:0 0 12px;font-size:{$size}px;line-height:1.25\">" . self::inline($m[2]) . '</h2>';
            } elseif (preg_match('/^- /', $block)) {
                $items = preg_split('/\n?^- /m', $block, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $out .= '<ul style="margin:0 0 16px;padding-left:22px">' . implode('', array_map(fn ($i) => '<li>' . self::inline(trim($i)) . '</li>', $items)) . '</ul>';
            } else {
                $out .= '<p style="margin:0 0 16px">' . nl2br(self::inline(trim($block))) . '</p>';
            }
        }
        return $out;
    }

    private static function inline(string $s): string
    {
        $s = e($s);
        $s = (string) preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $s);
        return (string) preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s()]+)\)/', '<a href="$2" style="color:#0062c4">$1</a>', $s);
    }

    // Für den Textteil der E-Mail
    public static function text(string $text): string
    {
        $text = (string) preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s()]+)\)/', '$1 ($2)', str_replace("\r", '', trim($text)));
        return (string) preg_replace(['/\*\*(.+?)\*\*/s', '/^#{1,2} /m'], ['$1', ''], $text);
    }
}
