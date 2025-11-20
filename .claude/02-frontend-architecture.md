# Frontend Architecture: React with Material-UI

## Technology Stack
- **Framework**: React 18+
- **Language**: TypeScript
- **UI Library**: Material-UI (MUI) v5+
- **State Management**: React Context API + useReducer (or Redux Toolkit if needed)
- **Routing**: React Router v6
- **HTTP Client**: Axios
- **Internationalization**: react-i18next
- **Notifications**: OneSignal Web SDK
- **Form Management**: React Hook Form + Yup validation
- **Build Tool**: Vite
- **Package Manager**: npm or yarn

## Project Structure

```
frontend/
├── public/
│   ├── locales/              # Translation files
│   │   ├── en/
│   │   │   └── translation.json
│   │   └── ro/
│   │       └── translation.json
│   ├── OneSignalSDKWorker.js
│   └── manifest.json         # PWA manifest
├── src/
│   ├── assets/               # Images, fonts, etc.
│   ├── components/           # Reusable components
│   │   ├── common/
│   │   │   ├── Button.tsx
│   │   │   ├── LoadingSpinner.tsx
│   │   │   └── ConfirmDialog.tsx
│   │   ├── layout/
│   │   │   ├── Header.tsx
│   │   │   ├── Sidebar.tsx
│   │   │   └── Layout.tsx
│   │   └── notifications/
│   │       ├── NotificationCard.tsx
│   │       └── NotificationBadge.tsx
│   ├── contexts/             # React contexts
│   │   ├── AuthContext.tsx
│   │   ├── NotificationContext.tsx
│   │   └── LanguageContext.tsx
│   ├── hooks/                # Custom hooks
│   │   ├── useAuth.ts
│   │   ├── useNotifications.ts
│   │   └── useApi.ts
│   ├── pages/                # Page components
│   │   ├── auth/
│   │   │   ├── Login.tsx
│   │   │   ├── Register.tsx
│   │   │   └── ForgotPassword.tsx
│   │   ├── family/
│   │   │   ├── Dashboard.tsx
│   │   │   ├── ChildrenList.tsx
│   │   │   ├── ChildDetails.tsx
│   │   │   ├── AddChild.tsx
│   │   │   └── NotifyPickup.tsx
│   │   ├── staff/
│   │   │   ├── Dashboard.tsx
│   │   │   ├── ActivityList.tsx
│   │   │   ├── ActivityDetails.tsx
│   │   │   ├── NotificationSettings.tsx
│   │   │   └── IncomingNotifications.tsx
│   │   └── admin/
│   │       ├── Dashboard.tsx
│   │       ├── UserManagement.tsx
│   │       ├── ActivityManagement.tsx
│   │       └── Statistics.tsx
│   ├── services/             # API services
│   │   ├── api.ts           # Axios instance
│   │   ├── authService.ts
│   │   ├── familyService.ts
│   │   ├── staffService.ts
│   │   ├── adminService.ts
│   │   └── oneSignalService.ts
│   ├── types/                # TypeScript interfaces
│   │   ├── user.ts
│   │   ├── child.ts
│   │   ├── activity.ts
│   │   └── notification.ts
│   ├── utils/                # Utility functions
│   │   ├── constants.ts
│   │   ├── validators.ts
│   │   └── formatters.ts
│   ├── i18n.ts              # i18next configuration
│   ├── theme.ts             # MUI theme customization
│   ├── App.tsx
│   └── main.tsx
├── .env.example
├── package.json
├── tsconfig.json
└── vite.config.ts
```

## Core Types/Interfaces

### User Types
```typescript
enum UserRole {
  PARENT = 'PARENT',
  STAFF = 'STAFF',
  ADMIN = 'ADMIN'
}

enum Relationship {
  PARENT = 'PARENT',
  GRANDPARENT = 'GRANDPARENT',
  GUARDIAN = 'GUARDIAN',
  AUTHORIZED_PERSON = 'AUTHORIZED_PERSON',
  OTHER = 'OTHER'
}

interface User {
  id: string;
  email: string;
  firstName: string;
  lastName: string;
  phone: string;
  role: UserRole;
  locale: string;
  isActive: boolean;
  createdAt: string;
}

interface ChildFamilyMember {
  id: string;
  familyMember: User;
  relationship: Relationship;
  canPickup: boolean;
  isPrimary: boolean;
}

interface Child {
  id: string;
  firstName: string;
  lastName: string;
  dateOfBirth: string;
  photoUrl?: string;
  familyMembers: ChildFamilyMember[];
  activities: Activity[];
}

interface Activity {
  id: string;
  name: string;
  description: string;
  location: string;
  schedule: any; // JSON
  isActive: boolean;
}

interface StaffActivityAssignment {
  id: string;
  staff: User;
  activity: Activity;
  isNotificationsActive: boolean;
  notificationStartTime?: string;
  notificationEndTime?: string;
}

enum NotificationStatus {
  SENT = 'SENT',
  ACKNOWLEDGED = 'ACKNOWLEDGED',
  COMPLETED = 'COMPLETED',
  CANCELLED = 'CANCELLED'
}

interface PickupNotification {
  id: string;
  familyMember: User;
  child: Child;
  activity: Activity;
  status: NotificationStatus;
  notes?: string;
  sentAt: string;
  acknowledgedAt?: string;
  acknowledgedBy?: User;
  completedAt?: string;
  completedBy?: User;
}
```

