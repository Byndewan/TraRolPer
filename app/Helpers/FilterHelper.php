<?php

namespace App\Helpers;

class FilterHelper
{
    public static function containsBadWords($text)
    {
        foreach (config('badwords', []) as $word) {
            // cocokkan kata utuh supaya "tai" tidak menangkap "pantai"
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/iu', (string) $text)) {
                return true; // Ada kata kasar
            }
        }

        return false; // Aman
    }
}
