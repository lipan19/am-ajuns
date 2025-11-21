import OneSignalReact from 'react-onesignal';
import api from './api';

// OneSignal App ID - should match backend configuration
const ONESIGNAL_APP_ID = import.meta.env.VITE_ONESIGNAL_APP_ID;

// Global flag to prevent multiple initializations across all instances
let initPromise: Promise<void> | null = null;

class OneSignalService {
  /**
   * Initialize OneSignal SDK using official react-onesignal package
   */
  async initialize(): Promise<void> {
    // If already initializing, wait for that promise to complete
    if (initPromise) {
      return initPromise;
    }

    // Check if App ID is configured
    if (!ONESIGNAL_APP_ID) {
      console.warn('[OneSignal] App ID not configured. Skipping initialization.');
      return;
    }

    // Check if running in browser environment
    if (typeof window === 'undefined') {
      return;
    }

    // Create and store the initialization promise
    initPromise = (async () => {
      try {
        await OneSignalReact.init({
          appId: ONESIGNAL_APP_ID,
          allowLocalhostAsSecureOrigin: true,
        });

        // Listen for subscription changes and register with backend
        OneSignalReact.User.PushSubscription.addEventListener('change', async (change) => {
          if (change.current.id && change.current.optedIn) {
            await this.registerWithBackend(change.current.id);
          }
        });

        // Handle notification clicks - navigate existing tab instead of opening new one
        OneSignalReact.Notifications.addEventListener('click', (event) => {
          const notificationData = event.notification;

          // Get the URL from notification data
          if (notificationData.launchURL) {
            // Navigate the current window to the URL
            window.location.href = notificationData.launchURL;
          }
        });
      } catch (error) {
        // Only log if it's not a "SDK already initialized" error
        if (error instanceof Error && !error.message.includes('already initialized')) {
          console.error('[OneSignal] Failed to initialize:', error);
          throw error;
        }
        // If it's "already initialized", that's fine - continue
      }
    })();

    return initPromise;
  }

  /**
   * Set external user ID (login user to OneSignal)
   */
  async loginUser(userId: string): Promise<void> {
    if (!initPromise) {
      throw new Error('OneSignal not initialized');
    }

    // Wait for initialization to complete
    await initPromise;
    await OneSignalReact.login(userId);
  }

  /**
   * Logout user from OneSignal
   */
  async logoutUser(): Promise<void> {
    if (!initPromise) {
      return;
    }

    // Wait for initialization to complete
    await initPromise;
    await OneSignalReact.logout();
  }

  /**
   * Request notification permission and subscribe
   */
  async requestPermission(): Promise<void> {
    if (!initPromise) {
      throw new Error('OneSignal not initialized');
    }

    // Wait for initialization to complete
    await initPromise;
    await OneSignalReact.Slidedown.promptPush();
  }

  /**
   * Register device with backend
   */
  private async registerWithBackend(playerId: string): Promise<void> {
    try {
      await api.post('/user/notifications/register-device', {
        playerId,
      });
    } catch (error) {
      console.error('[OneSignal] Failed to register device with backend:', error);
    }
  }

  /**
   * Check if notifications are supported
   */
  isSupported(): boolean {
    return (
      'Notification' in window &&
      'serviceWorker' in navigator &&
      window.isSecureContext
    );
  }

  /**
   * Get current permission status
   */
  getPermissionStatus(): NotificationPermission {
    if (!('Notification' in window)) {
      return 'denied';
    }
    return Notification.permission;
  }

  /**
   * Check if user is subscribed to push notifications
   */
  async isSubscribed(): Promise<boolean> {
    if (!initPromise) {
      return false;
    }

    try {
      await initPromise;
      const subscription = OneSignalReact.User.PushSubscription;
      return subscription.optedIn ?? false;
    } catch {
      return false;
    }
  }

  /**
   * Get the current subscription ID (player ID)
   */
  async getSubscriptionId(): Promise<string | null> {
    if (!initPromise) {
      return null;
    }

    try {
      await initPromise;
      const subscription = OneSignalReact.User.PushSubscription;
      return subscription.id ?? null;
    } catch {
      return null;
    }
  }
}

export const oneSignalService = new OneSignalService();
