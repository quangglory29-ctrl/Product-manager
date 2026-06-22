import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Navigate, Route, Routes, useLocation, useNavigate, useParams } from 'react-router-dom';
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
import ProductDetail from './components/Shop/ProductDetail';
import CartPage from './components/Shop/CartPage';
import CheckoutPage from './components/Shop/CheckoutPage';
import OrderHistoryPage from './components/Shop/OrderHistoryPage';
import PaymentResultPage from './components/Shop/PaymentResultPage';
import { createTranslator } from './i18n';
import { DEFAULT_LOCALE, getLocalizedPath, getPageFromPathname, isSupportedLocale } from './router/paths';
import { GuestOnlyRoute, ProtectedRoute, SuperAdminRoute } from './router/RouteGuards';
import ReceiptPage from './components/Shop/ReceiptPage';
import HomePage from './components/Social/HomePage';
import { PublicUserPage } from './components/Social/PublicUser/PublicUserPage';
import FriendRequestsPage from './components/Social/FriendRequestsPage';
import FriendsButton from './components/Chat/FriendsButton';

function LocalizedApp() {
    const { locale: routeLocale } = useParams();
    const navigate = useNavigate();
    const location = useLocation();
    const locale = isSupportedLocale(routeLocale) ? routeLocale : DEFAULT_LOCALE;
    const invalidLocale = !isSupportedLocale(routeLocale);

    const [user, setUser] = useState(null);
    const [authResolved, setAuthResolved] = useState(false);
    const [cartCount, setCartCount] = useState(0);
    const t = useMemo(() => createTranslator(locale), [locale]);

    const currentPage = useMemo(() => getPageFromPathname(location.pathname), [location.pathname]);

    const fetchCartSummary = useCallback(async () => {
        try {
            const response = await apiRequest(`/api/${locale}/cart`);
            setCartCount(response.count || 0);
            return response;
        } catch (error) {
            if (error.status !== 401) {
                setCartCount(0);
            }
            return null;
        }
    }, [locale]);



    const fetchMe = useCallback(async () => {
        try {
            const response = await apiRequest(`/api/${locale}/auth/me`);
            setUser(response.data);
            await fetchCartSummary();
        } catch (error) {
            setUser(null);
            setCartCount(0);
        } finally {
            setAuthResolved(true);
        }
    }, [locale, fetchCartSummary]);

    useEffect(() => {
        setAuthResolved(false);
        fetchMe();
    }, [fetchMe]);

    useEffect(() => {
        const handleUnauthorized = () => {
            setUser(null);
            setCartCount(0);
            setAuthResolved(true);
            navigate(getLocalizedPath(locale, 'login'), {
                replace: true,
                state: { from: location },
            });
        };

        window.addEventListener('unauthorized', handleUnauthorized);

        return () => {
            window.removeEventListener('unauthorized', handleUnauthorized);
        };
    }, [locale, location, navigate]);

    const refreshCart = useCallback((payload) => {
        if (payload && typeof payload.count === 'number') {
            setCartCount(payload.count);
            return;
        }

        fetchCartSummary();
    }, [fetchCartSummary]);

    const switchLocale = (nextLocale) => {
        if (!isSupportedLocale(nextLocale) || nextLocale === locale) {
            return;
        }

        const targetPage = currentPage === 'product-detail' ? 'product-management' : currentPage;
        navigate(getLocalizedPath(nextLocale, targetPage));
    };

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
        setCartCount(0);
        navigate(getLocalizedPath(locale, 'login'));
    };

    const handleLoginSuccess = async () => {
        await fetchMe();

        const redirectPath = location.state?.from?.pathname;
        navigate(redirectPath || getLocalizedPath(locale, 'home'), { replace: true });
    };

    if (invalidLocale) {
        return <Navigate to={getLocalizedPath(DEFAULT_LOCALE, 'login')} replace />;
    }

    return (
        <div style={{ padding: '20px', fontFamily: 'Arial, sans-serif' }}>
            {user && (
                <UserBar
                    user={user}
                    locale={locale}
                    currentPage={currentPage}
                    cartCount={cartCount}
                    onLocaleChange={switchLocale}
                    onLogout={handleLogout}
                    onGoAdminPermissions={() => navigate(getLocalizedPath(locale, 'role-permissions'))}
                    onGoProducts={() => navigate(getLocalizedPath(locale, 'product-management'))}
                    onGoProfile={() => navigate(getLocalizedPath(locale, 'profile'))}
                    onGoFriendRequests={() => navigate(getLocalizedPath(locale, 'friend-requests'))}
                    onGoUserManagement={() => navigate(getLocalizedPath(locale, 'users'))}
                    onGoCart={() => navigate(getLocalizedPath(locale, 'cart'))}
                    onGoOrders={() => navigate(getLocalizedPath(locale, 'orders'))}
                    onGoHome={() => navigate(`/${locale}/home`)}
                    friendsButton={<FriendsButton locale={locale} t={t} currentUser={user} />}
                    t={t}
                />
            )}

            {!user && <LanguageSwitcher locale={locale} onLocaleChange={switchLocale} />}

            <Routes>
                <Route path="login" element={<GuestOnlyRoute authResolved={authResolved} user={user} locale={locale}><LoginForm locale={locale} onLoginSuccess={handleLoginSuccess} onGoRegister={() => navigate(getLocalizedPath(locale, 'register'))} onGoForgotPassword={() => navigate(getLocalizedPath(locale, 'forgot-password'))} t={t} /></GuestOnlyRoute>} />
                <Route path="register" element={<GuestOnlyRoute authResolved={authResolved} user={user} locale={locale}><RegisterForm locale={locale} onGoLogin={() => navigate(getLocalizedPath(locale, 'login'))} t={t} /></GuestOnlyRoute>} />
                <Route path="forgot-password" element={<GuestOnlyRoute authResolved={authResolved} user={user} locale={locale}><ForgotPasswordForm locale={locale} onGoLogin={() => navigate(getLocalizedPath(locale, 'login'))} t={t} /></GuestOnlyRoute>} />

                <Route
                    path="home"
                    element={
                        <ProtectedRoute
                            authResolved={authResolved}
                            user={user}
                            locale={locale}
                        >
                            <HomePage locale={locale} t={t} />
                        </ProtectedRoute>
                    }
                />

                <Route
                    path="product-management"
                    element={
                        <ProtectedRoute authResolved={authResolved} user={user} locale={locale}>
                            <ProductList locale={locale} user={user} t={t} onCartChanged={refreshCart} />
                        </ProtectedRoute>
                    }
                />
                <Route path="product-management/:id" element={<ProtectedRoute authResolved={authResolved} user={user} locale={locale}><ProductDetail locale={locale} t={t} onCartChanged={refreshCart} /></ProtectedRoute>} />
                <Route path="cart" element={<ProtectedRoute authResolved={authResolved} user={user} locale={locale}><CartPage locale={locale} t={t} onCartChanged={refreshCart} /></ProtectedRoute>} />
                <Route path="checkout" element={<ProtectedRoute authResolved={authResolved} user={user} locale={locale}><CheckoutPage locale={locale} user={user} t={t} onCartChanged={refreshCart} /></ProtectedRoute>} />
                <Route path="orders" element={<ProtectedRoute authResolved={authResolved} user={user} locale={locale}><OrderHistoryPage locale={locale} t={t} /></ProtectedRoute>} />
                <Route path="payment-result" element={<ProtectedRoute authResolved={authResolved} user={user} locale={locale}><PaymentResultPage locale={locale} t={t} /></ProtectedRoute>} />
                <Route
                    path="receipt/:orderNumber"
                    element={
                        <ProtectedRoute authResolved={authResolved} user={user} locale={locale}>
                            <ReceiptPage locale={locale} t={t} />
                        </ProtectedRoute>
                    }
                />

                <Route path="profile" element={<ProtectedRoute authResolved={authResolved} user={user} locale={locale}><Profile locale={locale} onProfileUpdated={(updatedUser) => setUser(updatedUser)} t={t} /></ProtectedRoute>} />
                <Route path="users" element={<SuperAdminRoute authResolved={authResolved} user={user} locale={locale}><UserManagement locale={locale} t={t} /></SuperAdminRoute>} />
                <Route path="role-permissions" element={<SuperAdminRoute authResolved={authResolved} user={user} locale={locale}><RolePermissionManager locale={locale} onBack={() => navigate(getLocalizedPath(locale, 'product-management'))} onPermissionsUpdated={fetchMe} t={t} /></SuperAdminRoute>} />
                <Route
                    path="user/:token"
                    element={
                        <ProtectedRoute authResolved={authResolved} user={user} locale={locale}>
                            <PublicUserPage locale={locale} t={t} />
                        </ProtectedRoute>
                    }
                />
                <Route
                    path="friend-requests"
                    element={
                        <ProtectedRoute authResolved={authResolved} user={user} locale={locale}>
                            <FriendRequestsPage locale={locale} t={t} />
                        </ProtectedRoute>
                    }
                />
                <Route
                    path="*"
                    element={
                        <Navigate
                            to={getLocalizedPath(locale, 'home')}
                            replace
                        />
                    }
                />
            </Routes>
        </div>
    );
}

