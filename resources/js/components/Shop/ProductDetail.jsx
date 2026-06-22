import React, { useEffect, useMemo, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';
import { formatMoney, fallbackText } from './utils';

export default function ProductDetail({ locale, t, onCartChanged }) {
    const { id } = useParams();
    const navigate = useNavigate();
    const [product, setProduct] = useState(null);
    const [cartItems, setCartItems] = useState([]);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);

    const cartItem = useMemo(
        () => cartItems.find((item) => Number(item.product_id) === Number(id)),
        [cartItems, id]
    );

    useEffect(() => {
        let alive = true;

        async function load() {
            setLoading(true);
            try {
                const [productResponse, cartResponse] = await Promise.all([
                    apiRequest(`/api/${locale}/products/${id}`),
                    apiRequest(`/api/${locale}/cart`),
                ]);

                if (!alive) return;

                setProduct(productResponse.data);
                setCartItems(cartResponse.data || []);
                onCartChanged?.(cartResponse);
            } catch (error) {
                if (error.status !== 401) {
                    Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
                }
            } finally {
                if (alive) setLoading(false);
            }
        }

        load();

        return () => {
            alive = false;
        };
    }, [id, locale, onCartChanged, t]);

    const handleToggleCart = async () => {
        if (!product || saving) return;

        setSaving(true);
        try {
            const response = await apiRequest(`/api/${locale}/cart/${product.id}`, {
                method: cartItem ? 'DELETE' : 'POST',
            });

            setCartItems(response.data || []);
            onCartChanged?.(response);
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        } finally {
            setSaving(false);
        }
    };

    if (loading) {
        return <div className="flex h-64 items-center justify-center text-gray-500">{t('common.loading')}</div>;
    }

    if (!product) {
        return <div className="p-8 text-center text-gray-500">{fallbackText(t, 'products.notFound', 'Product not found')}</div>;
    }

    return (
        <div className="container mx-auto max-w-6xl px-4 py-8">
            <button
                onClick={() => navigate(`/${locale}/product-management`)}
                className="mb-6 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50"
            >
                {t('common.back')}
            </button>

            <div className="grid gap-8 rounded-3xl border border-gray-100 bg-white p-6 shadow-xl shadow-gray-200/60 md:grid-cols-2">
                <div className="overflow-hidden rounded-2xl bg-gray-100">
                    {product.image_url ? (
                        <img src={product.image_url} alt={product.name} className="h-[420px] w-full object-cover" />
                    ) : (
                        <div className="flex h-[420px] items-center justify-center text-gray-400">{t('products.noImage')}</div>
                    )}
                </div>

                <div className="flex flex-col justify-center">
                    <div className="mb-3 inline-flex w-fit rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700">
                        {product.code}
                    </div>
                    <h1 className="mb-4 text-4xl font-black text-gray-900">{product.name}</h1>
                    <div className="mb-6 text-3xl font-black text-blue-600">
                        {formatMoney(product.price, product.currency)}
                    </div>
                    <div className="mb-6 flex items-center gap-3 text-sm text-gray-600">
                        <span>{t('products.color')}:</span>
                        <span className="h-6 w-6 rounded-full border border-gray-200" style={{ backgroundColor: product.color || '#000' }} />
                        <span className="font-semibold uppercase">{product.color}</span>
                    </div>
                    <div
                        className="prose mb-8 max-w-none text-gray-600"
                        dangerouslySetInnerHTML={{ __html: product.description || fallbackText(t, 'products.noDescription', 'No description') }}
                    />

                    <div className="flex flex-wrap gap-3">
                        <button
                            onClick={handleToggleCart}
                            disabled={saving}
                            className={`inline-flex items-center gap-3 rounded-2xl px-6 py-4 text-base font-black text-white shadow-lg transition ${
                                cartItem ? 'bg-red-600 hover:bg-red-700' : 'bg-blue-600 hover:bg-blue-700'
                            } disabled:opacity-60`}
                        >
                            <span className="text-2xl leading-none">{cartItem ? '-' : '+'}</span>
                            {cartItem
                                ? fallbackText(t, 'cart.removeFromCart', 'Remove from cart')
                                : fallbackText(t, 'cart.addToCart', 'Add to cart')}
                        </button>

                        <button
                            onClick={() => navigate(`/${locale}/cart`)}
                            className="rounded-2xl border border-gray-200 bg-white px-6 py-4 font-bold text-gray-700 hover:bg-gray-50"
                        >
                            {fallbackText(t, 'cart.viewCart', 'View cart')}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
