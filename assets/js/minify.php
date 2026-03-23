<?php
// Объединение и минификация CSS
$cssFiles = [
    'assets/css/style.css'
];

$combinedCSS = '';
foreach ($cssFiles as $file) {
    $combinedCSS .= file_get_contents($file) . "\n";
}

// Минификация CSS
$combinedCSS = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $combinedCSS);
$combinedCSS = str_replace(["\r\n", "\r", "\n", "\t", '  '], '', $combinedCSS);
$combinedCSS = preg_replace('/\s+/', ' ', $combinedCSS);

file_put_contents('assets/css/style.min.css', $combinedCSS);

// Объединение и минификация JS
$jsFiles = [
    'assets/js/main.js',
    'assets/js/auth.js',
    'assets/js/register.js',
    'assets/js/catalog.js',
    'assets/js/book-detail.js',
    'assets/js/profile.js'
];

$combinedJS = '';
foreach ($jsFiles as $file) {
    $combinedJS .= file_get_contents($file) . "\n";
}

// Минификация JS
$combinedJS = preg_replace('/\/\*.*?\*\//s', '', $combinedJS);
$combinedJS = preg_replace('/\s+/', ' ', $combinedJS);
$combinedJS = preg_replace('/; /', ';', $combinedJS);

file_put_contents('assets/js/app.min.js', $combinedJS);
?>