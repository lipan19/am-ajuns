# Implementation Roadmap

## Project Phases

This roadmap breaks down the implementation into manageable phases, with each phase delivering functional value. Each phase builds upon the previous one.

---

## Phase 0: Project Setup (Week 1)

### Backend Setup
- [ ] Initialize Symfony 7 project
- [ ] Configure Lando for local development (.lando.yml)
- [ ] Set up PostgreSQL database
- [ ] Configure Doctrine ORM
- [ ] Install and configure required bundles:
  - LexikJWTAuthenticationBundle
  - NelmioCorsBundle
  - Symfony Translation
  - Symfony Validator
  - Symfony Serializer
- [ ] Generate JWT keys
- [ ] Configure environment variables
- [ ] Set up project structure (Controller, Entity, Service directories)

### Frontend Setup
- [ ] Initialize Vite + React + TypeScript project
- [ ] Install Material-UI and dependencies
- [ ] Install Axios, React Router, react-i18next
- [ ] Configure Vite for proxy to backend
- [ ] Set up project structure (components, pages, services, contexts)
- [ ] Configure MUI theme
- [ ] Set up i18n with English and Romanian
- [ ] Configure environment variables

### Development Environment
- [ ] Create .lando.yml configuration
  - PHP 8.2 service
  - PostgreSQL 15 service
  - Node.js service for frontend
  - Proxy configuration
- [ ] Create docker-compose.yml (if needed as backup)
- [ ] Document local development setup in README.md
- [ ] Create .env.example files for both backend and frontend

### Version Control
- [ ] Initialize Git repository
- [ ] Create .gitignore files
- [ ] Set up initial commit
- [ ] Create development branch

**Deliverable**: Working local development environment with both backend and frontend running

---

## Phase 1: Authentication & User Management (Week 2-3)

### Backend - Authentication
- [ ] Create User entity with all fields
- [ ] Create database migration for users table
- [ ] Implement user registration endpoint
- [ ] Implement JWT login endpoint
- [ ] Implement JWT refresh token endpoint
- [ ] Implement password reset flow
- [ ] Add role-based authorization (PARENT, STAFF, ADMIN)
- [ ] Create security voters for user access control
- [ ] Write unit tests for authentication

### Frontend - Authentication
- [ ] Create AuthContext for state management
- [ ] Build Login page with Material-UI
- [ ] Build Registration page
- [ ] Build Forgot Password page
- [ ] Implement JWT token storage and refresh
- [ ] Create ProtectedRoute component
- [ ] Create role-based route guards
- [ ] Add language switcher component
- [ ] Implement logout functionality

### Database Seeding
- [ ] Create fixtures for test users (admin, staff, parents)
- [ ] Create seed command for development data

**Deliverable**: Users can register, login, and access role-based routes

---

## Phase 2: Core Entities & Admin Panel (Week 4-5)

### Backend - Core Entities
- [ ] Create Organization entity
- [ ] Create Activity entity
- [ ] Create Child entity
- [ ] Create ChildFamilyMember entity (join table)
- [ ] Create StaffActivityAssignment entity (join table)
- [ ] Create database migrations for all entities
- [ ] Set up relationships between entities
- [ ] Create repositories for all entities

### Backend - Admin Endpoints
- [ ] Implement organization CRUD endpoints
- [ ] Implement activity CRUD endpoints
- [ ] Implement user management endpoints
- [ ] Implement staff-to-activity assignment endpoints
- [ ] Implement child-to-activity assignment endpoints
- [ ] Add validation for all endpoints
- [ ] Write tests for admin endpoints

### Frontend - Admin Panel
- [ ] Create Admin layout with sidebar navigation
- [ ] Build Organization management page
- [ ] Build Activity management page (with MUI DataGrid)
- [ ] Build User management page
- [ ] Create forms for creating/editing entities
- [ ] Implement staff assignment to activities
- [ ] Implement child assignment to activities
- [ ] Add confirmation dialogs for delete actions

**Deliverable**: Admin can manage organizations, activities, users, and assignments

---

## Phase 3: Family Member Features (Week 6-7)

