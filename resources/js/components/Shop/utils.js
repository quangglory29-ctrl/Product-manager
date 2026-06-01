export function formatMoney(value, currency = 'VND') {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: currency || 'VND',
    }).format(Number(value || 0));
}

export function fallbackText(t, key, fallback) {
    const value = t(key);
    return value === key ? fallback : value;
}
