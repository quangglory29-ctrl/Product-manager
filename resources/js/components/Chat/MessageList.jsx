import React, { useEffect, useRef } from 'react';
import { Link } from 'react-router-dom';

export default function MessageList({ messages, currentUser, friend, locale }) {
    const bottomRef = useRef(null);

    useEffect(() => {
        bottomRef.current?.scrollIntoView({ behavior: 'smooth' });
    }, [messages]);

    return (
        <div className="flex-1 space-y-3 overflow-y-auto bg-gray-50 px-4 py-3">
            {messages.map((message) => {
                const isMine = message.sender_id === currentUser?.id;

                return (
                    <div key={message.id} className={`flex ${isMine ? 'justify-end' : 'justify-start'}`}>
                        {!isMine && (
                            <Link to={`/${locale}/user/${friend.public_token}`} className="mr-2 h-8 w-8 shrink-0 rounded-full focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                                {friend.avatar_url ? (
                                    <img src={friend.avatar_url} alt={friend.name} className="h-8 w-8 rounded-full object-cover" />
                                ) : (
                                    <div className="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-xs font-black text-blue-700">
                                        {(friend.name || 'U').charAt(0).toUpperCase()}
                                    </div>
                                )}
                            </Link>
                        )}

                        <div className={`max-w-[75%] rounded-2xl px-3 py-2 text-sm ${isMine ? 'bg-blue-600 text-white' : 'bg-white text-gray-800'}`}>
                            {message.body && <div>{message.body}</div>}
                            {message.image_url && (
                                <img src={message.image_url} alt={'H\u00ecnh \u1ea3nh tin nh\u1eafn'} className="mt-1 max-h-48 rounded-xl object-cover" />
                            )}
                        </div>
                    </div>
                );
            })}

            <div ref={bottomRef} />
        </div>
    );
}
