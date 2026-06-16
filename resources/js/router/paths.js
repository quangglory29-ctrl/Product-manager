export const SUPPORTED_LOCALES = ['vi', 'en'];
export const DEFAULT_LOCALE = 'vi';

export function isSupportedLocale(locale) {
    return SUPPORTED_LOCALES.includes(locale);
}

export function getLocalizedPath(locale, page) {
    return `/${locale}/${page}`;
}

export function getPageFromPathname(pathname) {
    const parts = pathname.split('/').filter(Boolean);

    if (!parts.length) {
        return 'login';
    }

    if (parts[0] === 'reset-password') {
        return 'reset-password';
    }

    if (isSupportedLocale(parts[0])) {
<<<<<<< Updated upstream
=======
        if (parts[1] === 'product-management' && parts[2]) return 'product-detail';
>>>>>>> Stashed changes
        return parts[1] || 'login';
    }

    return 'login';
}
