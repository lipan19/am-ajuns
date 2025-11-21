import apiClient from './api';

export interface UpdateProfileDto {
  firstName: string;
  lastName: string;
  email: string;
  phoneNumber?: string;
  locale: string;
}

export interface ChangePasswordDto {
  currentPassword: string;
  newPassword: string;
}

export interface User {
  id: string;
  email: string;
  firstName: string;
  lastName: string;
  fullName: string;
  phoneNumber?: string;
  roles: string[];
  locale: string;
}

class AccountService {
  async updateProfile(data: UpdateProfileDto): Promise<User> {
    const response = await apiClient.put('/user/profile', data);
    return response.data;
  }

  async changePassword(data: ChangePasswordDto): Promise<void> {
    await apiClient.put('/user/change-password', data);
  }
}

export const accountService = new AccountService();