### Backend - Family Endpoints
- [ ] Implement get children endpoint
- [ ] Implement add child endpoint
- [ ] Implement edit child endpoint
- [ ] Implement delete child endpoint
- [ ] Implement add family member to child endpoint
- [ ] Implement remove family member from child endpoint
- [ ] Implement get activities for child endpoint
- [ ] Add authorization checks (only access own children)
- [ ] Write tests for family endpoints

### Frontend - Family Dashboard
- [ ] Create Family layout
- [ ] Build Family dashboard
- [ ] Build Children list page with Material-UI Cards
- [ ] Build Add/Edit child form with photo upload
- [ ] Build Child details page
- [ ] Implement family member management for children
- [ ] Show activities for each child
- [ ] Add confirmation dialogs

**Deliverable**: Family members can manage their children and relationships

---

## Phase 4: OneSignal Integration (Week 8)

### OneSignal Setup
- [ ] Create OneSignal account
- [ ] Create OneSignal app
- [ ] Configure Web Push settings
- [ ] Get App ID and REST API Key
- [ ] Add OneSignal SDK to frontend HTML

### Backend - OneSignal Service
- [ ] Create OneSignalService class
- [ ] Implement sendToUsers() method
- [ ] Implement registerDevice() method
- [ ] Implement unregisterDevice() method
- [ ] Add oneSignalPlayerId field to User entity
- [ ] Create migration for player ID field
- [ ] Create endpoint for registering player ID

### Frontend - OneSignal Integration
- [ ] Initialize OneSignal SDK
- [ ] Request notification permissions
- [ ] Register player ID with backend
- [ ] Set external user ID
- [ ] Add notification permission status indicator
- [ ] Create notification settings page
- [ ] Handle notification display events

### Testing
- [ ] Test notification delivery to single user
- [ ] Test notification delivery to multiple users
- [ ] Test notification with different locales
- [ ] Test player ID registration flow

**Deliverable**: OneSignal fully integrated, notifications can be sent and received

---

## Phase 5: Pickup Notification System (Week 9-10)

### Backend - Notification System
- [ ] Create PickupNotification entity
- [ ] Create database migration
- [ ] Create NotificationService class
- [ ] Implement notifyStaff() method with time window validation
- [ ] Implement acknowledgeNotification() method
- [ ] Implement completeNotification() method
- [ ] Implement cancelNotification() method
- [ ] Create family notify endpoint
- [ ] Create staff notification endpoints (get, acknowledge, complete)
- [ ] Implement translation service for notifications
- [ ] Write tests for notification logic

### Frontend - Pickup Flow
- [ ] Build "I've Arrived" button on family dashboard
- [ ] Create pickup confirmation dialog
- [ ] Build notification history page for family
- [ ] Add ability to cancel sent notifications
- [ ] Show notification status (sent, acknowledged, completed)

### Frontend - Staff Notification Handling
- [ ] Build staff notifications page
- [ ] Create notification card component
- [ ] Implement acknowledge button
- [ ] Implement complete button
- [ ] Add real-time notification listener
- [ ] Show notification badge in header
- [ ] Play sound on new notification (optional)
- [ ] Add Snackbar for new notifications

**Deliverable**: Family members can send pickup notifications, staff receives and manages them

---

## Phase 6: Staff Notification Settings (Week 11)

### Backend - Staff Settings
- [ ] Update StaffActivityAssignment entity with notification fields
- [ ] Create migration for notification settings
- [ ] Implement toggle notifications endpoint
- [ ] Implement set notification schedule endpoint
- [ ] Update notifyStaff() to respect settings
- [ ] Add validation for time windows

### Frontend - Staff Settings
- [ ] Build activity list for staff dashboard
- [ ] Add toggle switch for notifications per activity
- [ ] Add time picker for notification start/end times
- [ ] Show current notification status
- [ ] Add visual indicator when notifications are active
- [ ] Save settings to backend
- [ ] Show children assigned to each activity

**Deliverable**: Staff can control when they receive notifications per activity

---

## Phase 7: Internationalization & Polish (Week 12)

### Backend - i18n
- [ ] Create translation files for English
- [ ] Create translation files for Romanian
- [ ] Translate all API error messages
- [ ] Translate notification messages
- [ ] Test all translations

