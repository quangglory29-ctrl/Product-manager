import React, { useEffect, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';
import FriendsPopover from './FriendsPopover';
import ChatPopup from './ChatPopup';

export default function FriendsButton({ locale, t, currentUser }) {
    const [friends, setFriends] = useState([]);
    const [open, setOpen] = useState(false);
    const [activeFriend, setActiveFriend] = useState(null);
    const [conversation, setConversation] = useState(null);
    const [unreadFriendTokens, setUnreadFriendTokens] = useState([]);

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

    return (
        <>
            <div className="relative">
                <button
                    type="button"
                    onClick={() => setOpen((value) => !value)}
                    className="rounded-xl border border-gray-200 bg-white px-4 py-2 font-bold text-gray-700 hover:border-blue-400"
                >
                    Bạn bè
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
                    onClose={() => {
                        setActiveFriend(null);
                        setConversation(null);
                    }}
                />
            )}
        </>
    );
}