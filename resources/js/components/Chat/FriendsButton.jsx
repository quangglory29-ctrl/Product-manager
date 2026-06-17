import React, { useEffect, useRef, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';
import { createEcho } from '../../services/echo';
import FriendsPopover from './FriendsPopover';
import ChatPopup from './ChatPopup';

export default function FriendsButton({ locale, t, currentUser }) {
    const [friends, setFriends] = useState([]);
    const [open, setOpen] = useState(false);
    const [activeFriend, setActiveFriend] = useState(null);
    const [conversation, setConversation] = useState(null);
    const [incomingMessage, setIncomingMessage] = useState(null);
    const [unreadFriendTokens, setUnreadFriendTokens] = useState([]);
    const activeConversationIdRef = useRef(null);

    useEffect(() => {
        activeConversationIdRef.current = conversation?.id || null;
    }, [conversation?.id]);

    const loadFriends = async () => {
        try {
            const response = await apiRequest(`/api/${locale}/chat/friends`);
            setFriends(response.data || []);
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    const loadUnread = async () => {
        try {
            const response = await apiRequest(`/api/${locale}/chat/unread`);
            setUnreadFriendTokens(response.data || []);
        } catch (error) {
            // ignore
        }
    };

    useEffect(() => {
        loadFriends();
        loadUnread();

        const timer = setInterval(loadUnread, 5000);

        return () => clearInterval(timer);
    }, [locale]);

    useEffect(() => {
        if (!currentUser?.id) return;

        const echo = createEcho();
        const channel = echo.private(`user.${currentUser.id}`);

        channel.listen('.message.sent', (event) => {
            if (event.message) {
                setIncomingMessage(event.message);
            }

            if (!event.sender_public_token) return;

            if (event.message?.conversation_id === activeConversationIdRef.current) {
                return;
            }

            setUnreadFriendTokens((tokens) => {
                if (tokens.includes(event.sender_public_token)) {
                    return tokens;
                }

                return [...tokens, event.sender_public_token];
            });
        });

        return () => {
            echo.leave(`user.${currentUser.id}`);
            echo.disconnect();
        };
    }, [currentUser?.id]);

    const openChat = async (friend) => {
        try {
            setActiveFriend(friend);
            setOpen(false);

            const response = await apiRequest(`/api/${locale}/conversations/${friend.public_token}`);

            setConversation(response.data);
            setUnreadFriendTokens((tokens) => tokens.filter((token) => token !== friend.public_token));
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        }
    };

    const unreadCount = unreadFriendTokens.length;

    return (
        <>
            <div className="relative">
                <button
                    type="button"
                    onClick={() => setOpen((value) => !value)}
                    className="relative rounded-xl border border-gray-200 bg-white px-4 py-2 font-bold text-gray-700 hover:border-blue-400"
                >
                    {'B\u1ea1n b\u00e8'}

                    {unreadCount > 0 && (
                        <span className="absolute -right-2 -top-2 flex h-6 min-w-6 items-center justify-center rounded-full bg-red-600 px-1 text-xs font-black leading-none text-white">
                            {unreadCount}
                        </span>
                    )}
                </button>

                {open && (
                    <FriendsPopover
                        friends={friends}
                        onSelectFriend={openChat}
                        unreadFriendTokens={unreadFriendTokens}
                    />
                )}
            </div>

            {activeFriend && conversation && (
                <ChatPopup
                    locale={locale}
                    t={t}
                    friend={activeFriend}
                    conversation={conversation}
                    currentUser={currentUser}
                    incomingMessage={incomingMessage}
                    onClose={() => {
                        setActiveFriend(null);
                        setConversation(null);
                    }}
                />
            )}
        </>
    );
}
