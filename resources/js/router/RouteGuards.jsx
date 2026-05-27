import React from 'react';
import { Navigate, useLocation } from 'react-router-dom';
import { getLocalizedPath } from './paths';

function RouteLoader() {
    return null;
}

export function GuestOnlyRoute({ authResolved, user, locale, children }) {
    if (!authResolved) {
        return <RouteLoader />;
    }

    if (user) {
        return <Navigate to={getLocalizedPath(locale, 'products')} replace />;
    }

    return children;
}

export function ProtectedRoute({ authResolved, user, locale, children }) {
    const location = useLocation();

    if (!authResolved) {
        return <RouteLoader />;
    }

    if (!user) {
        return (
            <Navigate
                to={getLocalizedPath(locale, 'login')}
                replace
                state={{ from: location }}
            />
        );
    }

    return children;
}

export function SuperAdminRoute({ authResolved, user, locale, children }) {
    const location = useLocation();

    if (!authResolved) {
        return <RouteLoader />;
    }

    if (!user) {
        return (
            <Navigate
                to={getLocalizedPath(locale, 'login')}
                replace
                state={{ from: location }}
            />
        );
    }

    if (user?.is_super_admin !== true) {
        return <Navigate to={getLocalizedPath(locale, 'products')} replace />;
    }

    return children;
}
