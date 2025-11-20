# Backend Architecture: Symfony REST API

## Technology Stack
- **Framework**: Symfony 7.x (latest stable)
- **PHP Version**: 8.2+
- **Database**: PostgreSQL 15+
- **Authentication**: LexikJWTAuthenticationBundle
- **API Style**: Native Symfony controllers (RESTful)
- **ORM**: Doctrine ORM

## Project Structure

```
backend/
├── config/              # Configuration files
│   ├── packages/        # Bundle configurations
│   ├── routes/          # API routes
│   └── services.yaml    # Service container
├── src/
│   ├── Controller/      # API Controllers
│   │   ├── Auth/
│   │   ├── Parent/
│   │   ├── Staff/
│   │   └── Admin/
│   ├── Entity/          # Doctrine entities
│   ├── Repository/      # Database repositories
│   ├── Service/         # Business logic services
│   │   ├── NotificationService.php
│   │   └── OneSignalService.php
│   ├── Security/        # Security voters, authenticators
│   ├── DTO/             # Data Transfer Objects
│   └── EventListener/   # Event subscribers
├── translations/        # Translation files
│   ├── messages.en.yaml
│   └── messages.ro.yaml
├── migrations/          # Database migrations
└── tests/              # Unit and functional tests
```

## Core Entities

### User
```php
- id: uuid
- email: string (unique)
- password: string (hashed)
- firstName: string
- lastName: string
- phone: string
- role: enum (PARENT, STAFF, ADMIN)
- locale: string (en, ro, etc.)
- oneSignalPlayerId: string (nullable)
- isActive: boolean
- createdAt: datetime
- updatedAt: datetime
```

### Child
```php
- id: uuid
- firstName: string
- lastName: string
- dateOfBirth: date
- photoUrl: string (nullable)
- familyMembers: ChildFamilyMember[] (OneToMany)
- activities: Activity[] (ManyToMany)
- createdAt: datetime
- updatedAt: datetime
```

### ChildFamilyMember (Join table with additional data)
```php
- id: uuid
- child: Child (ManyToOne)
- familyMember: User (ManyToOne)
- relationship: enum (PARENT, GRANDPARENT, GUARDIAN, AUTHORIZED_PERSON, OTHER)
- canPickup: boolean (default true)
- isPrimary: boolean (default false)
- createdAt: datetime
- updatedAt: datetime
- UNIQUE(child_id, family_member_id)
```

### Activity
```php
- id: uuid
- name: string
- description: text
- location: string
- organization: Organization (ManyToOne)
- staffAssignments: StaffActivityAssignment[] (OneToMany)
- children: Child[] (ManyToMany)
- schedule: json (days, times)
- isActive: boolean
- createdAt: datetime
- updatedAt: datetime
```

### StaffActivityAssignment (Join table with notification settings)
```php
- id: uuid
- staff: User (ManyToOne)
- activity: Activity (ManyToOne)
- isNotificationsActive: boolean (default false)
- notificationStartTime: time (nullable, e.g., "08:00")
- notificationEndTime: time (nullable, e.g., "18:00")
- assignedAt: datetime
- updatedAt: datetime
- UNIQUE(staff_id, activity_id)
```

### Organization
```php
- id: uuid
- name: string
- address: string
- phone: string
- email: string
- admin: User (ManyToOne)
- activities: Activity[] (OneToMany)
- createdAt: datetime
- updatedAt: datetime
```

### PickupNotification
```php
- id: uuid
- familyMember: User (ManyToOne) - person picking up
- child: Child (ManyToOne)
- activity: Activity (ManyToOne)
- staffNotified: User[] (ManyToMany) - staff who received notification
- status: enum (SENT, ACKNOWLEDGED, COMPLETED, CANCELLED)
- location: json (lat, lng) - optional
- notes: text (nullable)
- sentAt: datetime
- acknowledgedAt: datetime (nullable)
- acknowledgedBy: User (nullable)
- completedAt: datetime (nullable)
- completedBy: User (nullable)
```

## API Endpoints

### Authentication (`/api/auth`)
- `POST /register` - Register new user
- `POST /login` - Login and get JWT token
- `POST /refresh` - Refresh JWT token
- `POST /logout` - Logout (invalidate token)
- `POST /forgot-password` - Request password reset
- `POST /reset-password` - Reset password with token

### Family Member Endpoints (`/api/family`)
- `GET /children` - Get all children for logged-in family member
- `POST /children` - Add a new child
- `PUT /children/{id}` - Update child information
- `DELETE /children/{id}` - Remove child (only if primary)
- `POST /children/{id}/family-members` - Add family member to child
- `DELETE /children/{childId}/family-members/{memberId}` - Remove family member
- `GET /children/{id}/activities` - Get activities for a child
- `POST /notify` - Send pickup notification
- `GET /notifications` - Get notification history
- `PUT /notifications/{id}/cancel` - Cancel a notification

### Staff Endpoints (`/api/staff`)
- `GET /activities` - Get assigned activities
- `GET /activities/{id}` - Get activity details
- `GET /activities/{id}/children` - Get children in an activity
- `PUT /activities/{id}/notifications/toggle` - Toggle notifications on/off
- `PUT /activities/{id}/notifications/schedule` - Set notification time window
- `GET /notifications` - Get incoming notifications
- `PUT /notifications/{id}/acknowledge` - Acknowledge notification
- `PUT /notifications/{id}/complete` - Mark pickup as completed
- `POST /onesignal/register` - Register OneSignal player ID

