import React, { useState, useEffect } from 'react';
import Swal from 'sweetalert2';
import BasicFields from './BasicFields';
import ImageUpload from './ImageUpload';
import DescriptionEditor from './DescriptionEditor';

export default function ProductForm({ isOpen, onClose, product, onSave }) {
    const [formData, setFormData] = useState({
        name: product?.name || '', 
        price: product?.price || '', 
        currency: product?.currency || 'VND', 
        color: product?.color || '#000000', 
        description: product?.description || ''
    });
    const [imageFile, setImageFile] = useState(null);
    const [imagePreview, setImagePreview] = useState(product?.image_url || null);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [isDragging, setIsDragging] = useState(false);

    // Cập nhật form khi mở modal (Tạo mới hoặc Sửa)
    useEffect(() => {
        if (product) {
            setFormData({
                name: product.name || '',
                price: product.price || '',
                currency: product.currency || 'VND',
                color: product.color || '#000000',
                description: product.description || ''
            });
            setImagePreview(product.image_url || null);
        } else {
            setFormData({ name: '', price: '', currency: 'VND', color: '#000000', description: '' });
            setImagePreview(null);
        }
        setImageFile(null);
    }, [product, isOpen]);

    if (!isOpen) return null;

    const handleChange = (e) => {
        setFormData({ ...formData, [e.target.name]: e.target.value });
    };

    const handleEditorChange = (event, editor) => {
        const data = editor.getData();
        setFormData({ ...formData, description: data });
    };

    const processFile = (file) => {
        if (file && file.type.startsWith('image/')) {
            setImageFile(file);
            setImagePreview(URL.createObjectURL(file));
        } else {
            Swal.fire('Lỗi', 'Vui lòng chọn tệp hình ảnh hợp lệ', 'error');
        }
    };

    const handleImageChange = (e) => {
        const file = e.target.files[0];
        processFile(file);
    };

    const handleRemoveImage = () => {
        setImageFile(null);
        setImagePreview(null);
        // Nếu đang sửa và muốn xoá ảnh cũ, ta có thể cần logic khác ở backend 
        // nhưng ở đây ta chỉ reset preview ở frontend.
    };

    const handleDragOver = (e) => {
        e.preventDefault();
        setIsDragging(true);
    };

    const handleDragLeave = () => {
        setIsDragging(false);
    };

    const handleDrop = (e) => {
        e.preventDefault();
        setIsDragging(false);
        const file = e.dataTransfer.files[0];
        processFile(file);
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setIsSubmitting(true);

        const data = new FormData();
        Object.keys(formData).forEach(key => data.append(key, formData[key]));
        
        if (imageFile) {
            data.append('image', imageFile);
        } else if (product && !imagePreview) {
            // Trường hợp người dùng xoá ảnh cũ khi đang sửa
            data.append('remove_image', '1');
        }

        const isEdit = !!product;
        const url = isEdit ? `/api/V1/vi/products/${product.id}` : '/api/V1/vi/products';
        
        if (isEdit) {
            data.append('_method', 'PUT');
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: data
            });
            
            const payload = await response.json();
            
            if (!response.ok) {
                const validationMsg = payload.errors ? Object.values(payload.errors).flat().join('\n') : payload.message;
                throw new Error(validationMsg || 'Lỗi khi lưu dữ liệu');
            }
            
            Swal.fire({
                title: 'Thành công',
                text: isEdit ? 'Đã cập nhật sản phẩm' : 'Đã tạo sản phẩm mới',
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });

            onSave();
            onClose();
        } catch (err) {
            Swal.fire('Lỗi', err.message, 'error');
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4 overflow-y-auto">
            <div className="bg-white rounded-2xl shadow-2xl w-full max-w-3xl overflow-hidden my-8">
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
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <BasicFields 
                            formData={formData} 
                            handleChange={handleChange} 
                        />
                        
                        <ImageUpload 
                            imagePreview={imagePreview}
                            isDragging={isDragging}
                            handleDragOver={handleDragOver}
                            handleDragLeave={handleDragLeave}
                            handleDrop={handleDrop}
                            handleRemoveImage={handleRemoveImage}
                            handleImageChange={handleImageChange}
                        />

                        <DescriptionEditor 
                            description={formData.description}
                            handleEditorChange={handleEditorChange}
                        />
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
