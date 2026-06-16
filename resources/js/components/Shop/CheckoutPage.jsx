import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';

export default function CheckoutPage({ locale, user, t, onCartChanged }) {
    const navigate = useNavigate();
    const [loading, setLoading] = useState(false);
    const [formData, setFormData] = useState({
        shipping_address: user?.hometown || '',
        payment_method: 'cod',
    });

    const handleSubmit = async (event) => {
        event.preventDefault();
        setLoading(true);

        try {
            const response = await apiRequest(`/api/${locale}/orders/checkout`, {
                method: 'POST',
                body: JSON.stringify(formData),
            });

            onCartChanged?.();
            Swal.fire(t('common.success'), response.message || 'Order created successfully.', 'success');
            navigate(`/${locale}/orders`);
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="mx-auto max-w-2xl px-4 py-10">
            <form onSubmit={handleSubmit} className="rounded-3xl border border-gray-100 bg-white p-8 shadow-lg shadow-gray-200/50">
                <h1 className="text-3xl font-black text-gray-900">Checkout</h1>

                <label className="mt-6 block text-sm font-bold text-gray-700">Shipping address</label>
                <textarea
                    value={formData.shipping_address}
                    onChange={(event) => setFormData((data) => ({ ...data, shipping_address: event.target.value }))}
                    className="mt-2 min-h-28 w-full rounded-2xl border border-gray-200 px-4 py-3 outline-none focus:border-blue-500"
                    required
                />

                <label className="mt-5 block text-sm font-bold text-gray-700">Payment method</label>
                <select
                    value={formData.payment_method}
                    onChange={(event) => setFormData((data) => ({ ...data, payment_method: event.target.value }))}
                    className="mt-2 w-full rounded-2xl border border-gray-200 px-4 py-3 outline-none focus:border-blue-500"
                >
                    <option value="cod">COD</option>
                    <option value="stripe">Stripe</option>
                </select>

                <button disabled={loading} className="mt-6 w-full rounded-2xl bg-blue-600 px-5 py-3 font-black text-white hover:bg-blue-700 disabled:opacity-60">
                    {loading ? t('common.loading') : 'Place order'}
                </button>
            </form>
        </div>
    );
}
