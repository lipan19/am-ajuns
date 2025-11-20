# Notification System Design with OneSignal

## Overview
The notification system uses OneSignal to deliver real-time push notifications to staff members when parents/family members arrive to pick up children. This design ensures reliable delivery without requiring staff to constantly monitor their devices.

## OneSignal Architecture

### Account Setup
1. Create OneSignal account at https://onesignal.com
2. Create a new app for "Am Ajuns"
3. Configure Web Push for browser notifications
4. Optional: Configure Mobile SDKs for native apps (future)

### API Keys Required
- **App ID**: Public identifier for the app
- **REST API Key**: Server-side API authentication

## Integration Points

### Backend Integration (Symfony)

#### OneSignal Service
```php
namespace App\Service;

use GuzzleHttp\Client;
use App\Entity\User;

class OneSignalService
{
    private Client $httpClient;
    private string $appId;
    private string $restApiKey;

    public function __construct(string $appId, string $restApiKey)
    {
        $this->appId = $appId;
        $this->restApiKey = $restApiKey;
        $this->httpClient = new Client([
            'base_uri' => 'https://onesignal.com/api/v1/',
        ]);
    }

    /**
     * Send notification to specific users
     */
    public function sendToUsers(
        array $userIds,
        string $title,
        string $message,
        array $data = [],
        string $locale = 'en'
    ): array {
        $payload = [
            'app_id' => $this->appId,
            'include_external_user_ids' => $userIds,
            'headings' => [$locale => $title],
            'contents' => [$locale => $message],
            'data' => $data,
            'web_push_topic' => 'pickup_notification',
        ];

        $response = $this->httpClient->post('notifications', [
            'headers' => [
                'Authorization' => 'Basic ' . $this->restApiKey,
                'Content-Type' => 'application/json',
            ],
            'json' => $payload,
        ]);

        return json_decode($response->getBody()->getContents(), true);
    }

    /**
     * Register user's device with OneSignal player ID
     */
    public function registerDevice(User $user, string $playerId): void
    {
        // Store playerId in user record or separate table
        $user->setOneSignalPlayerId($playerId);

        // Tag user in OneSignal with external_user_id
        $this->httpClient->put("players/{$playerId}", [
            'headers' => [
                'Authorization' => 'Basic ' . $this->restApiKey,
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'app_id' => $this->appId,
                'external_user_id' => $user->getId(),
                'tags' => [
                    'role' => $user->getRole(),
                    'locale' => $user->getLocale(),
                ],
            ],
        ]);
    }

    /**
     * Remove user's device
     */
    public function unregisterDevice(string $playerId): void
    {
        $this->httpClient->delete("players/{$playerId}", [
            'headers' => [
                'Authorization' => 'Basic ' . $this->restApiKey,
            ],
            'query' => [
                'app_id' => $this->appId,
            ],
        ]);
    }
}
```

