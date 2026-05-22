{{-- Виджет онлайн-чата (Req 10.9).
     Рендерится только при включённом флаге `settings.chat_enabled`.
     Значение `$chatEnabled` поставляется View Composer'ом в AppServiceProvider.
--}}
@if ($chatEnabled ?? false)
    <button
        type="button"
        aria-label="Открыть чат"
        class="fixed bottom-6 right-6 z-50 bg-accent text-canvas rounded-pill px-5 py-3 shadow-card"
    >
        Чат
    </button>
@endif
