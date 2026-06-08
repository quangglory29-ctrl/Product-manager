export function formatMoney(value, currency = 'USD') {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: currency || 'USD',
    }).format(Number(value || 0));
}

export function fallbackText(t, key, fallback) {
    const value = t(key);
    return value === key ? fallback : value;
}