#### Notification Service Integration
```php
namespace App\Service;

use App\Entity\PickupNotification;
use App\Entity\StaffActivityAssignment;
use App\Repository\StaffActivityAssignmentRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

class NotificationService
{
    private OneSignalService $oneSignalService;
    private TranslatorInterface $translator;
    private StaffActivityAssignmentRepository $staffAssignmentRepo;

    public function notifyStaff(PickupNotification $notification): void
    {
        $activity = $notification->getActivity();
        $child = $notification->getChild();
        $familyMember = $notification->getFamilyMember();

        // Get family member relationship to child
        $relationship = $child->getFamilyMembers()
            ->filter(fn($fm) => $fm->getFamilyMember()->getId() === $familyMember->getId())
            ->first()
            ->getRelationship();

        // Find staff members assigned to this activity
        $staffAssignments = $this->staffAssignmentRepo->findBy([
            'activity' => $activity,
        ]);

        $notifiedStaff = [];
        $currentTime = new \DateTime();

        foreach ($staffAssignments as $assignment) {
            // Check if staff can receive notifications
            if (!$this->canReceiveNotification($assignment, $currentTime)) {
                continue;
            }

            $staff = $assignment->getStaff();
            $locale = $staff->getLocale();

            // Translate relationship
            $relationshipTranslated = $this->translator->trans(
                'relationship.' . strtolower($relationship),
                [],
                'messages',
                $locale
            );

            // Prepare notification content
            $title = $this->translator->trans(
                'notification.pickup_title',
                [],
                'messages',
                $locale
            );

            $message = $this->translator->trans(
                'notification.parent_arrived',
                [
                    '%familyMemberName%' => $familyMember->getFirstName() . ' ' . $familyMember->getLastName(),
                    '%relationship%' => $relationshipTranslated,
                    '%childName%' => $child->getFirstName() . ' ' . $child->getLastName(),
                ],
                'messages',
                $locale
            );

            $data = [
                'type' => 'pickup_notification',
                'notification_id' => $notification->getId(),
                'child_id' => $child->getId(),
                'activity_id' => $activity->getId(),
            ];

            // Send OneSignal notification
            try {
                $this->oneSignalService->sendToUsers(
                    [$staff->getId()],
                    $title,
                    $message,
                    $data,
                    $locale
                );
                $notifiedStaff[] = $staff;
            } catch (\Exception $e) {
                // Log error but continue notifying other staff
                // TODO: Add proper logging
            }
        }

        // Store which staff were notified
        foreach ($notifiedStaff as $staff) {
            $notification->addStaffNotified($staff);
        }
    }

    private function canReceiveNotification(
        StaffActivityAssignment $assignment,
        \DateTime $currentTime
    ): bool {
        // Check if notifications are active
        if (!$assignment->isNotificationsActive()) {
            return false;
        }

        // Check time window if set
        $startTime = $assignment->getNotificationStartTime();
        $endTime = $assignment->getNotificationEndTime();

        if ($startTime && $endTime) {
            $currentTimeOnly = $currentTime->format('H:i:s');

            if ($currentTimeOnly < $startTime->format('H:i:s') ||
                $currentTimeOnly > $endTime->format('H:i:s')) {
                return false;
            }
        }

        return true;
    }
}
```

### Frontend Integration (React)

#### OneSignal Initialization
```typescript
// services/oneSignalService.ts
import { staffService } from './staffService';

declare global {
  interface Window {
    OneSignal: any;
  }
}

export const initializeOneSignal = (appId: string): Promise<void> => {
  return new Promise((resolve) => {
    window.OneSignal = window.OneSignal || [];

    window.OneSignal.push(function() {
      window.OneSignal.init({
        appId: appId,
        notifyButton: {
          enable: false,
        },
        allowLocalhostAsSecureOrigin: true,
        promptOptions: {
          slidedown: {
            enabled: true,
            actionMessage: "We'd like to send you notifications for pickup alerts.",
            acceptButtonText: "Allow",
            cancelButtonText: "No Thanks"
          }
        }
      });

      // Register user with backend when player ID is available
      window.OneSignal.getUserId((userId: string) => {
        if (userId) {
          registerPlayerIdWithBackend(userId);
        }
      });

      // Set external user ID (from JWT token)
      const currentUser = getCurrentUser(); // Get from auth context
      if (currentUser) {
        window.OneSignal.setExternalUserId(currentUser.id);
      }

      // Listen for notifications
      window.OneSignal.on('notificationDisplay', function(event: any) {
        console.log('OneSignal notification displayed:', event);
        // Refresh notifications list
        refreshNotifications();
      });

      window.OneSignal.on('notificationDismiss', function(event: any) {
        console.log('OneSignal notification dismissed:', event);
      });

      resolve();
    });
  });
};

const registerPlayerIdWithBackend = async (playerId: string) => {
  try {
    await staffService.registerOneSignalDevice(playerId);
  } catch (error) {
    console.error('Failed to register OneSignal player ID:', error);
  }
};

const getCurrentUser = () => {
  // Get from AuthContext or localStorage
  const userJson = localStorage.getItem('user');
  return userJson ? JSON.parse(userJson) : null;
};

const refreshNotifications = () => {
  // Trigger notification refresh in NotificationContext
  window.dispatchEvent(new CustomEvent('onesignal-notification-received'));
};

export const requestNotificationPermission = async (): Promise<boolean> => {
  return new Promise((resolve) => {
    window.OneSignal.push(function() {
      window.OneSignal.showSlidedownPrompt().then(() => {
        window.OneSignal.isPushNotificationsEnabled((isEnabled: boolean) => {
          resolve(isEnabled);
        });
      });
    });
  });
};

export const checkNotificationPermission = (): Promise<boolean> => {
  return new Promise((resolve) => {
    window.OneSignal.push(function() {
      window.OneSignal.isPushNotificationsEnabled((isEnabled: boolean) => {
        resolve(isEnabled);
      });
    });
  });
};
```

