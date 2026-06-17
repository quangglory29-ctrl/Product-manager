import React, { useEffect, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest } from '../../../services/api';
import { PostCard } from '../PostCard';

export function PublicUserPosts({ locale, token, t }) {
    const [posts, setPosts] = useState([]);
    const [pagination, setPagination] = useState({});
    const [currentPage, setCurrentPage] = useState(1);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        let alive = true;

        async function loadPosts() {
            setLoading(true);

            try {
                const response = await apiRequest(`/api/${locale}/users/token/${token}/posts?page=${currentPage}`);

                if (alive) {
                    setPosts(response.data || []);
                    setPagination(response.pagination || {});
                }
            } catch (error) {
                Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
            } finally {
                if (alive) {
                    setLoading(false);
                }
            }
        }

        loadPosts();

        return () => {
            alive = false;
        };
    }, [locale, token, currentPage, t]);

    if (loading && posts.length === 0) {
        return <div className="rounded-3xl border border-slate-200 bg-white p-10 text-center text-slate-500 shadow-sm">{t('common.loading')}</div>;
    }

    return (
        <div className="space-y-5">
            {posts.length === 0 ? (
                <div className="rounded-3xl border border-dashed border-slate-200 bg-white p-10 text-center text-slate-500 shadow-sm">
                    {'Ch\u01b0a c\u00f3 b\u00e0i \u0111\u0103ng n\u00e0o.'}
                </div>
            ) : (
                <div className="space-y-5">
                    {posts.map((post) => (
                        <PostCard key={post.id} post={post} locale={locale} />
                    ))}
                </div>
            )}

            {pagination?.last_page > 1 && (
                <div className="flex justify-center gap-3">
                    <button
                        disabled={currentPage <= 1}
                        onClick={() => setCurrentPage((page) => page - 1)}
                        className="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Previous
                    </button>

                    <button
                        disabled={currentPage >= pagination.last_page}
                        onClick={() => setCurrentPage((page) => page + 1)}
                        className="rounded-2xl bg-slate-900 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Next
                    </button>
                </div>
            )}
        </div>
    );
}

