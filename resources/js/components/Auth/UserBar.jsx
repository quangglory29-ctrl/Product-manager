import React from 'react';

export default function UserBar({
    user,
    locale,
    currentPage,
    onLocaleChange,
    onLogout,
    onGoAdminPermissions,
    onGoProducts,
    onGoProfile,
    onGoUserManagement,
<<<<<<< Updated upstream
=======
    onGoCart,
    onGoOrders,
    cartCount = 0,
    onGoHome,
    friendsButton,
>>>>>>> Stashed changes
    t,
}) {
    const isAdmin = user?.is_admin === true;
    const isSuperAdmin = user?.is_super_admin === true;
    const getNavButtonClass = (targetPage) =>
        `relative text-sm font-semibold transition-colors ${
            currentPage === targetPage
                ? 'text-blue-600 after:absolute after:left-0 after:-bottom-2 after:h-0.5 after:w-full after:rounded-full after:bg-blue-600'
                : 'text-gray-600 hover:text-blue-600'
        }`;

    return (
        <div className="mb-8 flex items-center justify-between border border-gray-100 bg-white/80 backdrop-blur-md px-6 py-4 shadow-xl shadow-gray-200/50">
            <div className="flex items-center gap-8">
                <div className="flex items-center gap-3">
                    <div className="w-10 h-10 rounded-full bg-blue-600 flex items-center justify-center text-white font-bold text-sm shadow-lg shadow-blue-200 overflow-hidden">
                        {user?.avatar_url ? (
                            <img src={user.avatar_url} alt="Avatar" className="w-full h-full object-cover" />
                        ) : (
                            user?.name?.[0] || 'U'
                        )}
                    </div>
                    <div className="hidden sm:block">
                        <div className="text-sm font-bold text-gray-800 leading-tight">{user?.name}</div>
                        <div className="text-[10px] text-blue-600 font-bold uppercase tracking-wider">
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
                    {isSuperAdmin && (
                        <div className="flex items-center gap-6 border-l border-gray-100 pl-6">
                            {isSuperAdmin && (
                                <>
                                    <button onClick={onGoUserManagement} className={getNavButtonClass('users')}>
                                        {t('nav.users')}
                                    </button>
                                    <button onClick={onGoAdminPermissions} className={getNavButtonClass('role-permissions')}>
                                        {t('nav.permissions')}
                                    </button>
                                </>
                            )}
                        </div>
                    )}
                </nav>
            </div>

            <div className="flex items-center gap-3">
<<<<<<< Updated upstream
=======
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

>>>>>>> Stashed changes
                <select
                    value={locale}
                    onChange={(event) => onLocaleChange?.(event.target.value)}
                    className="px-3 py-2 rounded-lg border border-gray-200 text-sm font-semibold text-gray-700 bg-white focus:border-blue-500 focus:outline-none"
                    aria-label="Language switch"
                >
                    <option value="vi">Tiếng Việt</option>
                    <option value="en">English</option>
                </select>

                <button
                    onClick={onLogout}
                    className="px-5 py-2 rounded-xl bg-red-50 text-red-600 text-sm font-bold hover:bg-red-600 hover:text-white hover:shadow-lg hover:shadow-red-200 transition-all duration-300"
                >
                    {t('nav.logout')}
                </button>
            </div>
        </div>
    );
}
