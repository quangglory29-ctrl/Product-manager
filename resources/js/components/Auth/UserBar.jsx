import React from 'react';

export default function UserBar({ user, onLogout, onGoAdminPermissions, onGoProducts }) {
    const isAdmin = user?.roles?.includes('Admin');

    return (
        <div className="mb-5 flex items-center justify-between rounded-xl border border-gray-200 bg-white px-5 py-4 shadow-sm">
            <div className="flex items-center gap-6 text-sm text-gray-700">
                <div>
                    Xin chào,{' '}
                    <strong className="font-semibold text-gray-900">
                        {user?.name}
                    </strong>
                    <span className="ml-2 text-xs text-gray-500">
                        ({user?.roles?.join(', ') || 'No Role'})
                    </span>
                </div>

                <button
                    type="button"
                    onClick={onGoProducts}
                    className="text-gray-600 hover:text-blue-600 font-medium transition-colors"
                >
                    Sản phẩm
                </button>
            </div>

            <div className="flex gap-2">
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
        </div>
    );
}
