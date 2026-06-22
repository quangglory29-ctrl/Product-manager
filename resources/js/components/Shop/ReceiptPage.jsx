import React, { useEffect, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';
import { formatMoney } from './utils';

export default function ReceiptPage({ locale, t }) {
    const { orderNumber } = useParams();
    const navigate = useNavigate();
    const [order, setOrder] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        let alive = true;

        async function loadReceipt() {
            try {
                const response = await apiRequest(`/api/${locale}/orders/receipt/${orderNumber}`);

                if (alive) {
                    setOrder(response.data);
                }
            } catch (error) {
                Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
                navigate(`/${locale}/orders`);
            } finally {
                if (alive) {
                    setLoading(false);
                }
            }
        }

        loadReceipt();

        return () => {
            alive = false;
        };
    }, [locale, orderNumber, navigate, t]);

    if (loading) {
        return <div className="p-8 text-center text-gray-500">{t('common.loading')}</div>;
    }

    if (!order) {
        return <div className="p-8 text-center text-gray-500">Receipt not found</div>;
    }

    return (
        <div className="container mx-auto max-w-4xl px-4 py-8">
            <div className="rounded-3xl bg-white p-8 shadow-xl shadow-gray-200/60">
                <h1 className="mb-2 text-3xl font-black text-gray-900">Receipt</h1>
                <p className="mb-6 text-gray-500">Order #{order.order_number || order.id}</p>

                <div>Status: <strong>{order.status}</strong></div>
                <div>
                    Payment: <strong>{order.payment_provider} - {order.provider_details?.payment_status || '-'}</strong>
                </div>
                <div>Total: <strong>{formatMoney(order.total, order.currency)}</strong></div>

                <div className="divide-y divide-gray-100">
                    {(order.items || []).map((item) => (
                        <div key={item.id} className="flex justify-between py-4">
                            <div>
                                <div className="font-bold text-gray-900">{item.product_name || item.name}</div>
                                <div className="text-sm text-gray-500">Qty: {item.quantity}</div>
                            </div>
                            <div className="font-bold">
                                {formatMoney(item.total || item.subtotal || item.price, item.currency || order.currency)}
                            </div>
                        </div>
                    ))}
                </div>

                <button
                    onClick={() => navigate(`/${locale}/orders`)}
                    className="mt-8 rounded-xl bg-blue-600 px-5 py-3 font-bold text-white hover:bg-blue-700"
                >
                    Back to orders
                </button>
            </div>
        </div>
    );
}
