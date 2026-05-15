import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import '../css/app.css';
import Swal from 'sweetalert2';

import { apiRequest } from './services/api';
import ProductList from './components/ProductList';
import LoginForm from './components/Auth/LoginForm';
import RegisterForm from './components/Auth/RegisterForm';
import ForgotPasswordForm from './components/Auth/ForgotPasswordForm';
import ResetPasswordForm from './components/Auth/ResetPasswordForm';
import UserBar from './components/Auth/UserBar';
import RolePermissionManager from './components/Admin/RolePermissionManager';

const buildPath = (locale, page) => {
    // Không xử lý route cho reset-password vì nó mang params động và nằm ngoài prefix locale ở web.php
    if (page === 'reset-password') return null; 
    return `/${locale}/${page}`;
};

export default function App() {
    const [page, setPage] = useState('login');
    const [user, setUser] = useState(null);
    const [locale, setLocale] = useState('vi');
    const [resetToken, setResetToken] = useState('');
    const [resetEmail, setResetEmail] = useState('');

    const navigateTo = (nextPage, options = {}) => {
        const { replace = false } = options;
        setPage(nextPage);

        const expectedPath = buildPath(locale, nextPage);
        if (expectedPath && window.location.pathname !== expectedPath) {
            const method = replace ? 'replaceState' : 'pushState';
            window.history[method]({ page: nextPage }, '', expectedPath);
        }
    };

    const parseUrlToPage = () => {
        const path = window.location.pathname;
        const parts = path.split('/').filter(Boolean);
        
        if (parts.length >= 1 && (parts[0] === 'vi' || parts[0] === 'en')) {
            if (parts[0] !== locale) setLocale(parts[0]);
            
            if (parts.length >= 2) {
                 const route = parts[1];
                 const validRoutes = ['login', 'register', 'forgot-password', 'products', 'role-permissions'];
                 if (validRoutes.includes(route)) {
                     return route;
                 }
            }
        }
        return 'login'; // Mặc định fallback
    };

    useEffect(() => {
        const handleUnauthorized = () => {
            setUser(null);
            navigateTo('login', { replace: true });
        };

        const handlePopState = (event) => {
            if (event.state && event.state.page) {
                setPage(event.state.page);
            }
        };

        window.addEventListener('unauthorized', handleUnauthorized);
        window.addEventListener('popstate', handlePopState);

        const match = window.location.pathname.match(/^\/reset-password\/([^/]+)$/);

        if (match) {
            const params = new URLSearchParams(window.location.search);
            setResetToken(match[1]);
            setResetEmail(params.get('email') || '');
            setPage('reset-password');
        } else {
            fetchMe();
        }

        return () => {
            window.removeEventListener('unauthorized', handleUnauthorized);
            window.removeEventListener('popstate', handlePopState);
        };
    }, []);

    const fetchMe = async () => {
        const currentPageFromUrl = parseUrlToPage();
        
        try {
            const response = await apiRequest(`/api/${locale}/auth/me`);
            setUser(response.data);
            
            const guestRoutes = ['login', 'register', 'forgot-password'];
            if (guestRoutes.includes(currentPageFromUrl)) {
                // User đã login nhưng cố tình vào trang Login/Register -> Push về products và replace history
                navigateTo('products', { replace: true });
            } else {
                // User đang ở đúng trang cần ở
                navigateTo(currentPageFromUrl, { replace: true });
            }
        } catch (error) {
            setUser(null);
            
            const protectedRoutes = ['products', 'role-permissions'];
            if (protectedRoutes.includes(currentPageFromUrl)) {
                // User chưa login mà vào trang cấm -> Kick ra login và replace history
                navigateTo('login', { replace: true });
            } else {
                // User đang ở các trang khách (Login, Register...) -> Cho phép ở lại
                navigateTo(currentPageFromUrl, { replace: true });
            }
        }
    };

    const handleLogout = async () => {
        try {
            const response = await apiRequest(`/api/${locale}/auth/logout`, {
                method: 'POST',
            });
            Swal.fire({
                title: 'Thành công',
                text: response.message,
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });
        } catch (error) {
            // Im lặng bỏ qua lỗi logout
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
                    onLogout={handleLogout}
                    onGoAdminPermissions={() => navigateTo('role-permissions')}
                    onGoProducts={() => navigateTo('products')}
                />
            )}

            {!user && page === 'login' && (
                <LoginForm
                    locale={locale}
                    onLoginSuccess={async () => {
                        await fetchMe();
                    }}
                    onGoRegister={() => navigateTo('register')}
                    onGoForgotPassword={() => navigateTo('forgot-password')}
                />
            )}

            {!user && page === 'register' && (
                <RegisterForm
                    locale={locale}
                    onGoLogin={() => navigateTo('login')}
                />
            )}

            {!user && page === 'forgot-password' && (
                <ForgotPasswordForm
                    locale={locale}
                    onGoLogin={() => navigateTo('login')}
                    onGoResetPassword={(token) => {
                        setResetToken(token || '');
                        // reset-password không nằm trong URL schema chung nên không dùng navigateTo
                        setPage('reset-password'); 
                    }}
                />
            )}

            {!user && page === 'reset-password' && (
                <ResetPasswordForm
                    locale={locale}
                    token={resetToken}
                    email={resetEmail}
                    onGoLogin={() => navigateTo('login')}
                />
            )}

            {user && page === 'products' && (
                <ProductList />
            )}
            
            {user && page === 'role-permissions' && (
                <RolePermissionManager
                    locale={locale}
                    onBack={() => navigateTo('products')}
                />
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
