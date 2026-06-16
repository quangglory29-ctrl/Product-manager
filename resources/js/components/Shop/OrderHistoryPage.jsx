import React, { useEffect, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';

export default function OrderHistoryPage({ locale, t }) {
    const [orders, setOrders] = useState([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        let alive = true;

        async function loadOrders() {
            setLoading(true);

            try {
                const response = await apiRequest(`/api/${locale}/orders`);
                if (alive) {
                    setOrders(response.data || []);
                }
            } catch (error) {
                Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
            } finally {
                if (alive) {
                    setLoading(false);
                }
            }
        }

        loadOrders();

        return () => {
            alive = false;
        };
    }, [locale, t]);

    if (loading) {
        return <div className="p-8 text-center text-gray-500">{t('common.loading')}</div>;
    }

    return (
        <div className="mx-auto max-w-5xl px-4 py-10">
            <div className="rounded-3xl border border-gray-100 bg-white p-8 shadow-lg shadow-gray-200/50">
                <h1 className="text-3xl font-black text-gray-900">Order history</h1>

                {orders.length === 0 ? (
                    <div className="mt-6 rounded-2xl border border-dashed border-gray-200 p-8 text-center text-gray-500">No orders found.</div>
                ) : (
                    <div className="mt-6 overflow-hidden rounded-2xl border border-gray-100">
                        {orders.map((order) => (
                            <div key={order.id || order.order_number} className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 p-4 last:border-b-0">
                                <div>
                                    <div className="font-black text-gray-900">#{order.order_number || order.id}</div>
                                    <div className="text-sm text-gray-500">{order.status || '-'}</div>
                                </div>
                                <div className="font-black text-gray-900">{order.total || order.total_amount || '-'}</div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}
