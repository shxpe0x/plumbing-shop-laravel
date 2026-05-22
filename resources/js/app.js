import './bootstrap';

// ----------------------------------------------------------------------------
// Маска телефона +7 (XXX) XXX-XX-XX для всех инпутов с data-phone-mask.
// ----------------------------------------------------------------------------
function formatPhone(rawDigits) {
    // Берём только цифры, убираем ведущую 8/7 — оставляем 10 цифр «тела» номера.
    const digits = rawDigits.replace(/\D/g, '');
    let core = digits;
    if (core.startsWith('8') || core.startsWith('7')) core = core.slice(1);
    core = core.slice(0, 10);

    if (core.length === 0) return '';
    let out = '+7';
    if (core.length > 0) out += ' (' + core.slice(0, 3);
    if (core.length >= 3) out += ')';
    if (core.length > 3) out += ' ' + core.slice(3, 6);
    if (core.length > 6) out += '-' + core.slice(6, 8);
    if (core.length > 8) out += '-' + core.slice(8, 10);
    return out;
}

document.querySelectorAll('input[data-phone-mask]').forEach((el) => {
    const apply = () => {
        el.value = formatPhone(el.value);
    };
    el.addEventListener('input', apply);
    el.addEventListener('focus', () => {
        if (!el.value) el.value = '+7 (';
    });
    el.addEventListener('blur', () => {
        const digitsOnly = el.value.replace(/\D/g, '');
        if (digitsOnly.length <= 1) el.value = '';
    });
    // Первичное форматирование (если из old() пришло значение).
    if (el.value) apply();
});
