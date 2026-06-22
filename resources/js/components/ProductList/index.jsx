import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import ProductForm from '../ProductForm';
import Header from './Header';
import Table from './Table';
import Pagination from './Pagination';
import Swal from 'sweetalert2';
import { apiRequest, downloadFile } from '../../services/api';

export default function ProductList({ locale, user, t, onCartChanged }) {
    const navigate = useNavigate();
    const [products, setProducts] = useState([]);
    const [pagination, setPagination] = useState({});
    const [currentPage, setCurrentPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editingProduct, setEditingProduct] = useState(null);

    useEffect(() => {
        fetchProducts(currentPage);
    }, [currentPage, locale]);

    const fetchProducts = async (page = 1) => {
        setLoading(true);
        setError(null);

        try {
            const data = await apiRequest(`/api/${locale}/products?page=${page}`);

            setProducts(data.data || []);
            setPagination(data.pagination || {});
        } catch (err) {
            if (err.status !== 401) {
                Swal.fire({
                    title: t('common.error'),
                    text: err.message,
                    icon: 'error'
                });
            }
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
            title: t('products.confirmDelete'),
            text: t('products.deleteText', { name }),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: t('common.delete'),
            cancelButtonText: t('common.cancel'),
        });

        if (!result.isConfirmed) return;

        try {
            const payload = await apiRequest(`/api/${locale}/products/${id}`, {
                method: 'DELETE',
            });

            await Swal.fire({
                title: t('common.success'),
                text: payload.message || t('products.deleteSuccess'),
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
            Swal.fire(t('common.error'), err.message || t('common.error'), 'error');
        }
    };

    const handleCreate = () => {
        setEditingProduct(null);
        setIsFormOpen(true);
    };

    const handleExportCsv = async () => {
        try {
            await downloadFile(`/api/${locale}/products/export/csv`, 'products.csv');
        } catch (err) {
            Swal.fire(t('common.error'), err.message || 'Export CSV failed', 'error');
        }
    };

    const handleExportExcel = async () => {
        try {
            await downloadFile(`/api/${locale}/products/export/excel`, 'products.xlsx');
        } catch (err) {
            Swal.fire(t('common.error'), err.message || 'Export Excel failed', 'error');
        }
    };

    const handleExportPdf = async (product) => {
        try {
            await downloadFile(`/api/${locale}/products/${product.id}/pdf`, `product-${product.code}.pdf`);
        } catch (err) {
            Swal.fire(t('common.error'), err.message || 'Export PDF failed', 'error');
        }
    };

    const handleEdit = (product) => {
        setEditingProduct(product);
        setIsFormOpen(true);
    };

    const handleSaveSuccess = () => {
        fetchProducts(currentPage);
    };

    const handleViewDetail = (product) => {
        navigate(`/${locale}/product-management/${product.id}`);
    };

    if (loading && products.length === 0) {
        return (
            <div className="flex justify-center items-center h-64">
                <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-500"></div>
            </div>
        );
    }

    const handleAddToCart = async (product) => {
        try {
            const response = await apiRequest(`/api/${locale}/cart/${product.id}`, {
                method: 'POST',
            });

            onCartChanged?.(response);

            Swal.fire({
                title: t('common.success'),
                text: t('cart.addToCart'),
                icon: 'success',
                timer: 1200,
                showConfirmButton: false,
            });
        } catch (err) {
            Swal.fire(t('common.error'), err.message || t('common.error'), 'error');
        }
    };

    return (
        <div className="container mx-auto px-4 py-8 max-w-7xl">
            <Header
                onCreate={handleCreate}
                onExportCsv={handleExportCsv}
                onExportExcel={handleExportExcel}
                user={user}
                t={t}
            />

            <div className="bg-white shadow-sm border border-gray-100 overflow-hidden">
                <Table
                    products={products}
                    onEdit={handleEdit}
                    onDelete={handleDelete}
                    onExportPdf={handleExportPdf}
                    onViewDetail={handleViewDetail}
                    onAddToCart={handleAddToCart}
                    user={user}
                    t={t}
                />

                <Pagination
                    pagination={pagination}
                    currentPage={currentPage}
                    onPageChange={handlePageChange}
                    t={t}
                />
            </div>

            {isFormOpen && (
                <ProductForm
                    isOpen={isFormOpen}
                    onClose={() => setIsFormOpen(false)}
                    product={editingProduct}
                    onSave={handleSaveSuccess}
                    locale={locale}
                    t={t}
                />
            )}
        </div>
    );
}