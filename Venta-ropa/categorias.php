<?php
// Categorías de la tienda. El prefijo forma la clave (SKU) del producto.
function categorias_tienda(): array
{
    return [
        'vestido' => ['prefijo' => 'VES', 'nombre' => 'Vestidos', 'singular' => 'Vestido'],
        'blusa'   => ['prefijo' => 'BLU', 'nombre' => 'Blusas',   'singular' => 'Blusa'],
        'legging' => ['prefijo' => 'LEG', 'nombre' => 'Leggings', 'singular' => 'Legging'],
        'bufanda' => ['prefijo' => 'BUF', 'nombre' => 'Bufandas', 'singular' => 'Bufanda'],
        'otro'    => ['prefijo' => 'PRO', 'nombre' => 'Otros',    'singular' => 'Otro'],
    ];
}

function categoria_de_sku(string $sku): string
{
    $prefijo = strtoupper(substr($sku, 0, 3));
    foreach (categorias_tienda() as $clave => $categoria) {
        if ($categoria['prefijo'] === $prefijo) {
            return $clave;
        }
    }
    return 'otro';
}
