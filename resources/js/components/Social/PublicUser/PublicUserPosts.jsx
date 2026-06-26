import React, { useEffect, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest } from '../../../services/api';
import { PostCard } from '../PostCard';
import { Virtuoso } from 'react-virtuoso';

export function PublicUserPosts({ locale, token, t }) {
    const [posts, setPosts] = useState([]);
    const [pagination, setPagination] = useState({});
    const [currentPage, setCurrentPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [hasMore, setHasMore] = useState(true);

    useEffect(() => {
        let alive = true;

        async function loadPosts() {
            setLoading(true);

            try {
                const response = await apiRequest(`/api/${locale}/users/token/${token}/posts?page=${currentPage}`);

                if (alive) {
                    const newPosts = response.data || [];

                    if (currentPage === 1) {
                        setPosts(newPosts);
                    } else {
                        setPosts(prevPosts => [...prevPosts, ...newPosts]);
                    }

                    setPagination(response.pagination || {});

                    setHasMore(currentPage < (response.pagination?.last_page || 1));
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

    const loadMore = () => {
        if (!loading && hasMore) {
            setCurrentPage((page) => page + 1);
        }
    };

    if (loading && posts.length === 0) {
        return <div className="rounded-3xl border border-slate-200 bg-white p-10 text-center text-slate-500 shadow-sm">{t('common.loading')}</div>;
    }

    if (posts.length === 0) {
        return (
            <div className="rounded-3xl border border-dashed border-slate-200 bg-white p-10 text-center text-slate-500 shadow-sm">
                {'Chưa có bài đăng nào.'}
            </div>
        );
    }

    return (
        <Virtuoso
            useWindowScroll
            data={posts}
            endReached={loadMore}
            overscan={200}
            itemContent={(index, post) => (
                <div className="pb-5">
                    <PostCard post={post} locale={locale} />
                </div>
            )}
            components={{
                Footer: () => {
                    if (loading) return <div className="py-4 text-center font-bold text-slate-500">Đang tải thêm...</div>;
                    if (!hasMore) return <div className="py-4 text-center font-bold text-slate-500">Đã hiển thị hết bài viết.</div>;
                    return null;
                }
            }}
        >

        </Virtuoso>
    );
}

