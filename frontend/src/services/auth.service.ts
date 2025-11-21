import api from './api';

export interface User {
  id: string;
  email: string;
  firstName: string;
  lastName: string;
  fullName?: string;
  phone?: string;
  phoneNumber?: string;
  locale: string;
  roles: string[];
  isActive?: boolean;
  createdAt?: string;
}

export interface LoginRequest {
  email: string;
  password: string;
}

export interface RegisterRequest {
  email: string;
  password: string;
  firstName: string;
  lastName: string;
  phone?: string;
  locale: string;
  role: 'ROLE_PARENT' | 'ROLE_STAFF' | 'ROLE_ORGANIZATION_ADMIN';
}

export interface AuthResponse {
  success: boolean;
  message: string;
  user?: User;
  token?: string;
  errors?: Record<string, string>;
}

class AuthService {
  async login(data: LoginRequest): Promise<AuthResponse> {
    const response = await api.post<AuthResponse>('/auth/login', data);
    if (response.data.token && response.data.user) {
      this.setToken(response.data.token);
      localStorage.setItem('user', JSON.stringify(response.data.user));
    }
    return response.data;
  }

  async register(data: RegisterRequest): Promise<AuthResponse> {
    const response = await api.post<AuthResponse>('/auth/register', data);
    if (response.data.token && response.data.user) {
      this.setToken(response.data.token);
      localStorage.setItem('user', JSON.stringify(response.data.user));
    }
    return response.data;
  }

  async me(): Promise<{ success: boolean; user?: User }> {
    const response = await api.get<{ success: boolean; user?: User }>('/auth/me');
    if (response.data.user) {
      localStorage.setItem('user', JSON.stringify(response.data.user));
    }
    return response.data;
  }

  async logout(): Promise<void> {
    try {
      await api.post('/auth/logout');
    } finally {
      localStorage.removeItem('token');
      localStorage.removeItem('user');
      localStorage.removeItem('token_timestamp');
    }
  }

  async renewToken(): Promise<boolean> {
    try {
      const response = await api.post<AuthResponse>('/auth/renew-token');
      if (response.data.token) {
        this.setToken(response.data.token);
        return true;
      }
      return false;
    } catch {
      return false;
    }
  }

  setToken(token: string): void {
    localStorage.setItem('token', token);
    localStorage.setItem('token_timestamp', Date.now().toString());
  }

  shouldRenewToken(): boolean {
    const timestamp = localStorage.getItem('token_timestamp');
    if (!timestamp) {
      return false;
    }

    const tokenAge = Date.now() - parseInt(timestamp, 10);
    const twentyFourHours = 24 * 60 * 60 * 1000;

    return tokenAge >= twentyFourHours;
  }

  async checkAndRenewToken(): Promise<void> {
    if (this.isAuthenticated() && this.shouldRenewToken()) {
      await this.renewToken();
    }
  }

  getCurrentUser(): User | null {
    const userStr = localStorage.getItem('user');
    if (userStr) {
      try {
        return JSON.parse(userStr);
      } catch {
        return null;
      }
    }
    return null;
  }

  setCurrentUser(user: User): void {
    localStorage.setItem('user', JSON.stringify(user));
  }

  getToken(): string | null {
    return localStorage.getItem('token');
  }

  isAuthenticated(): boolean {
    return !!this.getToken();
  }

  hasRole(role: string): boolean {
    const user = this.getCurrentUser();
    return user?.roles?.includes(role) || false;
  }
}

export default new AuthService();

