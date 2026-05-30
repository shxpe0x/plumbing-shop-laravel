{{-- layouts.dev — голый лэйаут для скрытой технической страницы.
     В отличие от layouts.app здесь НЕТ навигации, футера и виджетов,
     чтобы случайно не подсветить ссылку на /__dev/* в UI. --}}
<!DOCTYPE html>
<html lang="ru" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Plumbing.Shop — техническое описание')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .doc-prose h2 { font-size:1.6rem; font-weight:700; margin:2.5rem 0 .8rem; }
        .doc-prose h3 { font-size:1.2rem; font-weight:700; margin:1.6rem 0 .5rem; }
        .doc-prose p, .doc-prose li { line-height:1.6; }
        .doc-prose ul { list-style:disc; padding-left:1.4rem; margin:.4rem 0 1rem; }
        .doc-prose ol { list-style:decimal; padding-left:1.4rem; margin:.4rem 0 1rem; }
        .doc-prose code { background:#0f172a; color:#e2e8f0; padding:.1em .4em; border-radius:.3em; font-size:.92em; }
        .doc-prose pre { background:#0f172a; color:#e2e8f0; padding:1rem 1.2rem; border-radius:.6rem; overflow-x:auto; margin:.6rem 0 1.2rem; }
        .doc-prose pre code { background:transparent; padding:0; }
        .doc-prose table { width:100%; border-collapse:collapse; margin:.6rem 0 1.2rem; font-size:.95rem; }
        .doc-prose th, .doc-prose td { border:1px solid #e2e8f0; padding:.5rem .8rem; text-align:left; vertical-align:top; }
        .doc-prose th { background:#f1f5f9; }
        .doc-prose blockquote { border-left:3px solid #cbd5e1; padding:.4rem 1rem; color:#475569; margin:.6rem 0 1.2rem; }
        .doc-toc a { display:block; padding:.2rem 0; color:#1f4e79; }
        .doc-toc a:hover { text-decoration:underline; }
    </style>
</head>
<body class="bg-canvas">
    <main id="main" class="min-h-screen container-page py-10 max-w-5xl mx-auto">
        @yield('content')
    </main>
</body>
</html>
