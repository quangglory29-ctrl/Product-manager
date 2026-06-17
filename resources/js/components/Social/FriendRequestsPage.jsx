import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';

export default function FriendRequestsPage({ locale, t }) {
    const [requests, setRequests] = useState([]);
    const [loading, setLoading] = useState(true);
    const [processingId, setProcessingId] = useState(null);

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
        setProcessingId(requestId);

        try {
            const response = await apiRequest(`/api/${locale}/friend-requests/${requestId}/accept`, { method: 'POST' });
            Swal.fire(t('common.success'), response.message, 'success');
            await load();
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        } finally {
            setProcessingId(null);
        }
    };

    const reject = async (requestId) => {
        setProcessingId(requestId);

        try {
            const response = await apiRequest(`/api/${locale}/friend-requests/${requestId}/reject`, { method: 'POST' });
            Swal.fire(t('common.success'), response.message, 'success');
            await load();
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        } finally {
            setProcessingId(null);
        }
    };

    if (loading) {
        return (
            <div className="mx-auto max-w-5xl px-4 py-10">
                <div className="animate-pulse rounded-3xl border border-slate-100 bg-white p-8 shadow-xl shadow-slate-200/60">
                    <div className="h-8 w-56 rounded-full bg-slate-200" />
                    <div className="mt-8 h-24 rounded-2xl bg-slate-100" />
                    <div className="mt-4 h-24 rounded-2xl bg-slate-100" />
                </div>
            </div>
        );
    }

    return (
        <div className="mx-auto max-w-5xl px-4 py-10">
            <section className="mb-8 overflow-hidden rounded-3xl bg-gradient-to-r from-blue-600 via-indigo-600 to-violet-600 p-8 text-white shadow-2xl shadow-blue-200/60">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p className="text-sm font-bold uppercase tracking-[0.25em] text-blue-100">Social</p>
                        <h1 className="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Lời mời kết bạn</h1>
                        <p className="mt-2 max-w-2xl text-sm font-medium text-blue-100">
                            Quản lý các lời mời đang chờ xác nhận và kết nối với bạn bè mới.
                        </p>
                    </div>

                    <div className="inline-flex w-fit items-center rounded-2xl bg-white/15 px-4 py-2 text-sm font-black backdrop-blur">
                        {requests.length} lời mời
                    </div>
                </div>
            </section>

            {requests.length === 0 ? (
                <div className="rounded-3xl border border-dashed border-slate-200 bg-white p-12 text-center shadow-xl shadow-slate-200/50">
                    <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-blue-50 text-3xl">🤝</div>
                    <h2 className="mt-5 text-2xl font-black text-slate-900">Chưa có lời mời nào</h2>
                    <p className="mx-auto mt-2 max-w-md text-sm font-medium text-slate-500">
                        Khi có người gửi lời mời kết bạn, danh sách sẽ hiển thị tại đây.
                    </p>
                </div>
            ) : (
                <div className="space-y-4">
                    {requests.map((request) => {
                        const sender = request.sender || {};
                        const disabled = processingId === request.id;

                        return (
                            <article key={request.id} className="rounded-3xl border border-slate-100 bg-white p-5 shadow-xl shadow-slate-200/50 transition hover:-translate-y-0.5 hover:shadow-2xl hover:shadow-slate-200/70">
                                <div className="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="flex min-w-0 items-center gap-4">
                                        <Link to={`/${locale}/user/${sender.public_token}`} className="shrink-0 rounded-full focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                                            {sender.avatar_url ? (
                                                <img src={sender.avatar_url} alt={sender.name || 'Avatar'} className="h-16 w-16 rounded-full object-cover ring-4 ring-blue-50" />
                                            ) : (
                                                <div className="flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-blue-500 to-indigo-500 text-xl font-black text-white ring-4 ring-blue-50">
                                                    {(sender.name || 'U').charAt(0).toUpperCase()}
                                                </div>
                                            )}
                                        </Link>

                                        <div className="min-w-0">
                                            <Link to={`/${locale}/user/${sender.public_token}`} className="block truncate text-lg font-black text-slate-900 hover:text-blue-600">
                                                {sender.name || 'Unknown user'}
                                            </Link>
                                            <p className="mt-1 text-sm font-medium text-slate-500">Muốn kết bạn với bạn</p>
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap gap-3 sm:justify-end">
                                        <button
                                            type="button"
                                            disabled={disabled}
                                            onClick={() => accept(request.id)}
                                            className="rounded-2xl bg-blue-600 px-5 py-3 text-sm font-black text-white shadow-lg shadow-blue-200 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            Chấp thuận
                                        </button>

                                        <button
                                            type="button"
                                            disabled={disabled}
                                            onClick={() => reject(request.id)}
                                            className="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-black text-slate-700 shadow-sm transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            Từ chối
                                        </button>
                                    </div>
                                </div>
                            </article>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
