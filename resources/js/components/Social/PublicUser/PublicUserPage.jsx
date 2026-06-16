import React, { useCallback, useEffect, useState } from "react";
import { useParams } from 'react-router-dom';
import Swal from 'sweetalert2';
import { apiRequest } from '../../../services/api';
import { PublicUserPosts } from './PublicUserPosts';
import { PublicUserProfile } from './PublicUserProfile';
import { PublicUserFriends } from './PublicUserFriends';

export function PublicUserPage({ locale, t }) {
    const { token } = useParams();
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(true);
    const [activeTab, setActiveTab] = useState('posts');

    const refreshUser = useCallback(async () => {
        const response = await apiRequest(`/api/${locale}/users/token/${token}`);
        setUser(response.data);
    }, [locale, token]);

    useEffect(() => {
        let alive = true;

        async function loadUser() {
            setLoading(true);

            try {
                const response = await apiRequest(`/api/${locale}/users/token/${token}`);

                if (alive) {
                    setUser(response.data);
                }
            } catch (error) {
                Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
            } finally {
                if (alive) {
                    setLoading(false);
                }
            }
        }

        loadUser();

        return () => {
            alive = false;
        };
    }, [locale, token, t]);

    const sendFriendRequest = async () => {
        try {
            await apiRequest(`/api/${locale}/friends/${token}`, {
                method: 'POST',
            });

            await refreshUser();
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    const cancelFriendRequest = async () => {
        try {
            await apiRequest(`/api/${locale}/friend-requests/${user.friend_state.request_id}/cancel`, {
                method: 'POST',
            });

            await refreshUser();
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    const acceptFriendRequest = async () => {
        try {
            await apiRequest(`/api/${locale}/friend-requests/${user.friend_state.request_id}/accept`, {
                method: 'POST',
            });

            await refreshUser();
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    const unfriend = async () => {
        try {
            await apiRequest(`/api/${locale}/friends/${token}`, {
                method: 'DELETE',
            });

            await refreshUser();
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    const getFriendButtonClass = (variant = 'primary') => {
        const classes = {
            primary: 'bg-slate-900 text-white hover:bg-slate-800',
            warning: 'bg-white text-amber-700 ring-1 ring-amber-200 hover:bg-amber-50',
            success: 'bg-emerald-600 text-white hover:bg-emerald-700',
            danger: 'bg-white text-red-600 ring-1 ring-red-100 hover:bg-red-50',
        };

        return `inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-bold shadow-sm transition ${classes[variant]}`;
    };

    const renderFriendButton = () => {
        const status = user?.friend_state?.status;

        if (status === 'self') {
            return null;
        }

        if (status === 'friends') {
            return <button onClick={unfriend} className={getFriendButtonClass('danger')}>{'H\u1ee7y k\u1ebft b\u1ea1n'}</button>;
        }

        if (status === 'pending_sent') {
            return <button onClick={cancelFriendRequest} className={getFriendButtonClass('warning')}>{'H\u1ee7y l\u1eddi m\u1eddi'}</button>;
        }

        if (status === 'pending_received') {
            return <button onClick={acceptFriendRequest} className={getFriendButtonClass('success')}>{'Ch\u1ea5p nh\u1eadn'}</button>;
        }

        return <button onClick={sendFriendRequest} className={getFriendButtonClass('primary')}>{'K\u1ebft b\u1ea1n'}</button>;
    };

    const tabs = [
        { key: 'posts', label: 'B\u00e0i \u0111\u0103ng' },
        { key: 'profile', label: 'Profile' },
        { key: 'friends', label: 'Danh s\u00e1ch b\u1ea1n b\u00e8' },
    ];

    if (loading) {
        return (
            <div className="mx-auto max-w-6xl px-4 py-10">
                <div className="rounded-3xl border border-slate-200 bg-white p-10 text-center text-slate-500 shadow-sm">
                    {t('common.loading')}
                </div>
            </div>
        );
    }

    if (!user) {
        return <div className="p-8 text-center text-gray-500">User not found.</div>;
    }

    return (
        <div className="min-h-[calc(100vh-120px)] bg-slate-50 px-4 py-6 sm:px-6 lg:px-8">
            <div className="mx-auto max-w-6xl space-y-5">
                <section className="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div className="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex min-w-0 items-center gap-4">
                            <div className="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-slate-900 text-2xl font-black text-white ring-4 ring-slate-100">
                                {user.avatar_url ? (
                                    <img src={user.avatar_url} alt={user.name || 'User avatar'} className="h-full w-full object-cover" />
                                ) : (
                                    <span>{(user.name || 'U').charAt(0).toUpperCase()}</span>
                                )}
                            </div>

                            <div className="min-w-0">
                                <h1 className="truncate text-2xl font-black tracking-tight text-slate-950 sm:text-3xl">{user.name}</h1>
                                <p className="mt-1 truncate text-sm font-medium text-slate-500">/{locale}/user/{user.public_token}</p>
                            </div>
                        </div>

                        <div className="shrink-0">
                            {renderFriendButton()}
                        </div>
                    </div>
                </section>

                <div className="grid gap-5 lg:grid-cols-[230px_minmax(0,1fr)]">
                    <aside className="h-fit rounded-3xl border border-slate-200 bg-white p-2 shadow-sm">
                        <div className="grid gap-1">
                            {tabs.map((tab) => (
                                <button
                                    key={tab.key}
                                    onClick={() => setActiveTab(tab.key)}
                                    className={`rounded-2xl px-4 py-3 text-left text-sm font-bold transition ${activeTab === tab.key
                                        ? 'bg-slate-900 text-white shadow-sm'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            ))}
                        </div>
                    </aside>

                    <main className="min-w-0">
                        {activeTab === 'posts' && <PublicUserPosts locale={locale} token={token} t={t} />}
                        {activeTab === 'profile' && <PublicUserProfile user={user} />}
                        {activeTab === 'friends' && <PublicUserFriends locale={locale} token={token} t={t} />}
                    </main>
                </div>
            </div>
        </div>
    );
}
