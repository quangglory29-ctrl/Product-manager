import React, { useEffect, useMemo, useState } from 'react';
import { createRoot } from 'react-dom/client';
import Swal from 'sweetalert2';
import '../css/app.css';

import { apiRequest } from './services/api';
import ProductList from './components/ProductList';
import LoginForm from './components/Auth/LoginForm';
import RegisterForm from './components/Auth/RegisterForm';
import ForgotPasswordForm from './components/Auth/ForgotPasswordForm';
import ResetPasswordForm from './components/Auth/ResetPasswordForm';
import UserBar from './components/Auth/UserBar';
import RolePermissionManager from './components/Admin/RolePermissionManager';
import Profile from './components/Profile';
import UserManagement from './components/Admin/UserManagement';
import LanguageSwitcher from './components/Common/LanguageSwitcher';
import { createTranslator } from './i18n';

const GUEST_ROUTES = ['login', 'register', 'forgot-password'];
const PROTECTED_ROUTES = ['products', 'role-permissions', 'profile', 'users'];
const ADMIN_ROUTES = [];
const SUPER_ADMIN_ROUTES = ['role-permissions', 'users'];

const getPathPage = (path) => {
    const parts = path.split('/').filter(Boolean);

    if (!parts.length) {
        return { locale: 'vi', page: 'login' };
    }

    const maybeLocale = parts[0];
    const locale = maybeLocale === 'en' || maybeLocale === 'vi' ? maybeLocale : 'vi';
    const page = parts[1] || 'login';

    return { locale, page };
};

const buildPath = (locale, page) => {
    if (page === 'reset-password') {
        return null;
    }

    return `/${locale}/${page}`;
};

