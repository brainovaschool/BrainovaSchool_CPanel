<?php

namespace App\Support;

/** Small text helpers for page titles and meta descriptions. */
class Seo
{
    /** Plain single-line text: no tags, no double-encoded entities, no line breaks. */
    public static function clean(?string $text): string
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', (string) $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** Cleaned text cut at a whole word, never longer than $max characters. */
    public static function limit(?string $text, int $max = 155): string
    {
        $text = self::clean($text);
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        $cut   = mb_substr($text, 0, $max - 1);
        $space = mb_strrpos($cut, ' ');
        if ($space !== false) {
            $cut = mb_substr($cut, 0, $space);
        }

        return rtrim($cut, " ,;:.-") . '…';
    }

    /**
     * Description for a course page. The admin's own Meta Description wins when
     * it says enough; otherwise it is built from the course's published details,
     * so no two courses share one.
     */
    public static function courseDescription($course): string
    {
        $own = self::clean($course->meta_description);
        if (mb_strlen($own) >= 70) {
            return self::limit($own);
        }

        $text  = self::clean($course->title) . ': ' . (self::clean($course->description) ?: 'live online classes with Brainova School.');
        $grade = self::clean($course->grade);
        foreach (array_filter([$grade !== '' ? 'Level: ' . $grade . '.' : null, 'Live online with Brainova School.']) as $extra) {
            if (mb_strlen($text . ' ' . $extra) <= 155) {
                $text = rtrim($text, '. ') . '. ' . $extra;
            }
        }

        return self::limit($text);
    }
}
