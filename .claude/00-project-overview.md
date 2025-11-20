# Project Overview: Parent Pickup Notification System

## Project Name
**Am Ajuns** (Romanian for "I've Arrived")

## Description
A web-based platform that enables parents to notify teachers/staff members when they arrive to pick up their children from various activities (school, daycare, sports, etc.). The system provides real-time notifications to staff members without requiring them to constantly check their devices.

## Core Requirements

### Functional Requirements
1. **User Roles**
   - Parents: Can register, link children, send arrival notifications
   - Teachers/Staff: Can receive notifications, manage children in their care
   - Admin: System configuration, user management

2. **Core Features**
   - Parent arrival notifications with one-tap interface
   - Real-time push notifications to relevant staff via OneSignal
   - Activity/class management
   - Parent-child relationships
   - Staff-activity assignments
   - Notification history and logs
   - Multi-language support (i18n)

3. **User Experience**
   - Simple, intuitive interface for quick notifications
   - Minimal clicks for parents (ideally one tap to notify)
   - Clear visual/audio alerts for staff
   - Mobile-first design
   - Language selection and persistence

### Technical Requirements

#### Backend
- **Framework**: Symfony (headless/API-only)
- **API**: RESTful architecture
- **Authentication**: JWT (JSON Web Tokens)
- **Database**: PostgreSQL or MySQL
- **Notifications**: OneSignal API integration
- **Internationalization**: Symfony Translation component

#### Frontend
- **Framework**: React
- **UI Library**: Material-UI (MUI)
- **State Management**: Context API or Redux
- **HTTP Client**: Axios
- **Routing**: React Router
- **Notifications**: OneSignal SDK
- **Internationalization**: react-i18next

#### Infrastructure
- **Development Environment**: Lando (Docker wrapper)
- **Push Notifications**: OneSignal (web push, mobile support)
- **Deployment**: Docker containers with Lando for local development
- **Version Control**: Git

## Key User Flows

### Parent Flow
1. Login → View children → Select child → Tap "I've Arrived" → Confirmation

### Staff Flow
1. Login → Dashboard showing assigned children → Receive real-time notification when parent arrives → Acknowledge/Complete pickup

### Admin Flow
1. Manage activities/classes
2. Assign staff to activities
3. Manage user accounts
4. View system analytics

## Success Metrics
- Notification delivery time < 2 seconds
- 99.9% notification delivery rate
- Simple UI: Maximum 2 taps for parent notification
- Mobile responsive on all devices
- Support for multiple languages from day one

## Initial Languages
- English (en)
- Romanian (ro)
- Additional languages can be added as needed

## Future Enhancements (Out of Scope for MVP)
- Multiple location support
- Scheduled pickups
- Delegate pickup authorization
- Analytics dashboard
- Mobile native apps (iOS/Android)
