import React, { useEffect, useMemo, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';
import { fallbackText, formatMoney } from './utils';

export default function CheckoutPage({ locale, user, t, onCartChanged }) {
    const [items, setItems] = useState([]);
    const [subtotal, setSubtotal] = useState(0);
    const [currency, setCurrency] = useState('USD');
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [form, setForm] = useState({
        payment_provider: 'stripe',
        email: user?.email || '',
        phone: user?.phone || '',
        shipping_address: user?.hometown || '',
    });

    useEffect(() => {
        let alive = true;
        async function load() {
            try {
                const response = await apiRequest(`/api/${locale}/cart`);
                if (!alive) return;
                setItems(response.data || []);
                setSubtotal(response.subtotal || 0);
                setCurrency(response.currency || 'USD');
                onCartChanged?.(response);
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
    }, [locale, onCartChanged, t]);

    const canSubmit = useMemo(() => items.length > 0 && !saving, [items.length, saving]);

    const submit = async (event) => {
        event.preventDefault();
        setSaving(true);
        try {
            const response = await apiRequest(`/api/${locale}/orders/checkout`, {
                method: 'POST',
                body: JSON.stringify(form),
            });

            onCartChanged?.({ data: [], count: 0, subtotal: 0, currency });
            window.location.href = response.checkout_url;
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        } finally {
            setSaving(false);
        }
    };

    if (loading) {
        return <div className="flex h-64 items-center justify-center text-gray-500">{t('common.loading')}</div>;
    }

    return (
        <div className="container mx-auto max-w-6xl px-4 py-8">
            <h1 className="mb-8 text-3xl font-black text-gray-900">{fallbackText(t, 'checkout.title', 'Checkout')}</h1>
            <div className="grid gap-6 lg:grid-cols-[1fr_0.9fr]">
                <form onSubmit={submit} className="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div className="grid gap-5 md:grid-cols-2">
                        <label className="block">
                            <span className="mb-2 block text-sm font-bold text-gray-700">Email</span>
                            <input value={form.email} onChange={(e) => setForm((prev) => ({ ...prev, email: e.target.value }))} className="w-full rounded-xl border border-gray-200 px-4 py-3" />
                        </label>
                        <label className="block">
                            <span className="mb-2 block text-sm font-bold text-gray-700">Phone</span>
                            <input value={form.phone} onChange={(e) => setForm((prev) => ({ ...prev, phone: e.target.value }))} className="w-full rounded-xl border border-gray-200 px-4 py-3" />
                        </label>
                    </div>
                    <label className="mt-5 block">
                        <span className="mb-2 block text-sm font-bold text-gray-700">Shipping address</span>
                        <textarea value={form.shipping_address} onChange={(e) => setForm((prev) => ({ ...prev, shipping_address: e.target.value }))} rows={4} className="w-full rounded-xl border border-gray-200 px-4 py-3" />
                    </label>

                    <div className="mt-6">
                        <div className="mb-3 text-sm font-bold text-gray-700">{fallbackText(t, 'checkout.paymentMethod', 'Payment method')}</div>
                        <div className="grid gap-3 md:grid-cols-2">
                            {['stripe', 'paypal'].map((provider) => (
                                <button
                                    key={provider}
                                    type="button"
                                    onClick={() => setForm((prev) => ({ ...prev, payment_provider: provider }))}
                                    className={`rounded-2xl border px-4 py-4 text-left font-bold transition ${form.payment_provider === provider ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-gray-200 bg-white text-gray-700'}`}
                                >
                                    {provider === 'stripe' ? 'Stripe' : 'PayPal'}
                                </button>
                            ))}
                        </div>
                    </div>

                    <button disabled={!canSubmit} className="mt-8 w-full rounded-2xl bg-blue-600 px-4 py-4 text-base font-black text-white hover:bg-blue-700 disabled:opacity-60">
                        {saving ? fallbackText(t, 'checkout.processing', 'Redirecting...') : fallbackText(t, 'checkout.payNow', 'Pay now')}
                    </button>
                </form>

                <div className="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                    <h2 className="text-xl font-black text-gray-900">{fallbackText(t, 'checkout.orderDetails', 'Order details')}</h2>
                    <div className="mt-5 space-y-4">
                        {items.map((item) => (
                            <div key={item.id} className="flex items-center justify-between gap-4 border-b border-gray-100 pb-4">
                                <div>
                                    <div className="font-bold text-gray-800">{item.product?.name}</div>
                                    <div className="text-sm text-gray-500">x{item.quantity}</div>
                                </div>
                                <div className="font-bold text-gray-900">{formatMoney(item.line_total, item.product?.display_currency ?? currency)}</div>
                            </div>
                        ))}
                    </div>
                    <div className="mt-6 flex items-center justify-between text-lg font-black text-gray-900">
                        <span>{fallbackText(t, 'checkout.total', 'Total')}</span>
                        <span>{formatMoney(subtotal, currency)}</span>
                    </div>
                </div>
            </div>
        </div>
    );
}
