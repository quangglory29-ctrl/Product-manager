import React, { useEffect, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';
import PostComposer from './PostComposer';
import {PostCard} from './PostCard';

export default function HomePage({locale, t}){
    const [posts, setPosts] = useState([]);
    const [loading, setLoading] = useState(true);
    const [currentPage, setCurrentPage] = useState(1);
    const [pagination, setPagination] = useState(null);

    const loadPosts = async (page = 1) => {
        setLoading(true);

        try{
            const response = await apiRequest(`/api/${locale}/posts?page=${page}`);

            setPosts(response.data || [])
            setPagination(response.pagination || {})
        } catch (error) {
            if (error.status !== 401){
                Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
            }
        } finally {
            setLoading(false)
        }
    }

    useEffect(() => {
        loadPosts(currentPage);
    }, [locale, currentPage]);

    const handleCreated = (post) => {
        setPosts((currentPosts) => [post, ...currentPosts]);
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
                <div className="space-y-5">
                    {posts.map((post) => (
                        <PostCard key={post.id} post={post} locale={locale}></PostCard>
                    ))}
                </div>
            )}

            {pagination?.last_page > 1 && (
                <div className="mt-8 flex justify-center gap-3">
                    <button 
                        disabled={currentPage <= 1}
                        onClick={() => setCurrentPage((page) => page - 1)}
                        className="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-bold text-gray-700 shadow-sm hover:border-blue-300 hover:text-blue-600 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Previous
                    </button>

                    <button
                        disabled={currentPage >= pagination?.last_page}
                        onClick={() => setCurrentPage((page) => page + 1)}
                        className="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-bold text-gray-700 shadow-sm hover:border-blue-300 hover:text-blue-600 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Next
                    </button>
                </div>
            )}
        </div>
    )
}

