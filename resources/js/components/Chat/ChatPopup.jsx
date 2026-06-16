import React, { useEffect, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';
import MessageList from './MessageList';
import MessageComposer from './MessageComposer';
import { createEcho } from '../../services/echo';

export default function ChatPopup({ locale, t, friend, conversation, currentUser, onClose }) {
    const [messages, setMessages] = useState([]);
    const [loading, setLoading] = useState(true);

    const loadMessages = async () => {
        setLoading(true);

        try {
            const response = await apiRequest(`/api/${locale}/conversations/${conversation.id}/messages`);
            setMessages(response.data || []);
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        loadMessages();
    }, [conversation.id]);

    useEffect(() => {
        if (!conversation?.id) return;

        const echo = createEcho();
        const channel = echo.private(`conversation.${conversation.id}`);

        channel.listen('.message.sent', (event) => {
            setMessages((current) => {
                if (current.some((message) => message.id === event.message.id)) {
                    return current;
                }

                return [...current, event.message];
            });
        });

        return () => {
            echo.leave(`conversation.${conversation.id}`);
            echo.disconnect();
        };
    }, [conversation?.id]);

    const handleSent = (message) => {
        setMessages((current) => [...current, message]);
    };

    return (
        <div className="fixed bottom-4 right-4 z-50 flex h-[520px] w-96 flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
            <div className="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                <div className="flex items-center gap-3">
                    {friend.avatar_url ? (
                        <img src={friend.avatar_url} alt={friend.name} className="h-9 w-9 rounded-full object-cover" />
                    ) : (
                        <div className="flex h-9 w-9 items-center justify-center rounded-full bg-blue-100 font-black text-blue-700">
                            {(friend.name || 'U').charAt(0).toUpperCase()}
                        </div>
                    )}

                    <div className="font-black text-gray-900">{friend.name}</div>
                </div>

                <button onClick={onClose} className="rounded-lg px-2 py-1 text-gray-500 hover:bg-gray-100">
                    ✕
                </button>
            </div>

            {loading ? (
                <div className="flex flex-1 items-center justify-center text-gray-500">{t('common.loading')}</div>
            ) : (
                <MessageList messages={messages} currentUser={currentUser} friend={friend} />
            )}

            <MessageComposer
                locale={locale}
                t={t}
                friend={friend}
                onSent={handleSent}
            />
        </div>
    );
}