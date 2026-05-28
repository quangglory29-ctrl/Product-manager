import React from 'react';

export default function Header({ onCreate, onExportCsv, onExportExcel, user, t }) {
    const canCreate = user?.permissions?.includes('create product') === true;
    const canView = user?.permissions?.includes('view products') === true;
    const text = (key, fallback) => {
        const value = t(key);
        return value === key ? fallback : value;
    };

    return (
        <div className="bg-gradient-to-r from-blue-600 to-indigo-600 p-8 mb-8 shadow-xl text-white flex flex-col md:flex-row justify-between items-center transition-transform hover:scale-[1.01] duration-300">
            <div>
                <h1 className="text-3xl font-bold mb-2">{t('products.title')}</h1>
                <p className="text-blue-100">{t('products.subtitle')}</p>
            </div>

            <div className="mt-4 md:mt-0 flex flex-wrap items-center justify-end gap-3">
                {canView && (
                    <>
                        <button
                            onClick={onExportCsv}
                            className="bg-white/10 text-white px-4 py-2 rounded-full font-semibold border border-white/30 hover:bg-white/20 transition-colors duration-200"
                        >
                            {text('products.exportCsv', 'Xuất CSV')}
                        </button>

                        <button
                            onClick={onExportExcel}
                            className="bg-white/10 text-white px-4 py-2 rounded-full font-semibold border border-white/30 hover:bg-white/20 transition-colors duration-200"
                        >
                            {text('products.exportExcel', 'Xuất Excel')}
                        </button>
                    </>
                )}

                {canCreate && (
                    <button
                        onClick={onCreate}
                        className="bg-white text-blue-600 px-6 py-3 rounded-full font-semibold shadow-lg hover:bg-blue-50 transition-colors duration-200 flex items-center gap-2"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fillRule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clipRule="evenodd" />
                        </svg>
                        {t('products.create')}
                    </button>
                )}
            </div>
        </div>
    );
}