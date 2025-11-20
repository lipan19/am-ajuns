import api from './api';

export interface AdminUser {
  id: string;
  email: string;
  firstName: string;
  lastName: string;
  fullName: string;
  roles: string[];
}

export interface Organization {
  id: string;
  name: string;
  address?: string;
  phone?: string;
  email?: string;
  admin: {
    id: string;
    email: string;
    firstName: string;
    lastName: string;
    roles: string[];
  };
  createdAt: string;
  updatedAt: string;
}

export interface CreateOrganizationRequest {
  name: string;
  address?: string;
  phone?: string;
  email?: string;
  adminId: string;
}

export interface UpdateOrganizationRequest {
  name?: string;
  address?: string;
  phone?: string;
  email?: string;
  adminId?: string;
}

export interface PaginationParams {
  page?: number;
  pageSize?: number;
}

export interface PaginatedResponse<T> {
  data: T[];
  pagination: {
    page: number;
    pageSize: number;
    total: number;
    totalPages: number;
  };
}

export const organizationService = {
  /**
   * Get all organizations (paginated)
   */
  async getAll(params?: PaginationParams): Promise<PaginatedResponse<Organization>> {
    const response = await api.get('/admin/organizations', { params });
    return {
      data: response.data.data,
      pagination: response.data.pagination,
    };
  },

  /**
   * Get a single organization by ID
   */
  async getById(id: string): Promise<Organization> {
    const response = await api.get(`/admin/organizations/${id}`);
    return response.data.data;
  },

  /**
   * Create a new organization
   */
  async create(data: CreateOrganizationRequest): Promise<Organization> {
    const response = await api.post('/admin/organizations', data);
    return response.data.data;
  },

  /**
   * Update an existing organization
   */
  async update(id: string, data: UpdateOrganizationRequest): Promise<Organization> {
    const response = await api.put(`/admin/organizations/${id}`, data);
    return response.data.data;
  },

  /**
   * Delete an organization
   */
  async delete(id: string): Promise<void> {
    await api.delete(`/admin/organizations/${id}`);
  },

  /**
   * Search for admin users (ROLE_ADMIN or ROLE_ORGANIZATION_ADMIN)
   * Only available to general admins
   */
  async searchAdminUsers(query: string = ''): Promise<AdminUser[]> {
    const params = query ? { q: query } : {};
    const response = await api.get('/admin/users/search-admins', { params });
    return response.data.data;
  },
};

