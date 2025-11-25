import api from './api';
import type { PaginationParams, PaginatedResponse } from './organization.service';

export interface StaffUser {
  id: string;
  email: string;
  firstName: string;
  lastName: string;
  fullName: string;
  phone?: string;
}

export interface StaffAssignment {
  id: string;
  staff: {
    id: string;
    email: string;
    firstName: string;
    lastName: string;
  };
}

export interface PickupTime {
  dayOfWeek: number; // 1=Monday, 7=Sunday
  startTime: string; // HH:mm format
  endTime: string; // HH:mm format
}

export interface Activity {
  id: string;
  name: string;
  description?: string;
  location?: string;
  organization: {
    id: string;
    name: string;
  };
  staffAssignments?: StaffAssignment[];
  schedule?: Record<string, unknown> | null; // JSON field
  pickupTimes?: PickupTime[] | null;
  isActive: boolean;
  createdAt: string;
  updatedAt: string;
}

export interface CreateActivityRequest {
  name: string;
  description?: string;
  location?: string;
  organizationId: string;
  schedule?: Record<string, unknown> | null;
  pickupTimes?: PickupTime[] | null;
  isActive?: boolean;
}

export interface UpdateActivityRequest {
  name?: string;
  description?: string;
  location?: string;
  schedule?: Record<string, unknown> | null;
  pickupTimes?: PickupTime[] | null;
  isActive?: boolean;
}

export const activityService = {
  /**
   * Get all activities for current staff member (paginated)
   */
  async getMyActivities(params?: PaginationParams): Promise<PaginatedResponse<Activity>> {
    const response = await api.get('/staff/activities', { params });
    return {
      data: response.data.data,
      pagination: response.data.pagination,
    };
  },

  /**
   * Get all activities for an organization (paginated)
   */
  async getAllByOrganization(
    organizationId: string,
    params?: PaginationParams
  ): Promise<PaginatedResponse<Activity>> {
    const response = await api.get(`/admin/organizations/${organizationId}/activities`, { params });
    return {
      data: response.data.data,
      pagination: response.data.pagination,
    };
  },

  /**
   * Get a single activity by ID
   */
  async getById(organizationId: string, id: string): Promise<Activity> {
    const response = await api.get(`/admin/organizations/${organizationId}/activities/${id}`);
    return response.data.data;
  },

  /**
   * Create a new activity
   */
  async create(organizationId: string, data: CreateActivityRequest): Promise<Activity> {
    const response = await api.post(`/admin/organizations/${organizationId}/activities`, data);
    return response.data.data;
  },

  /**
   * Update an existing activity
   */
  async update(
    organizationId: string,
    id: string,
    data: UpdateActivityRequest
  ): Promise<Activity> {
    const response = await api.put(`/admin/organizations/${organizationId}/activities/${id}`, data);
    return response.data.data;
  },

  /**
   * Delete an activity
   */
  async delete(organizationId: string, id: string): Promise<void> {
    await api.delete(`/admin/organizations/${organizationId}/activities/${id}`);
  },

  /**
   * Search for staff users
   */
  async searchStaffUsers(query: string = ''): Promise<StaffUser[]> {
    const params = query ? { q: query } : {};
    const response = await api.get('/admin/users/search-staff', { params });
    return response.data.data;
  },

  /**
   * Assign staff members to an activity
   */
  async assignStaff(organizationId: string, activityId: string, staffIds: string[]): Promise<Activity> {
    const response = await api.post(
      `/admin/organizations/${organizationId}/activities/${activityId}/staff`,
      { staffIds }
    );
    return response.data.data;
  },

  /**
   * Remove a staff member from an activity
   */
  async removeStaff(organizationId: string, activityId: string, staffId: string): Promise<void> {
    await api.delete(`/admin/organizations/${organizationId}/activities/${activityId}/staff/${staffId}`);
  },
};