function ResetPasswordPage() {
    const { token } = useParams();
    const navigate = useNavigate();
    const location = useLocation();
    const query = useMemo(() => new URLSearchParams(location.search), [location.search]);

    const localeFromQuery = query.get('locale');
    const locale = isSupportedLocale(localeFromQuery) ? localeFromQuery : DEFAULT_LOCALE;
    const email = query.get('email') || '';
    const t = useMemo(() => createTranslator(locale), [locale]);

    return (
        <div style={{ padding: '20px', fontFamily: 'Arial, sans-serif' }}>
            <LanguageSwitcher locale={locale} onLocaleChange={(nextLocale) => {
                if (isSupportedLocale(nextLocale)) {
                    navigate(getLocalizedPath(nextLocale, 'login'));
                }
            }} />
            <ResetPasswordForm locale={locale} token={token || ''} email={email} onGoLogin={() => navigate(getLocalizedPath(locale, 'login'))} t={t} />
        </div>
    );
}

function AppRouter() {
    return (
        <BrowserRouter>
            <Routes>
                <Route path="/" element={<Navigate to={getLocalizedPath(DEFAULT_LOCALE, 'home')} replace />} />
                <Route path="/products" element={<Navigate to={getLocalizedPath(DEFAULT_LOCALE, 'product-management')} replace />} />
                <Route path="/reset-password/:token" element={<ResetPasswordPage />} />
                <Route path="/:locale/*" element={<LocalizedApp />} />
                <Route path="*" element={<Navigate to={getLocalizedPath(DEFAULT_LOCALE, 'login')} replace />} />
            </Routes>
        </BrowserRouter>
    );
}

const rootElement = document.getElementById('root');

if (rootElement) {
    if (!window.__APP_ROOT__) {
        window.__APP_ROOT__ = createRoot(rootElement);
    }

    window.__APP_ROOT__.render(<AppRouter />);
}
