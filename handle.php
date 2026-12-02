<?php
// Turns whatever someone types as a username into a valid handle: "margot Robbie" becomes "margotRobbie".
// handle.js does the same thing in the browser for the live preview, so what people see is what they get.
//
// The rules:
//   1. A name that is already a valid handle (3-30 letters, numbers or underscores) is left exactly as typed.
//   2. Otherwise accents are removed (é becomes e), and anything that isn't a letter, number or underscore
//      (spaces, dots, hyphens, apostrophes) separates words.
//   3. The words are joined together exactly as typed: the person's own capital letters are never changed.
function make_handle(string $input): string
{
    $input = trim($input);
    if (preg_match('/^[A-Za-z0-9_]{3,30}$/', $input)) {
        return $input;
    }

    // Letters that don't split into a plain letter plus an accent.
    $s = strtr($input, [
        'ß' => 'ss', 'æ' => 'ae', 'Æ' => 'Ae', 'œ' => 'oe', 'Œ' => 'Oe',
        'ø' => 'o', 'Ø' => 'O', 'đ' => 'd', 'Đ' => 'D', 'ł' => 'l', 'Ł' => 'L',
    ]);

    if (class_exists('Normalizer')) {
        // Split "é" into "e" plus an accent mark, then drop the accent marks.
        $split = Normalizer::normalize($s, Normalizer::FORM_D);
        if ($split !== false) {
            $s = preg_replace('/\p{Mn}+/u', '', $split) ?? $s;
        }
    } else {
        // The intl extension isn't installed: swap the common accented letters by hand.
        $map = [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'ā' => 'a', 'ă' => 'a', 'ą' => 'a',
            'ç' => 'c', 'ć' => 'c', 'č' => 'c', 'ď' => 'd',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ē' => 'e', 'ę' => 'e', 'ě' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ī' => 'i',
            'ñ' => 'n', 'ń' => 'n', 'ň' => 'n',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ō' => 'o', 'ő' => 'o',
            'ř' => 'r', 'ś' => 's', 'š' => 's', 'ş' => 's', 'ť' => 't',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ū' => 'u', 'ů' => 'u', 'ű' => 'u',
            'ý' => 'y', 'ÿ' => 'y', 'ź' => 'z', 'ž' => 'z', 'ż' => 'z',
        ];
        if (function_exists('mb_strtoupper')) {
            foreach ($map as $accented => $plain) {
                $map[mb_strtoupper($accented)] = strtoupper($plain);
            }
        }
        $s = strtr($s, $map);
    }

    $parts = preg_split('/[^A-Za-z0-9_]+/', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    return implode('', $parts);   // the person's own capital letters stay exactly as they typed them
}
