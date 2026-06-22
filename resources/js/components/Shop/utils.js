export function fallbackText(t, key, fallback) {
    const value = typeof t === 'function' ? t(key) : '';
    return value && value !== key ? value : fallback;
}

export function formatMoney(value, locale = 'vi') {
    const amount = Number(value || 0);
    const currency = locale === 'vi' ? 'VND' : 'USD';

    return new Intl.NumberFormat(locale === 'vi' ? 'vi-VN' : 'en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: currency === 'VND' ? 0 : 2,
    }).format(amount);
}