export default function App() {
    const initial = getPathPage(window.location.pathname);
    const [page, setPage] = useState(initial.page);
    const [locale, setLocale] = useState(initial.locale);
    const [user, setUser] = useState(null);
    const [resetToken, setResetToken] = useState('');
    const [resetEmail, setResetEmail] = useState('');
    const [intendedPage, setIntendedPage] = useState(
        PROTECTED_ROUTES.includes(initial.page) ? initial.page : null,
    );

    const t = useMemo(() => createTranslator(locale), [locale]);

    const isAdmin = useMemo(() => user?.is_admin === true, [user]);
    const isSuperAdmin = useMemo(() => user?.is_super_admin === true, [user]);

    const navigateTo = (nextPage, options = {}) => {
        const { replace = false } = options;
        setPage(nextPage);

        const expectedPath = buildPath(locale, nextPage);
        if (expectedPath && window.location.pathname !== expectedPath) {
            const method = replace ? 'replaceState' : 'pushState';
            window.history[method]({ page: nextPage }, '', expectedPath);
        }
    };

    const switchLocale = (nextLocale) => {
        if (nextLocale === locale) {
            return;
        }

        setLocale(nextLocale);

        const nextPath = buildPath(nextLocale, page);
        if (nextPath) {
            window.history.pushState({ page }, '', nextPath);
        }
    };

    const enforceRouteGuard = (requestedPage, authenticatedUser) => {
        if (!authenticatedUser && PROTECTED_ROUTES.includes(requestedPage)) {
            return 'login';
        }

        if (authenticatedUser && GUEST_ROUTES.includes(requestedPage)) {
            return 'products';
        }

        if (authenticatedUser && ADMIN_ROUTES.includes(requestedPage) && !authenticatedUser.is_admin) {
            return 'products';
        }

        if (authenticatedUser && SUPER_ADMIN_ROUTES.includes(requestedPage) && !authenticatedUser.is_super_admin) {
            return 'products';
        }

        return requestedPage;
    };

    const fetchMe = async (currentLocale, requestedPage) => {
        try {
            const response = await apiRequest(`/api/${currentLocale}/auth/me`);
            const currentUser = response.data;
            setUser(currentUser);
            setIntendedPage(null);
            navigateTo(enforceRouteGuard(requestedPage, currentUser), { replace: true });
        } catch (error) {
            setUser(null);

            if (PROTECTED_ROUTES.includes(requestedPage)) {
                setIntendedPage(requestedPage);
            }

            navigateTo(enforceRouteGuard(requestedPage, null), { replace: true });
        }
    };

    useEffect(() => {
        const handleUnauthorized = () => {
            setUser(null);

            const currentPage = getPathPage(window.location.pathname).page;

            if (PROTECTED_ROUTES.includes(currentPage)) {
                setIntendedPage(currentPage);
            }

            navigateTo('login', { replace: true });
        };

        const handlePopState = () => {
            const parsed = getPathPage(window.location.pathname);
            setLocale(parsed.locale);
            setPage(parsed.page);
            fetchMe(parsed.locale, parsed.page);
        };

        window.addEventListener('unauthorized', handleUnauthorized);
        window.addEventListener('popstate', handlePopState);

        const resetMatch = window.location.pathname.match(/^\/reset-password\/([^/]+)$/);
        if (resetMatch) {
            const query = new URLSearchParams(window.location.search);
            setResetToken(resetMatch[1]);
            setResetEmail(query.get('email') || '');
            setPage('reset-password');
        } else {
            const parsed = getPathPage(window.location.pathname);
            setLocale(parsed.locale);
            setPage(parsed.page);
            fetchMe(parsed.locale, parsed.page);
        }

        return () => {
            window.removeEventListener('unauthorized', handleUnauthorized);
            window.removeEventListener('popstate', handlePopState);
        };
    }, []);

    const handleLogout = async () => {
        try {
            const response = await apiRequest(`/api/${locale}/auth/logout`, {
                method: 'POST',
            });

            Swal.fire({
                title: t('common.success'),
                text: response.message,
                icon: 'success',
                timer: 1500,
                showConfirmButton: false,
            });
        } catch (error) {
            // no-op
        }

        localStorage.removeItem('auth_token');
        setUser(null);
        navigateTo('login');
    };

    return (
        <div style={{ padding: '20px', fontFamily: 'Arial, sans-serif' }}>
            {user && (
                <UserBar
                    user={user}
                    locale={locale}
                    currentPage={page}
                    onLocaleChange={switchLocale}
                    onLogout={handleLogout}
                    onGoAdminPermissions={() => navigateTo('role-permissions')}
                    onGoProducts={() => navigateTo('products')}
                    onGoProfile={() => navigateTo('profile')}
                    onGoUserManagement={() => navigateTo('users')}
                    t={t}
                />
            )}

            {!user && (
                <LanguageSwitcher
                    locale={locale}
                    onLocaleChange={switchLocale}
                />
            )}

            {!user && page === 'login' && (
                <LoginForm
                    locale={locale}
                    onLoginSuccess={async () => {
                        await fetchMe(locale, intendedPage || 'products');
                    }}
                    onGoRegister={() => navigateTo('register')}
                    onGoForgotPassword={() => navigateTo('forgot-password')}
                    t={t}
                />
            )}

            {!user && page === 'register' && (
                <RegisterForm
                    locale={locale}
                    onGoLogin={() => navigateTo('login')}
                    t={t}
                />
            )}

            {!user && page === 'forgot-password' && (
                <ForgotPasswordForm
                    locale={locale}
                    onGoLogin={() => navigateTo('login')}
                    onGoResetPassword={(token) => {
                        setResetToken(token || '');
                        setPage('reset-password');
                    }}
                    t={t}
                />
            )}

            {!user && page === 'reset-password' && (
                <ResetPasswordForm
                    locale={locale}
                    token={resetToken}
                    email={resetEmail}
                    onGoLogin={() => navigateTo('login')}
                    t={t}
                />
            )}

            {user && page === 'products' && <ProductList locale={locale} user={user} t={t} />}

            {user && isSuperAdmin && page === 'role-permissions' && (
                <RolePermissionManager
                    locale={locale}
                    onBack={() => navigateTo('products')}
                    onPermissionsUpdated={() => fetchMe(locale, 'role-permissions')}
                    t={t}
                />
            )}

            {user && page === 'profile' && (
                <Profile
                    locale={locale}
                    onProfileUpdated={(updatedUser) => setUser(updatedUser)}
                    t={t}
                />
            )}

            {user && isSuperAdmin && page === 'users' && (
                <UserManagement locale={locale} t={t} />
            )}
        </div>
    );
}

const rootElement = document.getElementById('root');

if (rootElement) {
    if (!window.__APP_ROOT__) {
        window.__APP_ROOT__ = createRoot(rootElement);
    }

    window.__APP_ROOT__.render(<App />);
}
