import React, { useEffect, useMemo, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';
import { fallbackText, formatMoney } from './utils';

export default function CartPage({ locale, t, onCartChanged }) {
    const navigate = useNavigate();
    const [items, setItems] = useState([]);
    const [subtotal, setSubtotal] = useState(0);
    const [currency, setCurrency] = useState('USD');
    const [loading, setLoading] = useState(true);

    const count = useMemo(() => items.reduce((sum, item) => sum + Number(item.quantity || 0), 0), [items]);

    const sync = (response) => {
        setItems(response.data || []);
        setSubtotal(response.subtotal || 0);
        setCurrency(response.currency || 'USD');
        onCartChanged?.(response);
    };

    useEffect(() => {
        let alive = true;
        async function load() {
            try {
                const response = await apiRequest(`/api/${locale}/cart`);
                if (!alive) return;
                sync(response);
            } catch (error) {
                if (error.status !== 401) {
                    Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
                }
            } finally {
                if (alive) setLoading(false);
            }
        }
        load();
        return () => { alive = false; };
    }, [locale]);

    const updateQuantity = async (productId, quantity) => {
        try {
            const response = await apiRequest(`/api/${locale}/cart/${productId}`, {
                method: 'PUT',
                body: JSON.stringify({ quantity }),
            });
            sync(response);
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    const removeItem = async (productId) => {
        try {
            const response = await apiRequest(`/api/${locale}/cart/${productId}`, { method: 'DELETE' });
            sync(response);
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    const emptyCart = async () => {
        const result = await Swal.fire({
            title: fallbackText(t, 'cart.emptyCart', 'Empty cart'),
            text: fallbackText(t, 'cart.emptyConfirm', 'Remove all products from cart?'),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: fallbackText(t, 'cart.emptyCart', 'Empty cart'),
            cancelButtonText: t('common.cancel'),
        });

        if (!result.isConfirmed) return;

        try {
            const response = await apiRequest(`/api/${locale}/cart`, { method: 'DELETE' });
            sync(response);
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    if (loading) {
        return <div className="flex h-64 items-center justify-center text-gray-500">{t('common.loading')}</div>;
    }

    return (
        <div className="container mx-auto max-w-6xl px-4 py-8">
            <div className="mb-8 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-black text-gray-900">{fallbackText(t, 'cart.title', 'Shopping cart')}</h1>
                    <p className="mt-2 text-sm text-gray-500">{count} {fallbackText(t, 'cart.items', 'items')}</p>
                </div>
                <div className="flex gap-3">
                    <button onClick={() => navigate(`/${locale}/products`)} className="rounded-xl border border-gray-200 bg-white px-4 py-2 font-semibold text-gray-700 hover:bg-gray-50">{t('nav.products')}</button>
                    <button onClick={() => navigate(`/${locale}/product-management`)} className="rounded-xl border border-gray-200 bg-white px-4 py-2 font-semibold text-gray-700 hover:bg-gray-50">{t('nav.products')}</button>
                    <button onClick={emptyCart} className="rounded-xl bg-red-600 px-4 py-2 font-semibold text-white hover:bg-red-700">{fallbackText(t, 'cart.emptyCart', 'Empty cart')}</button>
                </div>
            </div>

            {items.length === 0 ? (
                <div className="rounded-3xl border border-dashed border-gray-200 bg-white p-12 text-center text-gray-500">
                    {fallbackText(t, 'cart.emptyState', 'Your cart is empty.')}
                </div>
            ) : (
                <div className="grid gap-6 lg:grid-cols-[1.8fr_0.8fr]">
                    <div className="space-y-4">
                        {items.map((item) => (
                            <div key={item.id} className="flex flex-col gap-4 rounded-3xl border border-gray-100 bg-white p-5 shadow-sm md:flex-row md:items-center">
                                <div className="h-24 w-24 overflow-hidden rounded-2xl bg-gray-100">
                                    {item.product?.image_url ? (
                                        <img src={item.product.image_url} alt={item.product.name} className="h-full w-full object-cover" />
                                    ) : null}
                                </div>
                                <div className="min-w-0 flex-1">
                                    <div className="text-lg font-black text-gray-900">{item.product?.name}</div>
                                    <div className="mt-1 text-sm text-gray-500">{item.product?.code}</div>
                                    <div className="mt-2 text-sm font-bold text-blue-600">{formatMoney(item.product?.display_price ?? item.product?.price, item.product?.display_currency ?? item.product?.currency)}</div>
                                </div>
                                <div className="flex items-center gap-3">
                                    <button onClick={() => updateQuantity(item.product_id, item.quantity - 1)} className="h-10 w-10 rounded-full border border-gray-200 text-xl font-bold">-</button>
                                    <span className="min-w-8 text-center font-black text-gray-800">{item.quantity}</span>
                                    <button onClick={() => updateQuantity(item.product_id, item.quantity + 1)} className="h-10 w-10 rounded-full border border-gray-200 text-xl font-bold">+</button>
                                </div>
                                <div className="w-28 text-right font-black text-gray-900">{formatMoney(item.line_total, item.product?.display_currency ?? currency)}</div>
                                <button onClick={() => removeItem(item.product_id)} className="rounded-xl bg-gray-100 px-4 py-2 text-sm font-bold text-red-600 hover:bg-red-50">{fallbackText(t, 'cart.remove', 'Remove')}</button>
                            </div>
                        ))}
                    </div>

                    <div className="h-fit rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                        <h2 className="text-xl font-black text-gray-900">{fallbackText(t, 'checkout.summary', 'Order summary')}</h2>
                        <div className="mt-6 flex items-center justify-between text-sm text-gray-500">
                            <span>{fallbackText(t, 'cart.items', 'Items')}</span>
                            <span>{count}</span>
                        </div>
                        <div className="mt-4 flex items-center justify-between text-lg font-black text-gray-900">
                            <span>{fallbackText(t, 'checkout.total', 'Total')}</span>
                            <span>{formatMoney(subtotal, currency)}</span>
                        </div>
                        <button onClick={() => navigate(`/${locale}/checkout`)} className="mt-6 w-full rounded-2xl bg-blue-600 px-4 py-4 text-base font-black text-white hover:bg-blue-700">
                            {fallbackText(t, 'checkout.title', 'Checkout')}
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}
