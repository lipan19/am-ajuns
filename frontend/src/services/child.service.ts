import api from './api';

export interface FamilyMember {
  id: string;
  familyMember: {
    id: string;
    email: string;
    firstName: string;
    lastName: string;
    phone?: string;
    roles?: string[];
    isActive?: boolean;
    locale?: string;
  };
  relationship: string;
  canPickup: boolean;
  isPrimary: boolean;
}

export interface Child {
  id: string;
  firstName: string;
  lastName: string;
  dateOfBirth: string;
  photoUrl?: string;
  familyMembers: FamilyMember[];
  activities: Array<{
    id: string;
    name: string;
  }>;
  createdAt: string;
  updatedAt: string;
}

export interface CreateChildRequest {
  firstName: string;
  lastName: string;
  dateOfBirth: string; // YYYY-MM-DD format
}

export interface UpdateChildRequest {
  firstName?: string;
  lastName?: string;
  dateOfBirth?: string; // YYYY-MM-DD format
}

export interface AddFamilyMemberRequest {
  email: string;
  relationship: string;
  canPickup: boolean;
}

export const childService = {
  /**
   * Get all my children
   */
  async getAll(): Promise<Child[]> {
    const response = await api.get('/parent/children');
    return response.data.data;
  },

  /**
   * Get a single child by ID
   */
  async getById(id: string): Promise<Child> {
    const response = await api.get(`/parent/children/${id}`);
    return response.data.data;
  },

  /**
   * Create a new child
   */
  async create(data: CreateChildRequest): Promise<Child> {
    const response = await api.post('/parent/children', data);
    return response.data.data;
  },

  /**
   * Update a child
   */
  async update(id: string, data: UpdateChildRequest): Promise<Child> {
    const response = await api.put(`/parent/children/${id}`, data);
    return response.data.data;
  },

  /**
   * Delete a child
   */
  async delete(id: string): Promise<void> {
    await api.delete(`/parent/children/${id}`);
  },

  /**
   * Add a family member to a child
   */
  async addFamilyMember(childId: string, data: AddFamilyMemberRequest): Promise<FamilyMember> {
    const response = await api.post(`/parent/children/${childId}/family-members`, data);
    return response.data.data;
  },

  /**
   * Remove a family member from a child
   */
  async removeFamilyMember(childId: string, memberId: string): Promise<void> {
    await api.delete(`/parent/children/${childId}/family-members/${memberId}`);
  },

  /**
   * Get activity details (for public/shareable view)
   */
  async getActivity(activityId: string) {
    const response = await api.get(`/activities/${activityId}/view`);
    return response.data.data;
  },

  /**
   * Enroll a child in an activity
   */
  async enrollChild(activityId: string, childId: string): Promise<void> {
    await api.post(`/activities/${activityId}/enroll`, { childId });
  },

  /**
   * Unenroll a child from an activity
   */
  async unenrollChild(activityId: string, childId: string): Promise<void> {
    await api.delete(`/activities/${activityId}/children/${childId}`);
  },
};