## State Management

### AuthContext
```typescript
interface AuthState {
  user: User | null;
  token: string | null;
  isAuthenticated: boolean;
  isLoading: boolean;
}

interface AuthContextType extends AuthState {
  login: (email: string, password: string) => Promise<void>;
  logout: () => void;
  register: (userData: RegisterData) => Promise<void>;
  updateLocale: (locale: string) => Promise<void>;
}
```

### NotificationContext
```typescript
interface NotificationState {
  notifications: PickupNotification[];
  unreadCount: number;
  isInitialized: boolean;
}

interface NotificationContextType extends NotificationState {
  fetchNotifications: () => Promise<void>;
  acknowledgeNotification: (id: string) => Promise<void>;
  completeNotification: (id: string) => Promise<void>;
  initializeOneSignal: () => Promise<void>;
}
```

## Key Pages and Features

### Family Member Dashboard
- Quick access to all children
- One-tap "I've Arrived" button for each child/activity combination
- Recent notification history
- Material-UI Cards for children, FAB for quick actions

### Staff Dashboard
- List of assigned activities with toggle switches
- Real-time incoming notifications
- Notification settings per activity (time windows)
- Material-UI Switch, TimePicker, Snackbar for notifications

### Admin Dashboard
- User management (CRUD)
- Activity management
- Staff-activity assignments
- System statistics
- Material-UI DataGrid, Dialog modals

## Routing Structure

```typescript
/                           → Landing/Login page
/login                      → Login page
/register                   → Registration
/forgot-password            → Password recovery

/family                     → Family member layout
  /dashboard                → Dashboard
  /children                 → Children list
  /children/add             → Add child
  /children/:id             → Child details
  /children/:id/notify      → Send pickup notification
  /notifications            → Notification history

/staff                      → Staff layout
  /dashboard                → Dashboard
  /activities               → Activity list
  /activities/:id           → Activity details
  /activities/:id/settings  → Notification settings
  /notifications            → Incoming notifications

/admin                      → Admin layout
  /dashboard                → Dashboard
  /users                    → User management
  /activities               → Activity management
  /organizations            → Organization management
  /statistics               → Statistics
```

## Material-UI Components Usage

### Key Components to Use
- **AppBar & Toolbar** - Navigation header
- **Drawer** - Sidebar navigation
- **Card & CardContent** - Content containers
- **Button & IconButton** - Actions
- **TextField** - Form inputs
- **Select & Autocomplete** - Dropdowns
- **Switch & Checkbox** - Toggles
- **Dialog** - Modals and confirmations
- **Snackbar & Alert** - Notifications and feedback
- **Badge** - Notification counters
- **Chip** - Tags and status indicators
- **Avatar** - User/child photos
- **List & ListItem** - Lists of items
- **Grid & Stack** - Layout
- **FAB (Floating Action Button)** - Primary actions
- **TimePicker** (from @mui/x-date-pickers) - Time selection

### Theme Customization
```typescript
const theme = createTheme({
  palette: {
    primary: {
      main: '#1976d2', // Blue
    },
    secondary: {
      main: '#dc004e', // Pink
    },
  },
  typography: {
    fontFamily: 'Roboto, Arial, sans-serif',
  },
  components: {
    MuiButton: {
      styleOverrides: {
        root: {
          borderRadius: 8,
        },
      },
    },
  },
});
```

## Internationalization (i18n)

