import React, { useEffect, useState, useRef } from 'react';
import { createPortal } from 'react-dom';
import { Link } from 'react-router-dom';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';
import MessageList from './MessageList';
import MessageComposer from './MessageComposer';
import { createEcho } from '../../services/echo';

export default function ChatPopup({ locale, t, friend, conversation, currentUser, incomingMessage, onClose }) {
    const [messages, setMessages] = useState([]);
    const [loading, setLoading] = useState(true);

    const [typingUser, setTypingUser] = useState(null);
    const channelRef = useRef(null);
    const typingTimeoutRef = useRef(null);

    const mergeMessages = (currentMessages, nextMessages) => {
        const map = new Map(currentMessages.map((message) => [message.id, message]));

        nextMessages.forEach((message) => {
            map.set(message.id, message);
        });

        return Array.from(map.values()).sort((left, right) => left.id - right.id);
    };

    const loadMessages = async ({ silent = false } = {}) => {
        if (!silent) {
            setLoading(true);
        }

        try {
            const response = await apiRequest(`/api/${locale}/conversations/${conversation.id}/messages`);
            setMessages((current) => mergeMessages(current, response.data || []));
        } catch (error) {
            if (!silent) {
                Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
            }
        } finally {
            if (!silent) {
                setLoading(false);
            }
        }
    };

    useEffect(() => {
        loadMessages();
    }, [conversation.id]);

    useEffect(() => {
        if (!conversation?.id) return;

        const timer = setInterval(() => {
            loadMessages({ silent: true });
        }, 2000);

        return () => clearInterval(timer);
    }, [conversation?.id]);

    useEffect(() => {
        if (!conversation?.id) return;

        const echo = createEcho();
        const channel = echo.private(`conversation.${conversation.id}`);

        channelRef.current = channel;

        channel.listen('.message.sent', (event) => {
            setMessages((current) => {
                if (current.some((message) => message.id === event.message.id)) {
                    return current;
                }

                return [...current, event.message];
            });
        });

        channel.listenForWhisper('typing', (event) => {
            setTypingUser(event.name);

            if (typingTimeoutRef.current) {
                clearTimeout(typingTimeoutRef.current);
            }

            typingTimeoutRef.current = setTimeout(() => {
                setTypingUser(null);
            }, 2000);
        });

        return () => {
            echo.leave(`conversation.${conversation.id}`);
            echo.disconnect();
        };
    }, [conversation?.id]);

    useEffect(() => {
        if (!incomingMessage || incomingMessage.conversation_id !== conversation?.id) return;

        setMessages((current) => {
            if (current.some((message) => message.id === incomingMessage.id)) {
                return current;
            }

            return [...current, incomingMessage];
        });
    }, [incomingMessage, conversation?.id]);

    const handleSent = (message) => {
        setMessages((current) => {
            if (current.some((currentMessage) => currentMessage.id === message.id)) {
                return current;
            }

            return [...current, message];
        });
    };

    const handleTyping = () => {
        if (channelRef.current) {
            channelRef.current.whisper('typing', {
                name: currentUser.name,
            });
        }
    }

    return createPortal(
        <div className="fixed bottom-4 right-4 z-[9999] flex h-[420px] max-h-[70vh] w-[360px] max-w-[calc(100vw-32px)] flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
            <div className="flex items-center justify-between border-b border-gray-100 bg-white px-4 py-3">
                <div className="flex items-center gap-3">
                    <Link to={`/${locale}/user/${friend.public_token}`} className="rounded-full focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        {friend.avatar_url ? (
                            <img src={friend.avatar_url} alt={friend.name} className="h-9 w-9 rounded-full object-cover" />
                        ) : (
                            <div className="flex h-9 w-9 items-center justify-center rounded-full bg-blue-100 font-black text-blue-700">
                                {(friend.name || 'U').charAt(0).toUpperCase()}
                            </div>
                        )}
                    </Link>

                    <Link to={`/${locale}/user/${friend.public_token}`} className="font-black text-gray-900 hover:text-blue-600">
                        {friend.name}
                    </Link>
                </div>

                <button type="button" onClick={onClose} className="rounded-lg px-2 py-1 text-gray-500 hover:bg-gray-100">
                    {'x'}
                </button>
            </div>

            {loading ? (
                <div className="flex flex-1 items-center justify-center text-gray-500">{t('common.loading')}</div>
            ) : (
                <MessageList messages={messages} currentUser={currentUser} friend={friend} locale={locale} />
            )}

            {typingUser && (
                <div className="flex items-center px-4 py-2 text-xs text-gray-500 rounded-full bg-gray-100/50 backdrop-blur-sm shadow-sm max-w-fit">
                    <span className="font-semibold text-gray-700">{typingUser}</span>
                    <span className="ml-1">đang nhập...</span>
                </div>
            )}

            <MessageComposer
                locale={locale}
                t={t}
                friend={friend}
                onSent={handleSent}
                onTyping={handleTyping}
            />
        </div>,
        document.body
    );
}

