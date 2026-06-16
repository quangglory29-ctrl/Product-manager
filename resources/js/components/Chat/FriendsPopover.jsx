import React from 'react';

export default function FriendsPopover({ friends, onSelectFriend, unreadFriendTokens = [] }) {
    return (
        <div className="absolute right-0 top-full z-50 mt-2 w-72 rounded-2xl border border-gray-100 bg-white p-3 shadow-xl shadow-gray-200/70">
            <h3 className="mb-3 px-2 text-sm font-black text-gray-900">{'B\u1ea1n b\u00e8'}</h3>

            {friends.length === 0 ? (
                <div className="px-2 py-4 text-sm text-gray-500">{'Ch\u01b0a c\u00f3 b\u1ea1n b\u00e8.'}</div>
            ) : (
                <div className="max-h-80 overflow-y-auto">
                    {friends.map((friend) => {
                        const hasUnread = unreadFriendTokens.includes(friend.public_token);

                        return (
                            <button
                                key={friend.public_token}
                                type="button"
                                onClick={() => onSelectFriend(friend)}
                                className={`flex w-full items-center gap-3 rounded-xl px-2 py-2 text-left ${hasUnread ? 'bg-blue-50 ring-1 ring-blue-200' : 'hover:bg-gray-50'}`}
                            >
                                {friend.avatar_url ? (
                                    <img src={friend.avatar_url} alt={friend.name} className="h-10 w-10 rounded-full object-cover" />
                                ) : (
                                    <div className="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 font-black text-blue-700">
                                        {(friend.name || 'U').charAt(0).toUpperCase()}
                                    </div>
                                )}

                                <div className="min-w-0 flex-1 truncate font-bold text-gray-800">{friend.name}</div>

                                {hasUnread && <span className="h-2.5 w-2.5 rounded-full bg-red-600" />}
                            </button>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