### Translation File Structure
```json
// public/locales/en/translation.json
{
  "common": {
    "submit": "Submit",
    "cancel": "Cancel",
    "save": "Save",
    "delete": "Delete"
  },
  "auth": {
    "login": "Login",
    "register": "Register",
    "email": "Email",
    "password": "Password"
  },
  "family": {
    "iHaveArrived": "I've Arrived",
    "myChildren": "My Children",
    "notifyPickup": "Notify Pickup"
  },
  "staff": {
    "myActivities": "My Activities",
    "notificationsActive": "Notifications Active",
    "setTimeWindow": "Set Time Window"
  },
  "notification": {
    "parentArrived": "{{familyMemberName}} ({{relationship}}) has arrived to pick up {{childName}}",
    "acknowledge": "Acknowledge",
    "complete": "Complete"
  },
  "relationship": {
    "PARENT": "Parent",
    "GRANDPARENT": "Grandparent",
    "GUARDIAN": "Guardian",
    "AUTHORIZED_PERSON": "Authorized Person"
  }
}
```

### Usage in Components
```typescript
import { useTranslation } from 'react-i18next';

const MyComponent = () => {
  const { t, i18n } = useTranslation();

  const changeLanguage = (lang: string) => {
    i18n.changeLanguage(lang);
  };

  return <Button>{t('family.iHaveArrived')}</Button>;
};
```

## OneSignal Integration

### Initialization
```typescript
// In App.tsx or NotificationContext
useEffect(() => {
  window.OneSignal = window.OneSignal || [];
  OneSignal.push(function() {
    OneSignal.init({
      appId: import.meta.env.VITE_ONESIGNAL_APP_ID,
      notifyButton: {
        enable: false,
      },
      allowLocalhostAsSecureOrigin: true,
    });

    OneSignal.getUserId((userId) => {
      if (userId) {
        // Send userId to backend
        registerOneSignalDevice(userId);
      }
    });
  });
}, []);
```

### Handling Notifications
```typescript
OneSignal.push(function() {
  OneSignal.on('notificationDisplay', function(event) {
    console.log('Notification displayed:', event);
  });

  OneSignal.on('notificationDismiss', function(event) {
    console.log('Notification dismissed:', event);
  });
});
```

## API Service Layer

### Axios Configuration
```typescript
// services/api.ts
import axios from 'axios';

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: {
    'Content-Type': 'application/json',
  },
});

// Request interceptor for JWT token
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token');
  const locale = localStorage.getItem('locale') || 'en';

  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  config.headers['Accept-Language'] = locale;

  return config;
});

// Response interceptor for error handling
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      // Handle unauthorized
      localStorage.removeItem('token');
      window.location.href = '/login';
    }
    return Promise.reject(error);
  }
);

export default api;
```

## Progressive Web App (PWA)

### Manifest Configuration
```json
{
  "name": "Am Ajuns",
  "short_name": "AmAjuns",
  "description": "Parent pickup notification system",
  "start_url": "/",
  "display": "standalone",
  "background_color": "#ffffff",
  "theme_color": "#1976d2",
  "icons": [
    {
      "src": "/icon-192.png",
      "sizes": "192x192",
      "type": "image/png"
    },
    {
      "src": "/icon-512.png",
      "sizes": "512x512",
      "type": "image/png"
    }
  ]
}
```

## Environment Variables

```env
VITE_API_URL=http://localhost:8000/api
VITE_ONESIGNAL_APP_ID=your_onesignal_app_id
```

## Key Dependencies

```json
{
  "dependencies": {
    "react": "^18.2.0",
    "react-dom": "^18.2.0",
    "react-router-dom": "^6.20.0",
    "@mui/material": "^5.15.0",
    "@mui/icons-material": "^5.15.0",
    "@mui/x-date-pickers": "^6.18.0",
    "@emotion/react": "^11.11.0",
    "@emotion/styled": "^11.11.0",
    "axios": "^1.6.0",
    "react-i18next": "^13.5.0",
    "i18next": "^23.7.0",
    "react-hook-form": "^7.49.0",
    "yup": "^1.3.0",
    "date-fns": "^3.0.0"
  },
  "devDependencies": {
    "@types/react": "^18.2.0",
    "@types/react-dom": "^18.2.0",
    "@vitejs/plugin-react": "^4.2.0",
    "typescript": "^5.3.0",
    "vite": "^5.0.0",
    "vite-plugin-pwa": "^0.17.0"
  }
}
```

## Responsive Design Strategy
- Mobile-first approach
- Breakpoints: xs (mobile), sm (tablet), md (desktop)
- Use MUI Grid and Stack for responsive layouts
- Test on various screen sizes
- Touch-friendly buttons and spacing (minimum 44x44px tap targets)

## Performance Optimization
- Code splitting with React.lazy()
- Memoization with React.memo() and useMemo()
- Virtual scrolling for long lists
- Image optimization and lazy loading
- Service worker caching for offline support
