import React, { useEffect, useState, useCallback } from 'react';
import { Navigate, Outlet, useLocation } from 'react-router-dom';
import {
  hasStoredPortalSessionHint,
  isCookieAuthMode,
  verifyOrRefreshPortalSession,
} from '../config/apiConfig';

export default function PortalProtectedRoute({
  portal,
  loginPath = '/login',
  children,
}) {
  const location = useLocation();
  const cookieMode = isCookieAuthMode();
  const hasStoredHint = hasStoredPortalSessionHint(portal);
  const lastCookiePortal =
    typeof window !== 'undefined' ? localStorage.getItem('lms_active_cookie_portal') : null;
  const cookieOwnedByOtherPortal = Boolean(
    cookieMode && lastCookiePortal && lastCookiePortal !== portal
  );

  const [authState, setAuthState] = useState(() => {
    if (hasStoredHint && !cookieOwnedByOtherPortal) return 'authenticated';
    return cookieMode ? 'checking' : 'unauthenticated';
  });

  const recheckSession = useCallback(() => {
    if (!hasStoredPortalSessionHint(portal) && !cookieMode) {
      setAuthState('unauthenticated');
      return Promise.resolve();
    }
    return verifyOrRefreshPortalSession(portal).then((result) => {
      setAuthState(result.authenticated ? 'authenticated' : 'unauthenticated');
    });
  }, [portal, cookieMode]);

  useEffect(() => {
    let isMounted = true;

    if (!hasStoredHint && !cookieMode) {
      return undefined;
    }

    verifyOrRefreshPortalSession(portal).then((result) => {
      if (!isMounted) {
        return;
      }
      setAuthState(result.authenticated ? 'authenticated' : 'unauthenticated');
    });

    const handleForbidden = (event) => {
      const targetPortal = event?.detail?.portal;
      if (!targetPortal || targetPortal === portal) {
        recheckSession();
      }
    };

    const handleStorage = (event) => {
      if (event.key === 'lms_active_cookie_portal' && cookieMode && event.newValue !== portal) {
        recheckSession();
      }
    };

    window.addEventListener('portal:auth-forbidden', handleForbidden);
    window.addEventListener('storage', handleStorage);

    return () => {
      isMounted = false;
      window.removeEventListener('portal:auth-forbidden', handleForbidden);
      window.removeEventListener('storage', handleStorage);
    };
  }, [portal, hasStoredHint, cookieMode, location.pathname, recheckSession]);

  if (authState === 'checking') {
    return (
      <div
        style={{
          minHeight: '100vh',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          color: '#64748b',
          fontSize: '14px',
        }}
      >
        Đang xác thực phiên đăng nhập...
      </div>
    );
  }

  if (authState === 'unauthenticated') {
    return <Navigate to={loginPath} replace />;
  }

  return children ?? <Outlet />;
}
