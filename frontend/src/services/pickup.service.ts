import api from './api';

export interface TodayActivity {
  child: {
    id: string;
    firstName: string;
    lastName: string;
  };
  activity: {
    id: string;
    name: string;
    location?: string;
    organization: {
      id: string;
      name: string;
    };
  };
  pickupRequested: boolean;
  pickupStatus?: 'pending' | 'completed' | null;
  isAvailableNow: boolean;
}

export interface PickupRequest {
  id: string;
  child: {
    id: string;
    firstName: string;
    lastName: string;
  };
  activity: {
    id: string;
    name: string;
  };
  requestedBy: {
    id: string;
    firstName: string;
    lastName: string;
    email: string;
  };
  requestDate: string;
  requestedAt: string;
  status: string;
}

export const pickupService = {
  /**
   * Get today's activities for all my children (Parent)
   */
  async getTodayActivities(): Promise<TodayActivity[]> {
    const response = await api.get('/parent/pickup/today-activities');
    return response.data.data;
  },

  /**
   * Request pickup for a child (Parent)
   */
  async requestPickup(childId: string, activityId: string): Promise<void> {
    await api.post('/parent/pickup/request', { childId, activityId });
  },

  /**
   * Get my pickup requests for today (Parent)
   */
  async getMyRequests(): Promise<PickupRequest[]> {
    const response = await api.get('/parent/pickup/my-requests');
    return response.data.data;
  },

  /**
   * Get pickup requests for an activity (Staff)
   */
  async getActivityRequests(activityId: string): Promise<PickupRequest[]> {
    const response = await api.get(`/staff/activities/${activityId}/pickup/requests`);
    return response.data.data;
  },

  /**
   * Subscribe to notifications for an activity (Staff)
   */
  async subscribe(activityId: string): Promise<void> {
    await api.post(`/staff/activities/${activityId}/pickup/subscribe`);
  },

  /**
   * Unsubscribe from notifications for an activity (Staff)
   */
  async unsubscribe(activityId: string): Promise<void> {
    await api.post(`/staff/activities/${activityId}/pickup/unsubscribe`);
  },

  /**
   * Acknowledge/Complete a pickup request (Staff)
   */
  async acknowledgeRequest(activityId: string, requestId: string): Promise<void> {
    await api.post(`/staff/activities/${activityId}/pickup/requests/${requestId}/acknowledge`);
  },
};

