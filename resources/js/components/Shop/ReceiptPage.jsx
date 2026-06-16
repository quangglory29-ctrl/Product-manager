import React, { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';

export default function ReceiptPage({ locale, t }) {
    const { orderNumber } = useParams();
    const [receipt, setReceipt] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        let alive = true;

        async function loadReceipt() {
            setLoading(true);

            try {
                const response = await apiRequest(`/api/${locale}/orders/receipt/${orderNumber}`);

                if (alive) {
                    setReceipt(response.data || response);
                }
            } catch (error) {
                Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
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
    }, [locale, orderNumber, t]);

    if (loading) {
        return <div className="p-8 text-center text-gray-500">{t('common.loading')}</div>;
    }

    return (
        <div className="mx-auto max-w-3xl px-4 py-10">
            <div className="rounded-3xl border border-gray-100 bg-white p-8 shadow-lg shadow-gray-200/50">
                <h1 className="text-3xl font-black text-gray-900">Receipt</h1>
                <p className="mt-2 text-sm font-semibold text-gray-500">Order #{orderNumber}</p>

                <div className="mt-6 rounded-2xl bg-gray-50 p-5 text-sm text-gray-700">
                    <pre className="whitespace-pre-wrap break-words font-sans">{JSON.stringify(receipt, null, 2)}</pre>
                </div>
            </div>
        </div>
    );
}
