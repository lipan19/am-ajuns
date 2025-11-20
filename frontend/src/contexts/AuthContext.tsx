import React, { createContext, useContext, useState, useEffect } from 'react';
import type { ReactNode } from 'react';
import authService from '../services/auth.service';
import type { User, LoginRequest, RegisterRequest } from '../services/auth.service';

interface AuthContextType {
  user: User | null;
  loading: boolean;
  login: (data: LoginRequest) => Promise<void>;
  register: (data: RegisterRequest) => Promise<void>;
  logout: () => Promise<void>;
  hasRole: (role: string) => boolean;
  isAuthenticated: boolean;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

interface AuthProviderProps {
  children: ReactNode;
}

export const AuthProvider: React.FC<AuthProviderProps> = ({ children }) => {
  // Initialize user from localStorage immediately
  const [user, setUser] = useState<User | null>(() => authService.getCurrentUser());
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const initAuth = async () => {
      const token = authService.getToken();
      console.log('[AuthContext] Initializing auth, token exists:', !!token);
      
      if (token) {
        try {
          // Verify token is still valid
          console.log('[AuthContext] Verifying token with /auth/me');
          const response = await authService.me();
          console.log('[AuthContext] /auth/me response:', response);
          
          if (response.success && response.user) {
            setUser(response.user);
            console.log('[AuthContext] User authenticated:', response.user.email);
          } else {
            // Token invalid, clear everything
            console.warn('[AuthContext] Token verification failed, logging out');
            setUser(null);
            authService.logout();
          }
        } catch (error) {
          console.error('[AuthContext] Failed to fetch user:', error);
          setUser(null);
          authService.logout();
        }
      } else {
        // No token, ensure user is cleared
        console.log('[AuthContext] No token found, user not authenticated');
        setUser(null);
      }
      setLoading(false);
    };

    initAuth();
  }, []);

  const login = async (data: LoginRequest) => {
    const response = await authService.login(data);
    if (!response.success) {
      throw new Error(response.message || 'Login failed');
    }
    if (response.user) {
      setUser(response.user);
    }
  };

  const register = async (data: RegisterRequest) => {
    const response = await authService.register(data);
    if (!response.success) {
      const errorMessage = response.errors 
        ? Object.values(response.errors).join(', ')
        : response.message || 'Registration failed';
      throw new Error(errorMessage);
    }
    if (response.user) {
      setUser(response.user);
    }
  };

  const logout = async () => {
    await authService.logout();
    setUser(null);
  };

  const hasRole = (role: string): boolean => {
    return user?.roles?.includes(role) || false;
  };

  const isAuthenticated = !!user;

  const value: AuthContextType = {
    user,
    loading,
    login,
    register,
    logout,
    hasRole,
    isAuthenticated,
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
};

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
};