#### Notification Context
```typescript
// contexts/NotificationContext.tsx
import React, { createContext, useContext, useEffect, useState } from 'react';
import { initializeOneSignal, checkNotificationPermission } from '../services/oneSignalService';
import { staffService } from '../services/staffService';
import { PickupNotification } from '../types/notification';

interface NotificationContextType {
  notifications: PickupNotification[];
  unreadCount: number;
  isInitialized: boolean;
  hasPermission: boolean;
  fetchNotifications: () => Promise<void>;
  acknowledgeNotification: (id: string) => Promise<void>;
  completeNotification: (id: string) => Promise<void>;
}

const NotificationContext = createContext<NotificationContextType | undefined>(undefined);

export const NotificationProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [notifications, setNotifications] = useState<PickupNotification[]>([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [isInitialized, setIsInitialized] = useState(false);
  const [hasPermission, setHasPermission] = useState(false);

  useEffect(() => {
    const appId = import.meta.env.VITE_ONESIGNAL_APP_ID;
    if (appId) {
      initializeOneSignal(appId).then(() => {
        setIsInitialized(true);
        checkNotificationPermission().then(setHasPermission);
      });
    }

    // Listen for new notifications
    const handleNewNotification = () => {
      fetchNotifications();
    };
    window.addEventListener('onesignal-notification-received', handleNewNotification);

    return () => {
      window.removeEventListener('onesignal-notification-received', handleNewNotification);
    };
  }, []);

  const fetchNotifications = async () => {
    try {
      const data = await staffService.getNotifications();
      setNotifications(data);
      setUnreadCount(data.filter(n => n.status === 'SENT').length);
    } catch (error) {
      console.error('Failed to fetch notifications:', error);
    }
  };

  const acknowledgeNotification = async (id: string) => {
    try {
      await staffService.acknowledgeNotification(id);
      await fetchNotifications();
    } catch (error) {
      console.error('Failed to acknowledge notification:', error);
    }
  };

  const completeNotification = async (id: string) => {
    try {
      await staffService.completeNotification(id);
      await fetchNotifications();
    } catch (error) {
      console.error('Failed to complete notification:', error);
    }
  };

  return (
    <NotificationContext.Provider
      value={{
        notifications,
        unreadCount,
        isInitialized,
        hasPermission,
        fetchNotifications,
        acknowledgeNotification,
        completeNotification,
      }}
    >
      {children}
    </NotificationContext.Provider>
  );
};

export const useNotifications = () => {
  const context = useContext(NotificationContext);
  if (!context) {
    throw new Error('useNotifications must be used within NotificationProvider');
  }
  return context;
};
```

## Notification Flow

### 1. Staff Member Setup
1. Staff logs in to the application
2. Frontend prompts for notification permission (OneSignal slidedown)
3. User grants permission
4. OneSignal generates player ID
5. Frontend sends player ID to backend via `/api/staff/onesignal/register`
6. Backend stores player ID and links it to user account
7. Backend tags user in OneSignal with external_user_id

### 2. Staff Enables Notifications
1. Staff navigates to activity settings
2. Toggles "Notifications Active" switch
3. Optionally sets time window (e.g., 8:00 AM - 6:00 PM)
4. Frontend sends PUT request to `/api/staff/activities/{id}/notifications/toggle`
5. Backend updates `StaffActivityAssignment` record

