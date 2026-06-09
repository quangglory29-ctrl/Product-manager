import React from 'react';

export default function BasicFields({ formData, handleChange, t }) {
    return (
        <>
            <div className="md:col-span-2">
                <label className="block text-sm font-medium text-gray-700 mb-2">{t('productForm.name')} <span className="text-red-500">*</span></label>
                <input required name="name" value={formData.name} onChange={handleChange} className="w-full px-4 py-2 border border-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" />
            </div>
            
            <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">{t('productForm.price')} <span className="text-red-500">*</span></label>
                <input required type="number" min="0" step="0.01" name="price" value={formData.price} onChange={handleChange} className="w-full px-4 py-2 border border-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" />
            </div>
            
            <div className="flex gap-4">
                <div className="w-1/2">
                    <label className="block text-sm font-medium text-gray-700 mb-2">{t('productForm.unit')}</label>
                    <select name="currency" value={formData.currency} onChange={handleChange} className="w-full px-4 py-2 border border-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                        <option value="USD">USD</option>
                        <option value="VND">VND</option>
                        <option value="EUR">EUR</option>
                    </select>
                </div>
                <div className="w-1/2">
                    <label className="block text-sm font-medium text-gray-700 mb-2">{t('productForm.color')}</label>
                    <input type="color" name="color" value={formData.color} onChange={handleChange} className="w-full h-10 p-1 border border-gray-200 cursor-pointer" />
                </div>
            </div>
        </>
    );
}
