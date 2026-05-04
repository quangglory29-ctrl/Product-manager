import React, { useEffect, useState } from 'react';
import ProductForm from './ProductForm';

export default function ProductList() {
    const [products, setProducts] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editingProduct, setEditingProduct] = useState(null);

    // Fetch data từ API khi component vừa load lên
    useEffect(() => {
        fetchProducts();
    }, []);

    const fetchProducts = async () => {
        try {
            // Thay đổi 'vi' hoặc 'en' tuỳ ngôn ngữ bạn muốn
            const response = await fetch('/api/V1/vi/products');
            if (!response.ok) {
                throw new Error('Không thể lấy dữ liệu từ API');
            }
            const data = await response.json();
            // Data trả về thường nằm trong payload.data
            setProducts(data.data || []);
            setLoading(false);
        } catch (err) {
            setError(err.message);
            setLoading(false);
        }
    };

    const handleDelete = async (id, name) => {
        if (!window.confirm(`Bạn có chắc muốn xoá sản phẩm "${name}" không?`)) return;
        
        try {
            const response = await fetch(`/api/V1/vi/products/${id}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('Không thể xoá sản phẩm');
            fetchProducts(); // Reload lại bảng
        } catch (err) {
            alert(err.message);
        }
    };

    const handleCreate = () => {
        setEditingProduct(null);
        setIsFormOpen(true);
    };

    const handleEdit = (product) => {
        setEditingProduct(product);
        setIsFormOpen(true);
    };

    const handleSaveSuccess = () => {
        fetchProducts(); // Refresh danh sách sau khi lưu
    };

    if (loading) {
        return (
            <div className="flex justify-center items-center h-64">
                <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-500"></div>
            </div>
        );
    }

    if (error) {
        return (
            <div className="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative mt-6" role="alert">
                <strong className="font-bold">Lỗi: </strong>
                <span className="block sm:inline">{error}</span>
            </div>
        );
    }

    return (
        <div className="container mx-auto px-4 py-8 max-w-7xl">
            {/* Header / Hero Section */}
            <div className="bg-gradient-to-r from-blue-600 to-indigo-600 rounded-2xl p-8 mb-8 shadow-xl text-white flex flex-col md:flex-row justify-between items-center transition-transform hover:scale-[1.01] duration-300">
                <div>
                    <h1 className="text-3xl font-bold mb-2">Quản lý Sản phẩm</h1>
                    <p className="text-blue-100">Giao diện React siêu mượt (SPA) kết nối với Laravel API.</p>
                </div>
                <button onClick={handleCreate} className="mt-4 md:mt-0 bg-white text-blue-600 px-6 py-3 rounded-full font-semibold shadow-lg hover:bg-blue-50 transition-colors duration-200 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fillRule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clipRule="evenodd" />
                    </svg>
                    Tạo mới
                </button>
            </div>

            {/* Bảng Danh sách */}
            <div className="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-left border-collapse">
                        <thead>
                            <tr className="bg-gray-50 border-b border-gray-100 text-gray-500 text-sm uppercase tracking-wider">
                                <th className="p-4 font-semibold">ID</th>
                                <th className="p-4 font-semibold">Hình ảnh</th>
                                <th className="p-4 font-semibold">Tên sản phẩm</th>
                                <th className="p-4 font-semibold">Mã (Code)</th>
                                <th className="p-4 font-semibold">Giá</th>
                                <th className="p-4 font-semibold">Màu sắc</th>
                                <th className="p-4 text-right font-semibold">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {products.length === 0 ? (
                                <tr>
                                    <td colSpan="7" className="p-8 text-center text-gray-500">
                                        Không có sản phẩm nào.
                                    </td>
                                </tr>
                            ) : (
                                products.map((product) => (
                                    <tr key={product.id} className="hover:bg-gray-50 transition-colors duration-150">
                                        <td className="p-4 text-gray-600 font-medium">#{product.id}</td>
                                        <td className="p-4">
                                            {product.image_url ? (
                                                <img 
                                                    src={product.image_url} 
                                                    alt={product.name} 
                                                    className="w-12 h-12 rounded-lg object-cover shadow-sm border border-gray-200"
                                                />
                                            ) : (
                                                <div className="w-12 h-12 rounded-lg bg-gray-100 flex items-center justify-center text-gray-400 text-xs border border-gray-200">
                                                    No IMG
                                                </div>
                                            )}
                                        </td>
                                        <td className="p-4 font-semibold text-gray-800">{product.name}</td>
                                        <td className="p-4">
                                            <span className="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-medium border border-blue-200">
                                                {product.code}
                                            </span>
                                        </td>
                                        <td className="p-4 text-gray-600 font-medium">
                                            {new Intl.NumberFormat('vi-VN', { style: 'currency', currency: product.currency || 'VND' }).format(product.price)}
                                        </td>
                                        <td className="p-4">
                                            <div className="flex items-center gap-2">
                                                <div 
                                                    className="w-6 h-6 rounded-full border border-gray-200 shadow-sm"
                                                    style={{ backgroundColor: product.color || '#000' }}
                                                ></div>
                                                <span className="text-sm text-gray-600 uppercase">{product.color}</span>
                                            </div>
                                        </td>
                                        <td className="p-4 text-right">
                                            <div className="flex justify-end gap-2">
                                                <button onClick={() => handleEdit(product)} className="text-gray-400 hover:text-blue-600 p-2 rounded-lg hover:bg-blue-50 transition-colors">
                                                    Sửa
                                                </button>
                                                <button onClick={() => handleDelete(product.id, product.name)} className="text-gray-400 hover:text-red-600 p-2 rounded-lg hover:bg-red-50 transition-colors">
                                                    Xoá
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            <ProductForm 
                isOpen={isFormOpen} 
                onClose={() => setIsFormOpen(false)} 
                product={editingProduct} 
                onSave={handleSaveSuccess} 
            />
        </div>
    );
}
