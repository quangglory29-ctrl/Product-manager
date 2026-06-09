import React from 'react';

export default function Table({ products, onEdit, onDelete, onExportPdf, onViewDetail, onAddToCart, user, t }) {
    const canEdit = user?.permissions?.includes('update product') === true;
    const canDelete = user?.permissions?.includes('delete product') === true;
    const canView = user?.permissions?.includes('view products') === true;
    const text = (key, fallback) => {
        const value = t(key);
        return value === key ? fallback : value;
    };

    return (
        <div className="overflow-x-auto">
            <table className="w-full text-left border-collapse">
                <thead>
                    <tr className="bg-gray-50 border-b border-gray-100 text-gray-500 text-sm uppercase tracking-wider">
                        <th className="p-4 font-semibold">ID</th>
                        <th className="p-4 font-semibold">{t('products.image')}</th>
                        <th className="p-4 font-semibold">{t('products.name')}</th>
                        <th className="p-4 font-semibold">{t('products.code')}</th>
                        <th className="p-4 font-semibold">{t('products.price')}</th>
                        <th className="p-4 font-semibold">{t('products.color')}</th>
                        <th className="p-4 text-right font-semibold">{t('products.actions')}</th>
                    </tr>
                </thead>

                <tbody className="divide-y divide-gray-100">
                    {products.length === 0 ? (
                        <tr>
                            <td colSpan="7" className="p-8 text-center text-gray-500">
                                {t('products.noProducts')}
                            </td>
                        </tr>
                    ) : (
                        products.map((product) => (
                            <tr key={product.id} className="hover:bg-gray-50 transition-colors duration-150">
                                <td className="p-4 text-gray-600 font-medium">
                                    #{product.id}
                                </td>

                                <td className="p-4">
                                    {product.image_url ? (
                                        <img
                                            src={product.image_url}
                                            alt={product.name}
                                            className="w-12 h-12 rounded-lg object-cover shadow-sm border border-gray-200"
                                        />
                                    ) : (
                                        <div className="w-12 h-12 rounded-lg bg-gray-100 flex items-center justify-center text-gray-400 text-xs border border-gray-200">
                                            {t('products.noImage')}
                                        </div>
                                    )}
                                </td>

                                <td className="p-4 font-semibold text-gray-800">
                                    <button onClick={() => onViewDetail?.(product)} className="hover:text-blue-600">
                                        {product.name}
                                    </button>
                                </td>

                                <td className="p-4">
                                    <span className="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-medium border border-blue-200">
                                        {product.code}
                                    </span>
                                </td>

                                <td className="p-4 text-gray-600 font-medium">
                                    {new Intl.NumberFormat('vi-VN', {
                                        style: 'currency',
                                        currency: product.currency || 'USD',
                                    }).format(product.price)}
                                </td>

                                <td className="p-4">
                                    <div className="flex items-center gap-2">
                                        <div
                                            className="w-6 h-6 rounded-full border border-gray-200 shadow-sm"
                                            style={{ backgroundColor: product.color || '#000000' }}
                                        ></div>
                                        <span className="text-sm text-gray-600 uppercase">
                                            {product.color}
                                        </span>
                                    </div>
                                </td>

                                <td className="p-4 text-right">
                                    <div className="flex justify-end gap-2">
                                        <button
                                            onClick={() => onViewDetail?.(product)}
                                            className="text-gray-400 hover:text-indigo-600 p-2 rounded-lg hover:bg-indigo-50 transition-colors"
                                        >
                                            {text('products.detail', 'Chi tiết')}
                                        </button>
                                        {canEdit && (
                                            <button
                                                onClick={() => onEdit(product)}
                                                className="text-gray-400 hover:text-blue-600 p-2 rounded-lg hover:bg-blue-50 transition-colors"
                                            >
                                                {t('common.edit')}
                                            </button>
                                        )}

                                        {canView && (
                                            <button
                                                onClick={() => onExportPdf(product)}
                                                className="text-gray-400 hover:text-emerald-600 p-2 rounded-lg hover:bg-emerald-50 transition-colors"
                                            >
                                                {text('products.exportPdf', 'Xuất PDF')}
                                            </button>
                                        )}

                                        {canDelete && (
                                            <button
                                                onClick={() => onDelete(product.id, product.name)}
                                                className="text-gray-400 hover:text-red-600 p-2 rounded-lg hover:bg-red-50 transition-colors"
                                            >
                                                {t('common.delete')}
                                            </button>
                                        )}
                                        <button
                                            onClick={() => onAddToCart?.(product)}
                                            className="text-gray-400 hover:text-blue-600 p-2 rounded-lg hover:bg-blue-50 transition-colors"
                                        >
                                            {text('cart.addToCart', 'Add to cart')}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        ))
                    )}
                </tbody>
            </table>
        </div>
    );
}