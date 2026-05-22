{{-- JSON-LD микроразметка товара (schema.org/Product).

     Req 21.7: на странице карточки товара должен присутствовать
     `<script type="application/ld+json">` с сущностью Product, содержащей
     name, image, description, sku, brand и offers (price, priceCurrency,
     availability — InStock/OutOfStock в зависимости от stock).

     Параметры:
       - $product — объект/модель товара со свойствами:
         name, slug, price, image (путь), description, sku, brand, stock.
--}}
@props(['product'])
@php
    $stock = (int) ($product->stock ?? 0);

    $imagePath = $product->image ?? null;
    if (is_string($imagePath) && $imagePath !== '') {
        $imageUrl = preg_match('#^https?://#i', $imagePath) === 1
            ? $imagePath
            : asset($imagePath);
    } else {
        $imageUrl = null;
    }

    $jsonLd = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        'name'        => (string) ($product->name ?? ''),
        'sku'         => (string) ($product->sku ?? ''),
        'description' => (string) ($product->description ?? ''),
        'brand'       => [
            '@type' => 'Brand',
            'name'  => (string) ($product->brand ?? ''),
        ],
        'offers'      => [
            '@type'         => 'Offer',
            'price'         => (string) ($product->price ?? '0'),
            'priceCurrency' => 'RUB',
            'availability'  => $stock > 0
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
        ],
    ];

    if ($imageUrl !== null) {
        $jsonLd['image'] = $imageUrl;
    }
@endphp
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
