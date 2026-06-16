import React, { useEffect, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';

export default function FriendRequestsPage({ locale, t }) {
    const [requests, setRequests] = useState([]);
    const [loading, setLoading] = useState(true);

    const load = async () => {
        setLoading(true);

        try {
            const response = await apiRequest(`/api/${locale}/friend-requests/incoming`);
            setRequests(response.data || []);
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, [locale]);

    const accept = async (requestId) => {
        try {
            const response = await apiRequest(`/api/${locale}/friend-requests/${requestId}/accept`, { method: 'POST' });
            Swal.fire(t('common.success'), response.message, 'success');
            await load();
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    const reject = async (requestId) => {
        try {
            const response = await apiRequest(`/api/${locale}/friend-requests/${requestId}/reject`, { method: 'POST' });
            Swal.fire(t('common.success'), response.message, 'success');
            await load();
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    if (loading) {
        return <div>{t('common.loading')}</div>;
    }

    return (
        <div className="container mx-auto max-w-3xl px-4 py-8">
            <h1 className="mb-6 text-3xl font-black text-gray-900">Lời mời kết bạn</h1>

            {requests.length === 0 ? (
                <div>Không có lời mời kết bạn.</div>
            ) : (
                <div>
                    {requests.map((request) => (
                        <div key={request.id} className="mb-3 rounded-xl border bg-white p-4">
                            <div className="font-bold">{request.sender?.name}</div>
                            <div className="mt-3 flex gap-2">
                                <button onClick={() => accept(request.id)}>Chấp thuận</button>
                                <button onClick={() => reject(request.id)}>Từ chối</button>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}