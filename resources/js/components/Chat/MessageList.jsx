import React, { useEffect, useRef } from 'react';

export default function MessageList({ messages, currentUser, friend }) {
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
                            friend.avatar_url ? (
                                <img src={friend.avatar_url} alt={friend.name} className="mr-2 h-8 w-8 rounded-full object-cover" />
                            ) : (
                                <div className="mr-2 flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-xs font-black text-blue-700">
                                    {(friend.name || 'U').charAt(0).toUpperCase()}
                                </div>
                            )
                        )}

                        <div className={`max-w-[75%] rounded-2xl px-3 py-2 text-sm ${isMine ? 'bg-blue-600 text-white' : 'bg-white text-gray-800'}`}>
                            {message.body && <div>{message.body}</div>}
                            {message.image_url && (
                                <img src={message.image_url} alt="Message" className="mt-1 max-h-48 rounded-xl object-cover" />
                            )}
                        </div>
                    </div>
                );
            })}

            <div ref={bottomRef} />
        </div>
    );
}