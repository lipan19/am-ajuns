# Pickup System - MVP Documentation

## Overview

The MVP Pickup System allows parents to request pickup for their children from today's activities. Staff members assigned to activities can subscribe to notifications and view pending pickup requests.

## Features

### For Parents
- View all children's activities scheduled for today
- Request pickup (once per day per child per activity)
- Visual confirmation when pickup is requested

### For Staff
- Subscribe/unsubscribe to notifications per activity
- View pending pickup requests in real-time
- See who requested pickup and when

## Daily Cleanup

Pickup requests are automatically deleted at the end of each day to keep the system clean.

### Setting up the Cron Job

Add this to your system's crontab to run daily at 11:59 PM:

```bash
59 23 * * * cd /path/to/project && php bin/console app:cleanup-pickup-requests >> /var/log/pickup-cleanup.log 2>&1
```

Or run it manually:

```bash
php bin/console app:cleanup-pickup-requests
```

### Lando Users

If using Lando, set up a cron inside the container or run manually:

```bash
lando php bin/console app:cleanup-pickup-requests
```

## API Endpoints

### Parent Endpoints

**GET** `/api/parent/pickup/today-activities`
- Returns all children's activities for today with pickup status

**POST** `/api/parent/pickup/request`
- Body: `{ "childId": "uuid", "activityId": "uuid" }`
- Creates a pickup request (limited to once per day)

**GET** `/api/parent/pickup/my-requests`
- Returns today's pickup requests for the current parent

### Staff Endpoints

**GET** `/api/staff/activities/{activityId}/pickup/requests`
- Returns today's pickup requests for an activity

**POST** `/api/staff/activities/{activityId}/pickup/subscribe`
- Enable notifications for an activity

**POST** `/api/staff/activities/{activityId}/pickup/unsubscribe`
- Disable notifications for an activity

## Database Schema

### `pickup_requests` Table
- `id` (UUID)
- `child_id` (UUID) - FK to children
- `activity_id` (UUID) - FK to activities
- `requested_by_id` (UUID) - FK to user (parent)
- `request_date` (DATE) - Request date
- `requested_at` (TIMESTAMP) - Request timestamp
- `status` (VARCHAR) - pending, completed, cancelled
- `completed_at` (TIMESTAMP) - Nullable
- `completed_by_id` (UUID) - Nullable, FK to user (staff)

**Unique Constraint:** One request per child per activity per day

### `staff_activity_assignments` Table (Updated)
- Added `notifications_enabled` (BOOLEAN) - Default: false

## Frontend Routes

- `/parent/today-activities` - Parent: View and request pickups
- `/activities/{id}/view` - Updated with:
  - Staff: Notification toggle button
  - Staff: Pickup requests list
  - Parent: Enrollment functionality

## Future Enhancements (Post-MVP)

- OneSignal push notification integration
- Pickup completion workflow
- Historical pickup data
- Analytics and reporting
- Arrival tracking
- Pickup confirmation/signatures

