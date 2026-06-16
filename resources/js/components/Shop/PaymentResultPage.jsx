import React, { useEffect, useMemo, useState } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import { apiRequest } from '../../services/api';
import { fallbackText } from './utils';

function ResultIcon({ status }) {
    if (status === 'success') {
        return (
            <svg xmlns="http://www.w3.org/2000/svg" className="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                <path d="M20 6 9 17l-5-5" />
            </svg>
        );
    }

    if (status === 'in_progress') {
        return (
            <svg xmlns="http://www.w3.org/2000/svg" className="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                <circle cx="12" cy="12" r="9" />
                <path d="M12 7v5l3 3" />
            </svg>
        );
    }

    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
            <path d="M18 6 6 18" />
            <path d="m6 6 12 12" />
        </svg>
    );
}

function label(status, t) {
    switch (status) {
        case 'success':
            return fallbackText(t, 'payment.success', 'Payment successful');
        case 'failed':
            return fallbackText(t, 'payment.failed', 'Payment failed');
        case 'refunded':
            return 'Payment refunded';
        default:
            return 'Payment in progress';
    }
}

function colorClasses(status) {
    switch (status) {
        case 'success':
            return 'bg-emerald-100 text-emerald-600';
        case 'failed':
            return 'bg-red-100 text-red-600';
        case 'refunded':
            return 'bg-amber-100 text-amber-600';
        default:
            return 'bg-blue-100 text-blue-600';
    }
}

export default function PaymentResultPage({ locale, t }) {
    const navigate = useNavigate();
    const location = useLocation();
    const query = useMemo(() => new URLSearchParams(location.search), [location.search]);
    const orderId = query.get('order');
    const sessionId = query.get('session_id');
    const [order, setOrder] = useState(null);
    const [status, setStatus] = useState(query.get('status') || 'in_progress');
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        let alive = true;

        async function load() {
            if (!orderId) {
                setLoading(false);
                return;
            }

            try {
                let response = await apiRequest(`/api/${locale}/orders/${orderId}`);

                const shouldSyncStripe = response.data?.payment_provider === 'stripe'
                    && response.data?.status === 'in_progress'
                    && sessionId;

                if (shouldSyncStripe) {
                    response = await apiRequest(`/api/${locale}/orders/${orderId}/sync-status?session_id=${encodeURIComponent(sessionId)}`);
                }

                if (!alive) return;
                setOrder(response.data || null);
                setStatus(response.data?.status || query.get('status') || 'in_progress');
            } catch (error) {
                // keep query-string fallback
            } finally {
                if (alive) setLoading(false);
            }
        }

        load();

        return () => {
            alive = false;
        };
    }, [locale, orderId, sessionId, query]);

    const errorMessage = order?.error_message || order?.provider_payload?.sync_error;

    return (
        <div className="container mx-auto max-w-3xl px-4 py-16">
            <div className="rounded-3xl border border-gray-100 bg-white p-10 text-center shadow-xl shadow-gray-200/60">
                <div className={`mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full ${colorClasses(status)}`}>
                    <ResultIcon status={status} />
                </div>
                <h1 className="text-3xl font-black text-gray-900">{loading ? t('common.loading') : label(status, t)}</h1>
                <p className="mt-3 text-gray-500">Order #{orderId || '-'}</p>
                <p className="mt-2 text-sm text-gray-500">Current status: {status}</p>

                {errorMessage && (
                    <div className="mt-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-left">
                        <div className="mb-2 text-sm font-black text-red-700">Error details</div>
                        <div className="text-sm text-red-700">{String(errorMessage)}</div>
                    </div>
                )}

                <div className="mt-8 flex flex-wrap justify-center gap-3">
                    <button onClick={() => navigate(`/${locale}/orders`)} className="rounded-2xl bg-blue-600 px-6 py-3 font-black text-white hover:bg-blue-700">
                        {fallbackText(t, 'orders.title', 'Purchase history')}
                    </button>
                    <button onClick={() => navigate(`/${locale}/product-management`)} className="rounded-2xl border border-gray-200 bg-white px-6 py-3 font-black text-gray-700 hover:bg-gray-50">
                        {t('nav.products')}
                    </button>
                </div>
            </div>
        </div>
    );
}


