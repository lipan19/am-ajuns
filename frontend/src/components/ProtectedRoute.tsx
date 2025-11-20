import React from 'react';
import { Navigate } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';
import { CircularProgress, Box } from '@mui/material';

interface ProtectedRouteProps {
  children: React.ReactNode;
  roles?: string[];
  requireAdmin?: boolean;
}

const ProtectedRoute: React.FC<ProtectedRouteProps> = ({ children, roles, requireAdmin }) => {
  const { user, loading, isAuthenticated } = useAuth();

  if (loading) {
    return (
      <Box
        display="flex"
        justifyContent="center"
        alignItems="center"
        minHeight="100vh"
      >
        <CircularProgress />
      </Box>
    );
  }

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />;
  }

  // Check if admin role is required (either general admin or organization admin)
  if (requireAdmin) {
    const hasAdminAccess = 
      user?.roles?.includes('ROLE_ADMIN') || 
      user?.roles?.includes('ROLE_ORGANIZATION_ADMIN');
    if (!hasAdminAccess) {
      return <Navigate to="/unauthorized" replace />;
    }
  }

  // Check role-based access
  if (roles && roles.length > 0) {
    const hasRequiredRole = roles.some(role => user?.roles?.includes(role));
    if (!hasRequiredRole) {
      return <Navigate to="/unauthorized" replace />;
    }
  }

  return <>{children}</>;
};

export default ProtectedRoute;