### Frontend - i18n
- [ ] Create translation files for all pages (English)
- [ ] Create translation files for all pages (Romanian)
- [ ] Implement language switcher in header
- [ ] Persist language preference
- [ ] Test all UI text is translated
- [ ] Add language selection on registration

### UI/UX Improvements
- [ ] Responsive design testing on mobile, tablet, desktop
- [ ] Loading states for all async operations
- [ ] Error handling and user feedback
- [ ] Form validation messages
- [ ] Empty states for lists
- [ ] Skeleton loaders for data fetching
- [ ] Accessibility improvements (ARIA labels, keyboard navigation)
- [ ] Add app icons and PWA manifest

**Deliverable**: Fully translated app in English and Romanian with polished UI

---

## Phase 8: Testing & Bug Fixes (Week 13)

### Backend Testing
- [ ] Unit tests for all services
- [ ] Functional tests for all endpoints
- [ ] Test notification time window logic
- [ ] Test role-based authorization
- [ ] Test edge cases

### Frontend Testing
- [ ] Component testing for critical components
- [ ] E2E testing for main user flows
- [ ] Test notification flow end-to-end
- [ ] Cross-browser testing
- [ ] Mobile device testing

### Bug Fixes
- [ ] Fix identified bugs
- [ ] Performance optimization
- [ ] Security audit
- [ ] Code cleanup and refactoring

**Deliverable**: Stable, tested application ready for deployment

---

## Phase 9: Deployment Preparation (Week 14)

### Backend Deployment
- [ ] Create production environment configuration
- [ ] Set up production database
- [ ] Configure CORS for production domain
- [ ] Set up SSL/TLS certificates
- [ ] Configure production JWT keys
- [ ] Set up logging and monitoring
- [ ] Create deployment scripts
- [ ] Database backup strategy

### Frontend Deployment
- [ ] Build production bundle
- [ ] Configure production API URL
- [ ] Set up hosting (Netlify, Vercel, or custom)
- [ ] Configure OneSignal for production domain
- [ ] Set up HTTPS
- [ ] Configure PWA for production
- [ ] Set up analytics (optional)

### Documentation
- [ ] Write deployment documentation
- [ ] Write user documentation
- [ ] Create admin guide
- [ ] Create API documentation
- [ ] Update README with production setup

**Deliverable**: Application deployed to production environment

---

## Phase 10: Launch & Iteration (Week 15+)

### Soft Launch
- [ ] Deploy to production
- [ ] Invite beta users
- [ ] Monitor performance and errors
- [ ] Gather user feedback
- [ ] Fix critical issues

### Post-Launch Features (Future)
- [ ] Multiple location/organization support
- [ ] Scheduled pickups
- [ ] Analytics dashboard for admins
- [ ] Mobile native apps (iOS/Android)
- [ ] SMS fallback notifications
- [ ] Email notifications
- [ ] Bulk operations for admin
- [ ] Export data functionality
- [ ] Advanced user permissions

---

## Development Best Practices

### Throughout All Phases
- Write clean, documented code
- Follow PSR-12 for PHP, ESLint/Prettier for TypeScript
- Commit frequently with meaningful messages
- Create pull requests for features
- Code review before merging
- Keep documentation up to date
- Test as you build
- Handle errors gracefully
- Keep performance in mind

### Git Workflow
```
main (production)
├── develop (integration)
    ├── feature/phase-1-auth
    ├── feature/phase-2-admin
    ├── feature/phase-3-family
    └── ...
```

---

## Success Criteria

After completing all phases, the application should:
- ✅ Allow family members to notify staff with one tap
- ✅ Deliver notifications in under 2 seconds
- ✅ Support multiple languages (EN, RO)
- ✅ Allow staff to control notification preferences
- ✅ Respect notification time windows
- ✅ Handle multiple family members per child
- ✅ Be mobile-responsive
- ✅ Be secure with JWT authentication
- ✅ Have comprehensive admin controls
- ✅ Be well-tested and documented

---

## Estimated Timeline

- **Total Duration**: 14-15 weeks for MVP
- **Part-time (20 hrs/week)**: ~6-7 months
- **Full-time (40 hrs/week)**: ~3-4 months

This timeline is flexible and can be adjusted based on priorities and resources.
