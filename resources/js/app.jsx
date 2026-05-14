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

export default function App() {
    const [page, setPage] = useState('login');
    const [user, setUser] = useState(null);
    const [locale, setLocale] = useState('vi');
    const [resetToken, setResetToken] = useState('');
    const [resetEmail, setResetEmail] = useState('');

    useEffect(() => {
        const handleUnauthorized = () => {
            setUser(null);
            setPage('login');
        };

        window.addEventListener('unauthorized', handleUnauthorized);

        const match = window.location.pathname.match(/^\/reset-password\/([^/]+)$/);

        if (match) {
            const params = new URLSearchParams(window.location.search);
            setResetToken(match[1]);
            setResetEmail(params.get('email') || '');
            setPage('reset-password');
            return;
        }

        fetchMe();

        return () => {
            window.removeEventListener('unauthorized', handleUnauthorized);
        };
    }, []);

    const fetchMe = async () => {
        try {
            const response = await apiRequest(`/api/${locale}/auth/me`);
            setUser(response.data);
            setPage('products');
        } catch (error) {
            setUser(null);
            setPage('login');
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
        }

        localStorage.removeItem('auth_token');
        setUser(null);
        setPage('login');
    };

    return (
        <div style={{ padding: '20px', fontFamily: 'Arial, sans-serif' }}>
            {user && (
                <UserBar
                    user={user}
                    onLogout={handleLogout}
                    onGoAdminPermissions={() => setPage('role-permissions')}
                    onGoProducts={() => setPage('products')}
                />
            )}

            {!user && page === 'login' && (
                <LoginForm
                    locale={locale}
                    onLoginSuccess={async () => {
                        await fetchMe();
                    }}
                    onGoRegister={() => setPage('register')}
                    onGoForgotPassword={() => setPage('forgot-password')}
                />
            )}

            {!user && page === 'register' && (
                <RegisterForm
                    locale={locale}
                    onGoLogin={() => setPage('login')}
                />
            )}

            {!user && page === 'forgot-password' && (
                <ForgotPasswordForm
                    locale={locale}
                    onGoLogin={() => setPage('login')}
                    onGoResetPassword={(token) => {
                        setResetToken(token || '');
                        setPage('reset-password');
                    }}
                />
            )}

            {!user && page === 'reset-password' && (
                <ResetPasswordForm
                    locale={locale}
                    token={resetToken}
                    email={resetEmail}
                    onGoLogin={() => setPage('login')}
                />
            )}

            {user && page === 'products' && (
                <ProductList />
            )}
            {user && page === 'role-permissions' && (
                <RolePermissionManager
                    locale={locale}
                    onBack={() => setPage('products')}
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
