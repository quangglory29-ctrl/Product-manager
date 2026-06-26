import React, { useCallback, useEffect, useRef, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';
import PostComposer from './PostComposer';
import {PostCard} from './PostCard';
import { Virtuoso } from 'react-virtuoso';

const POSTS_PER_PAGE = 10;
const MAX_POSTS_IN_DOM = 30;

export default function HomePage({locale, t}){
    const [posts, setPosts] = useState([]);
    const [loading, setLoading] = useState(true);
    const [loadingMore, setLoadingMore] = useState(false);
    const [currentPage, setCurrentPage] = useState(1);
    const [pagination, setPagination] = useState(null);
    const observerRef = useRef(null);
    const loadMoreRef = useRef(null);

    const loadPosts = useCallback(async (page = 1, replace = false) => {
        if (page === 1) {
            setLoading(true);
        } else {
            setLoadingMore(true);
        }

        try {
            const response = await apiRequest(`/api/${locale}/posts?page=${page}`);

            const incomingPosts = response.data || [];

            setPosts((currentPosts) => {
                const nextPosts = replace
                    ? incomingPosts
                    : [...currentPosts, ...incomingPosts];

                const uniquePosts = Array.from(
                    new Map(nextPosts.map((post) => [post.id, post])).values()
                );

                return uniquePosts.slice(-MAX_POSTS_IN_DOM);
            });

            setPagination(response.pagination || {});
            setCurrentPage(page);
        } catch (error) {
            if (error.status !== 401) {
                Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
            }
        } finally {
            setLoading(false);
            setLoadingMore(false);
        }
    }, [locale, t]);

    useEffect(() => {
        setPosts([]);
        setPagination(null);
        setCurrentPage(1);
        loadPosts(1, true);
    }, [loadPosts]);

    const hasMorePosts = pagination
        ? currentPage < pagination.last_page
        : false;

    useEffect(() => {
        if (!loadMoreRef.current || loading || loadingMore || !hasMorePosts) {
            return;
        }

        observerRef.current?.disconnect();

        observerRef.current = new IntersectionObserver((entries) => {
            if (entries[0]?.isIntersecting) {
                loadPosts(currentPage + 1);
            }
        }, {
            root: null,
            rootMargin: '300px',
            threshold: 0,
        });

        observerRef.current.observe(loadMoreRef.current);

        return () => {
            observerRef.current?.disconnect();
        };
    }, [currentPage, hasMorePosts, loadPosts, loading, loadingMore]);

    const handleCreated = (post) => {
        setPosts((currentPosts) => [post, ...currentPosts].slice(0, MAX_POSTS_IN_DOM));
    };

    const loadMorePosts = () => {
        if (!loading && !loadingMore && hasMorePosts){
            loadPosts(currentPage + 1);
        }
    }

    return (
        <div className="mx-auto max-w-3xl px-4 py-8">
            <div className="mb-6 rounded-3xl bg-gradient-to-r from-blue-600 to-indigo-600 p-6 text-white shadow-xl shadow-blue-200/50">
                <h1 className="text-3xl font-black tracking-tight">Home</h1>
                <p className="mt-1 text-sm text-blue-100">Share text and images with your friends</p>
            </div>

            <div className="mb-6">
                <PostComposer locale={locale} t={t} onCreated={handleCreated}></PostComposer>
            </div>

            {loading && posts.length === 0 ? (
                <div className="rounded-3xl border border-gray-100 bg-white p-10 text-center text-gray-500 shadow-lg shadow-gray-200/50">
                    {t('common.loading')}
                </div>
            ): posts.length === 0 ? (
                <div className="rounded-3xl border border-dashed border-gray-200 bg-white p-10 text-center text-gray-500 shadow-lg shadow-gray-200/40">
                    No posts yet.
                </div>
            ) : (
                <Virtuoso
                    useWindowScroll
                    data={posts}
                    endReached={loadMorePosts}
                    overscan={200}
                    itemContent={(index, post) => (
                        <div className="pb-5">
                            <PostCard post={post} locale={locale} />
                        </div>
                    )}
                    components={{
                        Footer: () => {
                            if (loadingMore) {
                                return (
                                    <div className="py-4 text-center font-bold text-slate-500">
                                        {t('common.loading')}
                                    </div>
                                );
                            }

                            if (!hasMorePosts) {
                                return (
                                    <div className="py-4 text-center font-bold text-slate-500">
                                        No more posts
                                    </div>
                                );
                            }

                            return null;
                        },
                    }}
                />
            )}

            <div ref={loadMoreRef} className="mt-8 flex justify-center py-6 text-sm font-semibold text-gray-400">
                {loadingMore
                    ? t('common.loading')
                    : hasMorePosts
                        ? 'Scroll to load more posts'
                        : posts.length > 0
                            ? 'No more posts'
                            : null}
            </div>
        </div>
    )
}

