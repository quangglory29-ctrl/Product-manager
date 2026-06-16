import React, { useEffect, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest } from '../../../services/api';

export function PublicUserFriends({ locale, token, t }) {
    const [friends, setFriends] = useState([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        let alive = true;

        async function loadFriends() {
            setLoading(true);

            try {
                const response = await apiRequest(`/api/${locale}/users/token/${token}/friends`);

                if (alive) {
                    setFriends(response.data || []);
                }
            } catch (error) {
                Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
            } finally {
                if (alive) {
                    setLoading(false);
                }
            }
        }

        loadFriends();

        return () => {
            alive = false;
        };
    }, [locale, token, t]);

    if (loading) {
        return <div className="rounded-3xl border border-slate-200 bg-white p-10 text-center text-slate-500 shadow-sm">{t('common.loading')}</div>;
    }

    return (
        <div className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div className="mb-6 flex items-center justify-between gap-4">
                <div>
                    <h2 className="text-2xl font-black text-slate-950">{'Danh s\u00e1ch b\u1ea1n b\u00e8'}</h2>
                    <p className="mt-1 text-sm text-slate-500">{friends.length} {'ng\u01b0\u1eddi b\u1ea1n'}</p>
                </div>
            </div>

            {friends.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-6 py-10 text-center text-slate-500">
                    {'Ch\u01b0a c\u00f3 d\u1eef li\u1ec7u b\u1ea1n b\u00e8.'}
                </div>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {friends.map((friend) => (
                        <div key={friend.public_token || friend.id} className="flex items-center gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 transition hover:-translate-y-0.5 hover:bg-white hover:shadow-md">
                            <div className="flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl bg-slate-900 text-lg font-black text-white">
                                {friend.avatar_url ? (
                                    <img src={friend.avatar_url} alt={friend.name || 'Friend avatar'} className="h-full w-full object-cover" />
                                ) : (
                                    <span>{(friend.name || 'U').charAt(0).toUpperCase()}</span>
                                )}
                            </div>

                            <div className="min-w-0">
                                <div className="truncate text-base font-black text-slate-900">{friend.name}</div>
                                <div className="truncate text-sm text-slate-500">@{friend.public_token || friend.id}</div>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
