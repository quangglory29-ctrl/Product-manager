import React, { useEffect, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest, downloadFile, openInNewTab } from '../../services/api';
import { fallbackText, formatMoney } from './utils';

function statusLabel(status) {
    switch (status) {
        case 'in_progress':
            return 'In Progress';
        case 'success':
            return 'Success';
        case 'failed':
            return 'Failed';
        case 'refunded':
            return 'Refunded';
        default:
            return status || '-';
    }
}

function paymentMethodLabel(provider) {
    if (provider === 'stripe') return 'Credit Card';
    if (provider === 'paypal') return 'PayPal';
    return (provider || '-').toUpperCase();
}

function formatOrderDate(isoString) {
    if (!isoString) return '-';
    const date = new Date(isoString);
    if (Number.isNaN(date.getTime())) return '-';
    return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' }).format(date);
}

function primaryTitle(order) {
    const items = order.items || [];
    if (!items.length) return order.order_number;
    if (items.length === 1) return items[0].product_name;
    return `${items[0].product_name} +${items.length - 1}`;
}

export default function OrderHistoryPage({ locale, t }) {
    const [orders, setOrders] = useState([]);
    const [loading, setLoading] = useState(true);

    const load = async () => {
        try {
            const response = await apiRequest(`/api/${locale}/orders`);
            setOrders(response.data || []);
        } catch (error) {
            if (error.status !== 401) {
                Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
            }
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, [locale]);

    const openReceipt = async (order) => {
        try {
            await openInNewTab(`/api/${locale}/orders/${order.id}/receipt`, `receipt-${order.order_number}`);
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    const openInvoice = async (order) => {
        try {
            await downloadFile(`/api/${locale}/orders/${order.id}/invoice`, `invoice-${order.order_number}.pdf`);
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    const refund = async (orderId) => {
        const result = await Swal.fire({
            title: fallbackText(t, 'orders.refund', 'Request refund'),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: fallbackText(t, 'orders.refund', 'Request refund'),
            cancelButtonText: t('common.cancel'),
        });
        if (!result.isConfirmed) return;

        try {
            await apiRequest(`/api/${locale}/orders/${orderId}/refund`, { method: 'POST' });
            await load();
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    if (loading) {
        return <div className="flex h-64 items-center justify-center text-gray-500">{t('common.loading')}</div>;
    }

    return (
        <div className="container mx-auto max-w-7xl px-4 py-8">
            <h1 className="mb-6 text-3xl font-bold text-slate-900">{fallbackText(t, 'orders.title', 'Lịch sử mua')}</h1>

            {orders.length === 0 ? (
                <div className="rounded-lg border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">
                    {fallbackText(t, 'orders.empty', 'No transactions yet.')}
                </div>
            ) : (
                <div className="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                    <table className="min-w-full text-left">
                        <thead className="border-b border-slate-200 bg-slate-50">
                            <tr className="text-sm font-semibold text-slate-700">
                                <th className="px-4 py-3">Sản phẩm</th>
                                <th className="px-4 py-3">Ngày</th>
                                <th className="px-4 py-3">Tổng giá</th>
                                <th className="px-4 py-3">Loại thanh toán</th>
                                <th className="px-4 py-3">Trạng thái</th>
                                <th className="px-4 py-3">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-200">
                            {orders.map((order) => {
                                const canRefund = order.status === 'success';
                                return (
                                    <tr key={order.id} className="text-sm text-slate-700">
                                        <td className="px-4 py-4">
                                            <div className="font-medium text-slate-900">{primaryTitle(order)}</div>
                                            <div className="mt-1 text-xs text-slate-500">{order.order_number}</div>
                                        </td>
                                        <td className="px-4 py-4 whitespace-nowrap">{formatOrderDate(order.created_at)}</td>
                                        <td className="px-4 py-4 font-semibold text-emerald-700 whitespace-nowrap">{formatMoney(order.total, order.currency)}</td>
                                        <td className="px-4 py-4 whitespace-nowrap">{paymentMethodLabel(order.payment_provider)}</td>
                                        <td className="px-4 py-4 whitespace-nowrap">{statusLabel(order.status)}</td>
                                        <td className="px-4 py-4">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <button onClick={() => openReceipt(order)} className="rounded border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50">
                                                    {fallbackText(t, 'orders.receipt', 'Biên lai')}
                                                </button>
                                                <button onClick={() => openInvoice(order)} className="rounded border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50">
                                                    {fallbackText(t, 'orders.invoice', 'Hóa đơn')}
                                                </button>
                                                <button
                                                    onClick={() => canRefund && refund(order.id)}
                                                    disabled={!canRefund}
                                                    className={`rounded px-3 py-1.5 text-xs font-medium text-white ${canRefund ? 'bg-red-600 hover:bg-red-700' : 'cursor-not-allowed bg-slate-300'}`}
                                                >
                                                    {fallbackText(t, 'orders.refund', 'Yêu cầu hoàn tiền')}
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            )}
        </div>
    );
}
