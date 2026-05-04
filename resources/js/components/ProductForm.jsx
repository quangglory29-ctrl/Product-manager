import React, { useState, useEffect } from 'react';

export default function ProductForm({ isOpen, onClose, product, onSave }) {
    const [formData, setFormData] = useState({
        name: '', code: '', price: '', currency: 'VND', color: '#000000', description: ''
    });
    const [imageFile, setImageFile] = useState(null);
    const [imagePreview, setImagePreview] = useState(null);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [error, setError] = useState(null);

    // Cập nhật form khi mở modal (Tạo mới hoặc Sửa)
    useEffect(() => {
        if (product) {
            setFormData({
                name: product.name || '',
                code: product.code || '',
                price: product.price || '',
                currency: product.currency || 'VND',
                color: product.color || '#000000',
                description: product.description || ''
            });
            setImagePreview(product.image_url || null);
        } else {
            setFormData({ name: '', code: '', price: '', currency: 'VND', color: '#000000', description: '' });
            setImagePreview(null);
        }
        setImageFile(null);
        setError(null);
    }, [product, isOpen]);

    if (!isOpen) return null;

    const handleChange = (e) => {
        setFormData({ ...formData, [e.target.name]: e.target.value });
    };

    const handleImageChange = (e) => {
        const file = e.target.files[0];
        if (file) {
            setImageFile(file);
            setImagePreview(URL.createObjectURL(file));
        }
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setIsSubmitting(true);
        setError(null);

        const data = new FormData();
        Object.keys(formData).forEach(key => data.append(key, formData[key]));
        if (imageFile) {
            data.append('image', imageFile);
        }

        const isEdit = !!product;
        const url = isEdit ? `/api/V1/vi/products/${product.id}` : '/api/V1/vi/products';
        
        // Laravel cần trick này khi gửi file qua method PUT
        if (isEdit) {
            data.append('_method', 'PUT');
        }

        try {
            const response = await fetch(url, {
                method: 'POST', // Vẫn dùng POST vì có gửi file
                headers: { 'Accept': 'application/json' },
                body: data
            });
            
            const payload = await response.json();
            
            if (!response.ok) {
                const validationMsg = payload.errors ? Object.values(payload.errors).flat().join('\n') : payload.message;
                throw new Error(validationMsg || 'Lỗi khi lưu dữ liệu');
            }
            
            onSave(); // Gọi hàm load lại bảng danh sách
            onClose(); // Đóng modal
        } catch (err) {
            setError(err.message);
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4 overflow-y-auto">
            <div className="bg-white rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden my-8">
                <div className="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
                    <h2 className="text-xl font-bold text-gray-800">
                        {product ? 'Sửa Sản Phẩm' : 'Tạo Sản Phẩm Mới'}
                    </h2>
                    <button onClick={onClose} className="text-gray-400 hover:text-red-500 transition-colors p-2 rounded-full hover:bg-red-50">
                        <svg xmlns="http://www.w3.org/2000/svg" className="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form onSubmit={handleSubmit} className="p-6">
                    {error && (
                        <div className="mb-6 bg-red-50 text-red-600 p-4 rounded-lg text-sm border border-red-100 whitespace-pre-line">
                            {error}
                        </div>
                    )}

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-2">Tên sản phẩm *</label>
                            <input required name="name" value={formData.name} onChange={handleChange} className="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-2">Mã sản phẩm *</label>
                            <input required name="code" value={formData.code} onChange={handleChange} className="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-2">Giá *</label>
                            <input required type="number" min="0" step="0.01" name="price" value={formData.price} onChange={handleChange} className="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" />
                        </div>
                        <div className="flex gap-4">
                            <div className="w-1/2">
                                <label className="block text-sm font-medium text-gray-700 mb-2">Đơn vị</label>
                                <select name="currency" value={formData.currency} onChange={handleChange} className="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                                    <option value="VND">VND</option>
                                    <option value="USD">USD</option>
                                    <option value="EUR">EUR</option>
                                </select>
                            </div>
                            <div className="w-1/2">
                                <label className="block text-sm font-medium text-gray-700 mb-2">Màu sắc</label>
                                <input type="color" name="color" value={formData.color} onChange={handleChange} className="w-full h-10 p-1 border border-gray-200 rounded-xl cursor-pointer" />
                            </div>
                        </div>
                        
                        <div className="md:col-span-2">
                            <label className="block text-sm font-medium text-gray-700 mb-2">Hình ảnh</label>
                            <div className="flex items-center gap-6">
                                {imagePreview && (
                                    <img src={imagePreview} alt="Preview" className="w-24 h-24 rounded-xl object-cover border border-gray-200 shadow-sm" />
                                )}
                                <label className="cursor-pointer bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                                    Chọn ảnh mới
                                    <input type="file" accept="image/*" onChange={handleImageChange} className="hidden" />
                                </label>
                            </div>
                        </div>

                        <div className="md:col-span-2">
                            <label className="block text-sm font-medium text-gray-700 mb-2">Mô tả</label>
                            <textarea rows="3" name="description" value={formData.description} onChange={handleChange} className="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all"></textarea>
                        </div>
                    </div>

                    <div className="mt-8 flex justify-end gap-3 pt-6 border-t border-gray-100">
                        <button type="button" onClick={onClose} className="px-6 py-2.5 rounded-full text-gray-600 hover:bg-gray-100 font-medium transition-colors">
                            Huỷ
                        </button>
                        <button type="submit" disabled={isSubmitting} className="px-6 py-2.5 rounded-full bg-blue-600 text-white font-medium hover:bg-blue-700 shadow-lg shadow-blue-200 transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                            {isSubmitting ? 'Đang xử lý...' : 'Lưu lại'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
