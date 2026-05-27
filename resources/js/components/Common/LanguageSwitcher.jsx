import React from 'react';

export default function LanguageSwitcher({ locale, onLocaleChange }) {
    return (
        <div className="fixed top-4 right-4 z-[100]">
            <select
                value={locale}
                onChange={(e) => onLocaleChange(e.target.value)}
                className="px-3 py-2 bg-white/80 backdrop-blur-md border border-gray-200 rounded-lg text-sm font-semibold text-gray-700 shadow-lg focus:border-blue-500 focus:outline-none transition-all hover:border-gray-300"
                aria-label="Language switch"
            >
                <option value="vi">Tiếng Việt</option>
                <option value="en">English</option>
            </select>
        </div>
    );
}
