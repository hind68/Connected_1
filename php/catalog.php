<?php
declare(strict_types=1);

function catalogProductPrice(string $name, string $image): ?float
{
    $htmlDirectory = dirname(__DIR__) . '/html';
    $productAction = "~ajouterarticle\\('([^']+)',\\s*(\\d+(?:\\.\\d{1,2})?)\\s*,\\s*'\\.\\.(/Image/(?:Categories|Promo)/[^'?]+(?:\\?offer=promotion)?)'\\)~";

    foreach (['categorie1.html', 'categorie2.html', 'categorie3.html', 'promo.html'] as $page) {
        $html = file_get_contents($htmlDirectory . '/' . $page);
        preg_match_all($productAction, $html, $matches, PREG_SET_ORDER);
        foreach ($matches as [, $productName, $price, $imagePath]) {
            if ($productName === $name && str_replace(' ', '%20', $imagePath) === $image) {
                return (float) $price;
            }
        }
    }
    return null;
}
