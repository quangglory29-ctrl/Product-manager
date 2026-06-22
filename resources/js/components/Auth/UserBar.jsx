import React from 'react';

function CartIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5 text-gray-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
            <circle cx="9" cy="20" r="1" />
            <circle cx="17" cy="20" r="1" />
            <path d="M3 4h2l2.68 11.39a1 1 0 0 0 .98.81h8.72a1 1 0 0 0 .98-.8L21 7H7" />
        </svg>
    );
}

export default function UserBar({
    user,
    locale,
    currentPage,
    onLocaleChange,
    onLogout,
    onGoAdminPermissions,
    onGoProducts,
    onGoProfile,
    onGoFriendRequests,
    onGoUserManagement,
    onGoCart,
    onGoOrders,
    cartCount = 0,
    onGoHome,
    friendsButton,
    t,
}) {
    const isSuperAdmin = user?.is_super_admin === true;
    const navOrdersLabel = t('nav.orders') === 'nav.orders' ? 'Order history' : t('nav.orders');

    const getNavButtonClass = (targetPage) =>
        `relative text-sm font-semibold transition-colors ${currentPage === targetPage
            ? 'text-blue-600 after:absolute after:left-0 after:-bottom-2 after:h-0.5 after:w-full after:rounded-full after:bg-blue-600'
            : 'text-gray-600 hover:text-blue-600'
        }`;

    return (
        <div className="mb-8 flex items-center justify-between border border-gray-100 bg-white/80 px-6 py-4 shadow-xl shadow-gray-200/50 backdrop-blur-md">
            <div className="flex items-center gap-8">
                <div className="flex items-center gap-3">
                    <div className="h-10 w-10 overflow-hidden rounded-full bg-blue-600 text-sm font-bold text-white shadow-lg shadow-blue-200">
                        {user?.avatar_url ? (
                            <img src={user.avatar_url} alt="Avatar" className="h-full w-full object-cover" />
                        ) : (
                            <div className="flex h-full w-full items-center justify-center">{user?.name?.[0] || 'U'}</div>
                        )}
                    </div>
                    <div className="hidden sm:block">
                        <div className="text-sm font-bold leading-tight text-gray-800">{user?.name}</div>
                        <div className="text-[10px] font-bold uppercase tracking-wider text-blue-600">
                            {user?.roles && user.roles.length > 0 ? user.roles.join(', ') : t('users.notAssigned')}
                        </div>
                    </div>
                </div>

                <nav className="flex items-center gap-6">
                    <button onClick={onGoProducts} className={getNavButtonClass('products')}>
                        {t('nav.products')}
                    </button>
                    <button onClick={onGoProfile} className={getNavButtonClass('profile')}>
                        {t('nav.profile')}
                    </button>
                    <button onClick={onGoFriendRequests} className={getNavButtonClass('friend-requests')}>
                        {'L\u1eddi m\u1eddi k\u1ebft b\u1ea1n'}
                    </button>
                    {isSuperAdmin && (
                        <div className="flex items-center gap-6 border-l border-gray-100 pl-6">
                            <button onClick={onGoUserManagement} className={getNavButtonClass('users')}>
                                {t('nav.users')}
                            </button>
                            <button onClick={onGoAdminPermissions} className={getNavButtonClass('role-permissions')}>
                                {t('nav.permissions')}
                            </button>
                        </div>
                    )}
                </nav>
            </div>

            <div className="flex items-center gap-3">
                {friendsButton}
                <button
                    onClick={onGoCart}
                    className="relative rounded-xl border border-gray-200 bg-white px-4 py-2 hover:border-blue-400"
                    title="Cart"
                >
                    <CartIcon />
                    <span className="absolute -right-2 -top-2 min-w-5 rounded-full bg-red-600 px-1 text-center text-xs font-bold text-white">
                        {cartCount}
                    </span>
                </button>

                <button onClick={onGoHome} className={getNavButtonClass('home')}>
                    Home
                </button>

                <select
                    value={locale}
                    onChange={(event) => onLocaleChange?.(event.target.value)}
                    className="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-semibold text-gray-700 focus:border-blue-500 focus:outline-none"
                    aria-label="Language switch"
                >
                    <option value="vi">Vietnamese</option>
                    <option value="en">English</option>
                </select>

                <button
                    onClick={onLogout}
                    className="rounded-xl bg-red-50 px-5 py-2 text-sm font-bold text-red-600 transition-all duration-300 hover:bg-red-600 hover:text-white hover:shadow-lg hover:shadow-red-200"
                >
                    {t('nav.logout')}
                </button>
            </div>
        </div>
    );
}



