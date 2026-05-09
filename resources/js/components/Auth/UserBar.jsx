import React from 'react';

export default function UserBar({ user, onLogout, onGoAdminPermissions }) {
    const isAdmin = user?.roles?.includes('Admin');

    return (
        <div className="mb-5 flex items-center justify-between rounded-xl border border-gray-200 bg-white px-5 py-4 shadow-sm">
            <div className="text-sm text-gray-700">
                Xin chào,{' '}
                <strong className="font-semibold text-gray-900">
                    {user?.name}
                </strong>
            </div>

            {isAdmin && (
                <button
                    type="button"
                    onClick={onGoAdminPermissions}
                    className="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-100"
                >
                    Manage Permissions
                </button>
            )}
            <button
                onClick={onLogout}
                className="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-700"
            >
                Logout
            </button>
        </div>
    );
}
