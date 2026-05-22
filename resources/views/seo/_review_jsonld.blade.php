{{-- JSON-LD микроразметка отзыва (schema.org/Review).

     Req 21.7: рядом с отзывом о товаре должен присутствовать
     `<script type="application/ld+json">` с сущностью Review, содержащей
     author (Person), reviewRating (Rating с ratingValue, bestRating=5,
     worstRating=1) и reviewBody.

     Параметры:
       - $review — объект/модель отзыва со свойствами:
         author (имя автора, строка), rating (целое 1..5), text.
--}}
@props(['review'])
@php
    $rating = (int) ($review->rating ?? 0);

    $jsonLd = [
        '@context'     => 'https://schema.org',
        '@type'        => 'Review',
        'author'       => [
            '@type' => 'Person',
            'name'  => (string) ($review->author ?? ''),
        ],
        'reviewRating' => [
            '@type'       => 'Rating',
            'ratingValue' => $rating,
            'bestRating'  => 5,
            'worstRating' => 1,
        ],
        'reviewBody'   => (string) ($review->text ?? ''),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
