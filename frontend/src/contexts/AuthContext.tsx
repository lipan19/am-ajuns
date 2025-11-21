import React, { createContext, useContext, useState, useEffect } from 'react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import authService from '../services/auth.service';
import type { User, LoginRequest, RegisterRequest } from '../services/auth.service';
import { oneSignalService } from '../services/onesignal.service';

interface AuthContextType {
  user: User | null;
  loading: boolean;
  login: (data: LoginRequest) => Promise<void>;
  register: (data: RegisterRequest) => Promise<void>;
  logout: () => Promise<void>;
  updateUser: (updatedUser: User) => void;
  hasRole: (role: string) => boolean;
  isAuthenticated: boolean;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

interface AuthProviderProps {
  children: ReactNode;
}

export const AuthProvider: React.FC<AuthProviderProps> = ({ children }) => {
  const { i18n } = useTranslation();

  // Initialize user from localStorage immediately
  const [user, setUser] = useState<User | null>(() => authService.getCurrentUser());
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const initAuth = async () => {
      const token = authService.getToken();
      console.log('[AuthContext] Initializing auth, token exists:', !!token);

      if (token) {
        try {
          // Check if token needs renewal (24+ hours old)
          await authService.checkAndRenewToken();

          // Verify token is still valid
          console.log('[AuthContext] Verifying token with /auth/me');
          const response = await authService.me();
          console.log('[AuthContext] /auth/me response:', response);

          if (response.success && response.user) {
            setUser(response.user);
            console.log('[AuthContext] User authenticated:', response.user.email);

            // Change language to user's locale
            if (response.user.locale && response.user.locale !== i18n.language) {
              await i18n.changeLanguage(response.user.locale);
              console.log('[AuthContext] Language changed to:', response.user.locale);
            }

            // Initialize OneSignal for authenticated users
            await initializeOneSignal(response.user);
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

    // Set up interval to check for token renewal every hour
    const intervalId = setInterval(() => {
      if (authService.isAuthenticated()) {
        authService.checkAndRenewToken();
      }
    }, 60 * 60 * 1000); // Check every hour

    return () => clearInterval(intervalId);
  }, []);

  // Initialize OneSignal when user logs in
  const initializeOneSignal = async (currentUser: User) => {
    if (!oneSignalService.isSupported()) {
      console.log('[OneSignal] Push notifications not supported');
      return;
    }

    try {
      await oneSignalService.initialize();
      await oneSignalService.loginUser(currentUser.id);
      console.log('[OneSignal] Initialized and logged in user');
    } catch (error) {
      console.error('[OneSignal] Failed to initialize:', error);
      // Don't throw - OneSignal failure shouldn't break the app
      console.warn('[OneSignal] App will continue without push notification support');
    }
  };

  const login = async (data: LoginRequest) => {
    const response = await authService.login(data);
    if (!response.success) {
      throw new Error(response.message || 'Login failed');
    }
    if (response.user) {
      setUser(response.user);

      // Change language to user's locale
      if (response.user.locale && response.user.locale !== i18n.language) {
        await i18n.changeLanguage(response.user.locale);
        console.log('[AuthContext] Language changed to:', response.user.locale);
      }

      // Initialize OneSignal after login
      await initializeOneSignal(response.user);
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

      // Change language to user's locale
      if (response.user.locale && response.user.locale !== i18n.language) {
        await i18n.changeLanguage(response.user.locale);
        console.log('[AuthContext] Language changed to:', response.user.locale);
      }

      // Initialize OneSignal after registration
      await initializeOneSignal(response.user);
    }
  };

  const logout = async () => {
    // Logout from OneSignal
    await oneSignalService.logoutUser();
    await authService.logout();
    setUser(null);
  };

  const updateUser = (updatedUser: User) => {
    setUser(updatedUser);
    authService.setCurrentUser(updatedUser);

    // Change language if locale was updated
    if (updatedUser.locale && updatedUser.locale !== i18n.language) {
      i18n.changeLanguage(updatedUser.locale);
      console.log('[AuthContext] Language changed to:', updatedUser.locale);
    }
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
    updateUser,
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