### Admin Endpoints (`/api/admin`)
- `GET /users` - List all users
- `POST /users` - Create user
- `PUT /users/{id}` - Update user
- `DELETE /users/{id}` - Delete user
- `GET /activities` - List all activities
- `POST /activities` - Create activity
- `PUT /activities/{id}` - Update activity
- `DELETE /activities/{id}` - Delete activity
- `POST /activities/{id}/assign-staff` - Assign staff to activity
- `PUT /activities/{id}/staff/{staffId}` - Update staff assignment settings
- `DELETE /activities/{id}/staff/{staffId}` - Remove staff from activity
- `POST /activities/{id}/assign-children` - Assign children to activity
- `GET /organizations` - List organizations
- `POST /organizations` - Create organization
- `GET /statistics` - Get system statistics

## Services

### OneSignalService
```php
- sendNotification(User[] $recipients, array $data, string $locale)
- registerDevice(User $user, string $playerId)
- unregisterDevice(User $user)
```

### NotificationService
```php
- notifyStaff(PickupNotification $notification): void
  // Checks staff notification settings (active status and time window)
  // Only sends to staff with active notifications within allowed time
- acknowledgeNotification(PickupNotification $notification, User $staff): void
- completeNotification(PickupNotification $notification, User $staff): void
- cancelNotification(PickupNotification $notification): void
- canReceiveNotification(StaffActivityAssignment $assignment): bool
  // Validates if current time is within notification window
```

### TranslationService
```php
- translateMessage(string $key, array $parameters, string $locale): string
- getAvailableLocales(): array
```

## Business Logic

### Notification Flow
1. Family member sends "I've arrived" notification
2. System validates:
   - Family member is authorized to pick up child
   - Child is enrolled in the activity
   - Activity is active
3. System finds all staff assigned to activity
4. For each staff member:
   - Check if notifications are active (`isNotificationsActive = true`)
   - Check if current time is within notification window
   - If both conditions met, send OneSignal notification
5. Log all staff who were notified
6. Create PickupNotification record with status SENT

### Staff Notification Settings
- Staff can toggle notifications on/off per activity
- Staff can set time window (e.g., 08:00 - 18:00)
- If no time window set, notifications allowed 24/7 when active
- Time validation uses activity's timezone or server timezone

## Security

### JWT Configuration
- Access token lifetime: 1 hour
- Refresh token lifetime: 7 days
- Token stored in HTTP-only cookie (recommended) or localStorage
- Token includes: user ID, email, role, locale

### Authorization Rules
- Use Symfony Security Voters for fine-grained access control
- Role hierarchy: ADMIN > STAFF > PARENT
- Family members can only notify for children they're linked to
- Family members can only see children they're linked to
- Staff can only see activities they're assigned to
- Staff can only manage notifications for their own assignments

## Internationalization (i18n)

### Translation Files Structure
```yaml
# translations/messages.en.yaml
notification:
  parent_arrived: "%familyMemberName% (%relationship%) has arrived to pick up %childName%"
  pickup_acknowledged: "Pickup acknowledged by %staffName%"
  pickup_completed: "Pickup completed by %staffName%"
relationship:
  parent: "Parent"
  grandparent: "Grandparent"
  guardian: "Guardian"
  authorized_person: "Authorized Person"

# translations/messages.ro.yaml
notification:
  parent_arrived: "%familyMemberName% (%relationship%) a ajuns să ia pe %childName%"
  pickup_acknowledged: "Ridicare confirmată de %staffName%"
  pickup_completed: "Ridicare finalizată de %staffName%"
relationship:
  parent: "Părinte"
  grandparent: "Bunic"
  guardian: "Tutore"
  authorized_person: "Persoană Autorizată"
```

### API Response Translation
- Accept `Accept-Language` header for request-based locale
- User's preferred locale stored in database (fallback)
- Notifications sent in recipient's preferred language
- Error messages and validation errors translated

## Required Symfony Bundles

```bash
composer require symfony/orm-pack
composer require symfony/security-bundle
composer require lexik/jwt-authentication-bundle
composer require symfony/translation
composer require symfony/validator
composer require symfony/serializer-pack
composer require nelmio/cors-bundle
composer require symfony/mailer
composer require symfony/uid
composer require guzzlehttp/guzzle  # For OneSignal API
```

## Environment Variables

```env
DATABASE_URL=postgresql://user:pass@database:5432/amajuns?serverVersion=15
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=your_passphrase
ONESIGNAL_APP_ID=your_app_id
ONESIGNAL_REST_API_KEY=your_api_key
CORS_ALLOW_ORIGIN=^https?://(localhost|127\.0\.0\.1)(:[0-9]+)?$
APP_TIMEZONE=Europe/Bucharest
```

## Database Migrations Strategy
- Use Doctrine migrations for all schema changes
- Version control all migration files
- Include seed data for development/testing
- Separate migrations for structure vs data

## Testing Strategy
- Unit tests for services and business logic
- Functional tests for API endpoints
- Use PHPUnit and Symfony test framework
- Mock OneSignal API calls in tests
- Test notification time window logic thoroughly
- Fixtures for test data with various relationships
