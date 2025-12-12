<?php

use Stichoza\GoogleTranslate\GoogleTranslate;

require_once __DIR__ . '/../vendor/autoload.php';

function translateToEnglish($text) {
    try {
        // Google Translate: Tagalog → English
        $tr = new GoogleTranslate('en');  // Target: English
        $tr->setSource('tl');             // Source: Tagalog/Filipino

        return $tr->translate($text);

    } catch (Exception $e) {
        // If translation fails, return original text
        return $text;
    }
}