### 3. Parent Sends Notification
1. Parent clicks "I've Arrived" button for specific child
2. Frontend sends POST to `/api/family/notify` with child and activity IDs
3. Backend creates `PickupNotification` record with status SENT
4. Backend calls `NotificationService::notifyStaff()`
5. Service finds all staff assigned to activity
6. For each staff:
   - Checks if notifications are active
   - Validates current time is within allowed window
   - Translates message to staff's preferred language
   - Sends notification via OneSignal API
7. Backend records which staff were notified
8. Returns success response to parent

### 4. Staff Receives Notification
1. OneSignal delivers push notification to staff's browser/device
2. Notification shows: "[Parent Name] (Relationship) has arrived to pick up [Child Name]"
3. Staff clicks notification (opens app to notification details)
4. Or staff sees it in the app's notification list
5. Staff clicks "Acknowledge" to confirm they saw it
6. Frontend sends PUT to `/api/staff/notifications/{id}/acknowledge`
7. Backend updates notification status to ACKNOWLEDGED
8. When child is picked up, staff clicks "Complete"
9. Backend updates status to COMPLETED with timestamp and staff ID

## Notification Payload Structure

### OneSignal Notification
```json
{
  "app_id": "your-app-id",
  "include_external_user_ids": ["staff-user-uuid"],
  "headings": {
    "en": "Pickup Alert"
  },
  "contents": {
    "en": "John Doe (Grandparent) has arrived to pick up Sarah Doe"
  },
  "data": {
    "type": "pickup_notification",
    "notification_id": "notification-uuid",
    "child_id": "child-uuid",
    "activity_id": "activity-uuid"
  },
  "web_push_topic": "pickup_notification"
}
```

### Backend Response to Frontend
```json
{
  "success": true,
  "message": "Notification sent to 2 staff members",
  "notification": {
    "id": "notification-uuid",
    "status": "SENT",
    "sentAt": "2025-01-15T14:30:00Z",
    "staffNotified": [
      {
        "id": "staff-1-uuid",
        "firstName": "Jane",
        "lastName": "Smith"
      }
    ]
  }
}
```

## Error Handling

### Common Scenarios
1. **No staff available to notify**
   - Return warning to parent: "No staff currently available for notifications"
   - Still create notification record for audit trail

2. **OneSignal API failure**
   - Log error
   - Continue trying to notify other staff
   - Return partial success if some notifications sent

3. **Staff outside time window**
   - Skip silently
   - Log for analytics

4. **User not subscribed to OneSignal**
   - Check if player ID exists before sending
   - Prompt user to enable notifications

## Testing Strategy

### Backend Tests
- Test time window validation logic
- Test multiple staff notifications
- Mock OneSignal API calls
- Test translation of messages

### Frontend Tests
- Test OneSignal initialization
- Test notification permission flow
- Test handling of received notifications
- Test UI updates when notifications arrive

## Monitoring and Analytics

### Key Metrics to Track
- Notification delivery rate
- Average time between send and acknowledgment
- Staff members with disabled notifications
- Peak notification times
- Failed notification attempts

### OneSignal Dashboard
- Monitor delivery statistics
- Track user subscriptions
- View notification history
- Analyze engagement metrics

## Security Considerations

1. **Player ID Protection**: Never expose OneSignal player IDs in frontend
2. **Authorization**: Verify user can send notification for specific child
3. **Rate Limiting**: Prevent spam by limiting notifications per user/time
4. **Data in Notifications**: Don't include sensitive data in push notification payload
5. **HTTPS Required**: OneSignal requires HTTPS for web push

## Future Enhancements

1. **Sound Customization**: Different notification sounds per priority
2. **Notification Grouping**: Group multiple pickups from same parent
3. **Quiet Hours**: Global quiet hours for all activities
4. **Push Notification Templates**: Custom templates per organization
5. **SMS Fallback**: Send SMS if push notification fails
6. **Email Fallback**: Send email summary of missed notifications
