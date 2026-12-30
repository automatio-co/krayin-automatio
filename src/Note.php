<?php

namespace Automatio\Krayin;

/**
 * An answer as a note. Krayin shows a note as plain text and without line breaks, so the marks of Markdown go,
 * headings end with a colon and each point starts with a dot.
 */
class Note
{
    public static function text(string $markdown): string
    {
        $text = preg_replace_callback(
            '~\[([^\]\n]+)\]\((https?://[^\s)]+)\)~',
            fn (array $link) => $link[1] === $link[2] ? $link[2] : "{$link[1]} ({$link[2]})",
            $markdown
        );
        $text = preg_replace(
            ['~^#{1,6}\s+(.*?)[\s:]*$~m', '~^(\s*)[-*+]\s+~m', '~(?<!\w)__(\S.*?)__(?!\w)~', '~\*\*|`~', "~\n{3,}~"],
            ['$1:', '$1• ', '$1', '', "\n\n"],
            $text
        );

        return trim($text);
    }
}
