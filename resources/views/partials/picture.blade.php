{{-- <picture> с WEBP-вариантом и JPEG-фоллбеком.

     Req 22.2: браузеры с поддержкой WebP получают `image/webp`, остальные —
     JPEG. Ширина и размер файла обеспечиваются `ImagePipelineService`.

     Параметры:
       - $webp    — путь к WebP-варианту, ожидаемый `asset()` (т.е. относительно
                    public/ или абсолютный URL).
       - $jpeg    — путь к JPEG-варианту (обязателен — служит фоллбеком и
                    источником `<img src>`).
       - $alt     — текст alt; для SEO рекомендуется ≤125 символов (Req 21.8).
       - $class   — необязательный CSS-класс на `<img>`.
       - $loading — стратегия загрузки (`lazy` | `eager`).
--}}
@props([
    'webp',
    'jpeg',
    'alt',
    'class' => '',
    'loading' => 'lazy',
])
<picture>
    <source srcset="{{ asset($webp) }}" type="image/webp">
    <img src="{{ asset($jpeg) }}" alt="{{ $alt }}" class="{{ $class }}" loading="{{ $loading }}">
</picture>
