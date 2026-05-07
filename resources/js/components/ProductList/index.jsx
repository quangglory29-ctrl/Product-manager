import React, { useEffect, useState } from 'react';
import ProductForm from '../ProductForm';
import Header from './Header';
import Table from './Table';
import Pagination from './Pagination';
import Swal from 'sweetalert2';

export default function ProductList() {
    const [products, setProducts] = useState([]);
    const [pagination, setPagination] = useState({});
    const [currentPage, setCurrentPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editingProduct, setEditingProduct] = useState(null);
    const [locale, setLocale] = useState('vi');


    useEffect(() => {
        fetchProducts(currentPage);
    }, [currentPage, locale]);

    useEffect(() => {
        localStorage.setItem('locale', locale);
    }, [locale]);

    const fetchProducts = async (page = 1) => {
        setLoading(true);
        setError(null);

        try {
            const response = await fetch(`/api/V1/${locale}/products?page=${page}`);

            if (!response.ok) {
                throw new Error('Không thể lấy dữ liệu từ API');
            }

            const data = await response.json();

            setProducts(data.data || []);
            setPagination(data.pagination || {});
        } catch (err) {
            setError(err.message);
        } finally {
            setLoading(false);
        }
    };

    const handlePageChange = (newPage) => {
        if (newPage >= 1 && newPage <= pagination.last_page) {
            setCurrentPage(newPage);
        }
    };

    const handleDelete = async (id, name) => {
        const result = await Swal.fire({
            title: 'Xác nhận xoá',
            text: `Bạn có chắc muốn xoá sản phẩm "${name}" không?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Xoá',
            cancelButtonText: 'Huỷ',
        });

        if (!result.isConfirmed) return;

        try {
            const response = await fetch(`/api/V1/${locale}/products/${id}`, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                },
            });

            // Lấy thông báo từ BE trả về
            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'Không thể xoá sản phẩm');
            }

            await Swal.fire({
                title: locale === 'vi' ? 'Thành công' : 'Success',
                text: payload.message,
                icon: 'success',
                timer: 1500,
                showConfirmButton: false,
            });

            if (products.length === 1 && currentPage > 1) {
                setCurrentPage(currentPage - 1);
            } else {
                fetchProducts(currentPage);
            }
        } catch (err) {
            Swal.fire('Lỗi', err.message, 'error');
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
        fetchProducts(currentPage);
    };

    if (loading && products.length === 0) {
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
            <Header onCreate={handleCreate}
                locale={locale}
                setLocale={setLocale} />

            <div className="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <Table
                    products={products}
                    onEdit={handleEdit}
                    onDelete={handleDelete}
                />

                <Pagination
                    pagination={pagination}
                    currentPage={currentPage}
                    onPageChange={handlePageChange}
                />
            </div>

            {isFormOpen && (
                <ProductForm
                    isOpen={isFormOpen}
                    onClose={() => setIsFormOpen(false)}
                    product={editingProduct}
                    onSave={handleSaveSuccess}
                    locale={locale}
                />
            )}
        </div>
    );
}