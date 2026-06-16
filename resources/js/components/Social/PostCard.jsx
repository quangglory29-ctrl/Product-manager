import React from "react";

function formatDate(isoString){
    if (! isoString){
        return '';
    }

    const date = new Date(isoString);

    if (Number.isNaN(date.getTime())){
        return '';
    }

    return new Intl.DateTimeFormat('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: '2-digit',
    }).format(date);
}

export function PostCard({post}){
    const user = post.user || {}

    return(
        <article className="overflow-hidden rounded-3xl border border-gray-100 bg-white p-5 shadow-lg shadow-gray-200/50 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-gray-200/70">
            <div className="mb-4 flex items-center gap-3">
                {user.avatar_url ? (
                    <img src={user.avatar_url} alt={user.name} className="h-12 w-12 rounded-full object-cover ring-2 ring-white shadow" ></img>
                ) : (
                    <div className="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-blue-500 to-indigo-500 font-black text-white shadow">
                        {(user.name || 'U').charAt(0).toUpperCase()}
                    </div>
                )}
                <div>
                    <div className="font-black text-gray-900">{user.name || 'Unknow user'}</div>
                    <div className="text-xs font-medium text-gray-400">{formatDate(post.created_at)}</div>
                </div>
            </div>

            {post.content && (
                <div className="prose mb-4 max-w-none text-gray-700" dangerouslySetInnerHTML={{ __html: post.content }} />
            )}

            {post.image_url && (
                <img src = {post.image_url} className="w-full rounded-2xl object-cover shadow-sm" ></img>
            )}
        </article>
    )
    
}
