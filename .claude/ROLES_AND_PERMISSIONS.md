# Roles and Permissions System

## Overview
The Am Ajuns project implements a comprehensive role-based access control (RBAC) system with multiple user roles, each with specific permissions.

## User Roles

### 1. ROLE_PARENT
**Description**: Regular parents/guardians who will use the app to notify staff when they arrive for pickup.

**Permissions**:
- View their own children
- Manage their children's information
- Send pickup notifications
- View their notification history
- Manage family member relationships for their children

**Access Level**: Limited to their own data only

---

### 2. ROLE_STAFF
**Description**: Staff members (teachers, coordinators) who receive pickup notifications.

**Permissions**:
- View activities they are assigned to
- Receive pickup notifications for their activities
- Acknowledge and complete notifications
- Manage notification preferences (active/inactive, time windows)
- View children enrolled in their activities

**Access Level**: Limited to their assigned activities

---

### 3. ROLE_ORGANIZATION_ADMIN
**Description**: Administrators of specific organizations who can manage their own organization's data.

**Permissions**:
- **Organizations**: View, edit, and delete organizations where they are the admin
- **Activities**: Create, view, edit, delete activities within their organizations
- **Children**: Manage children enrolled in their organization's activities
- **Staff Assignments**: Assign staff to activities within their organization
- **User Management**: Manage users within their organization

**Access Level**: 
- ✅ Can manage their own organizations
- ❌ Cannot see or manage other organizations
- ✅ Can only set themselves as admin when creating organizations
- ❌ Cannot change organization admin to another user

**Dashboard**: Shows "Organization Administrator - You can manage your own organizations"

---

### 4. ROLE_ADMIN
**Description**: System-wide administrators with full access to all features and data across all organizations.

**Permissions**:
- **Full System Access**: Can manage ALL organizations, activities, users, and data
- **Organizations**: Create, view, edit, delete any organization
- **Can Set Any Admin**: Can assign any user as admin when creating/editing organizations
- **User Management**: Create, edit, delete, promote/demote any user
- **System Configuration**: Access to system-wide settings

**Access Level**: Unlimited - can access and modify all data

**Dashboard**: Shows "Administrator - General Administrator - You have full access to all organizations"

---

## Authorization Matrix

| Feature | ROLE_PARENT | ROLE_STAFF | ROLE_ORGANIZATION_ADMIN | ROLE_ADMIN |
|---------|-------------|------------|-------------------------|------------|
| View own children | ✅ | ❌ | ✅ (in org) | ✅ (all) |
| Manage children | ✅ (own) | ❌ | ✅ (in org) | ✅ (all) |
| Send notifications | ✅ | ❌ | ❌ | ❌ |
| Receive notifications | ❌ | ✅ | ❌ | ❌ |
| Manage staff assignments | ❌ | ❌ | ✅ (in org) | ✅ (all) |
| View organizations | ❌ | ❌ | ✅ (own only) | ✅ (all) |
| Create organizations | ❌ | ❌ | ✅ (self as admin) | ✅ (any admin) |
| Edit organizations | ❌ | ❌ | ✅ (own only) | ✅ (all) |
| Delete organizations | ❌ | ❌ | ✅ (own only) | ✅ (all) |
| Manage activities | ❌ | ❌ | ✅ (in org) | ✅ (all) |
| System settings | ❌ | ❌ | ❌ | ✅ |

---

## Implementation Details

### Backend Authorization

#### 1. Security Voter (OrganizationVoter)
Location: `/backend/src/Security/Voter/OrganizationVoter.php`

Implements fine-grained permission checks:
- `ORGANIZATION_VIEW` - Can view organization details
- `ORGANIZATION_EDIT` - Can edit organization
- `ORGANIZATION_DELETE` - Can delete organization

**Logic**:
```php
// General admins can do everything
if (in_array('ROLE_ADMIN', $user->getRoles())) {
    return true;
}

// Organization admins can only manage their own organizations
if (in_array('ROLE_ORGANIZATION_ADMIN', $user->getRoles())) {
    return $organization->getAdmin()->getId() === $user->getId();
}

return false;
```

#### 2. Controller Authorization
Location: `/backend/src/Controller/Admin/OrganizationController.php`

Each endpoint checks:
```php
// Check if user has admin access
if (!in_array('ROLE_ADMIN', $user->getRoles()) && 
    !in_array('ROLE_ORGANIZATION_ADMIN', $user->getRoles())) {
    return $this->json(['success' => false, 'message' => 'Access denied'], 403);
}

// Then use voter for specific organization
$this->denyAccessUnlessGranted('ORGANIZATION_VIEW', $organization);
```

#### 3. Repository Filtering
Location: `/backend/src/Repository/OrganizationRepository.php`

Method: `findAccessibleByUser(User $user)`
- ROLE_ADMIN → Returns all organizations
- ROLE_ORGANIZATION_ADMIN → Returns only organizations where user is admin
- Others → Returns empty array

---

### Frontend Authorization

#### 1. Protected Routes
Location: `/frontend/src/components/ProtectedRoute.tsx`

```typescript
// Check if admin role is required
if (requireAdmin) {
    const hasAdminAccess = 
        user?.roles?.includes('ROLE_ADMIN') || 
        user?.roles?.includes('ROLE_ORGANIZATION_ADMIN');
    if (!hasAdminAccess) {
        return <Navigate to="/unauthorized" replace />;
    }
}
```

#### 2. Conditional UI Rendering
- General Admin sees: "You have full access to all organizations"
- Organization Admin sees: "You can manage your own organizations"
- Admin user info is displayed but not editable for organization admins

---

## Registration

Users can self-register with these roles via the registration form:
- ✅ `ROLE_PARENT` (default) - For parents/guardians
- ✅ `ROLE_STAFF` - For teachers/coordinators
- ✅ `ROLE_ORGANIZATION_ADMIN` - For school/organization administrators

`ROLE_ADMIN` (General System Administrator) can only be assigned manually by system administrators through database update or admin panel.

### Registration Flow

**Frontend** (`/frontend/src/pages/Register.tsx`):
- Dropdown with three options: Parent, Staff, Organization Administrator
- When Organization Administrator is selected, user will be able to create and manage their own organizations after registration

**Backend** (`/backend/src/DTO/Auth/RegisterRequest.php`):
- Validates role is one of: `ROLE_PARENT`, `ROLE_STAFF`, `ROLE_ORGANIZATION_ADMIN`
- Automatically grants appropriate permissions based on selected role

---

## Example Use Cases

### Use Case 1: Multi-School District
A school district has multiple schools:

1. **District Admin** (ROLE_ADMIN)
   - Creates all schools as organizations
   - Assigns a principal to each school as ROLE_ORGANIZATION_ADMIN
   - Has visibility and control over all schools

2. **School Principals** (ROLE_ORGANIZATION_ADMIN)
   - Manage only their own school
   - Create activities (classes, after-school programs)
   - Assign teachers to activities
   - Enroll children
   - Cannot see or manage other schools

3. **Teachers** (ROLE_STAFF)
   - See only their assigned activities
   - Receive notifications for their classes
   - Manage notification preferences

4. **Parents** (ROLE_PARENT)
   - See only their children
   - Send pickup notifications

### Use Case 2: Sports Club
A regional sports club with multiple locations:

1. **Club Director** (ROLE_ADMIN)
   - Oversees all locations
   - Sets up each location as an organization

2. **Location Managers** (ROLE_ORGANIZATION_ADMIN)
   - Manage their location only
   - Schedule activities
   - Manage coaches

3. **Coaches** (ROLE_STAFF)
   - Receive notifications for their teams

4. **Parents** (ROLE_PARENT)
   - Notify when arriving for practice

---

## Security Considerations

### 1. Role Assignment
- ✅ Users can self-register as PARENT, STAFF, or ORGANIZATION_ADMIN
- ❌ ROLE_ADMIN must be assigned manually by system administrators
- ✅ Organization admins cannot escalate to general admin

### 2. Data Isolation
- ✅ Organization admins can ONLY access their own organizations
- ✅ Voter pattern prevents unauthorized access even if user knows the UUID
- ✅ Repository methods filter data based on user role

### 3. Admin Reassignment
- ✅ General admins can change organization admin to any user
- ❌ Organization admins cannot change admin to someone else
- ✅ When organization admin is changed, old admin loses access

### 4. Cascade Effects
- ⚠️ Deleting an organization deletes all its activities
- ⚠️ Deleting an activity removes all staff assignments and child enrollments
- ⚠️ Organization admins can delete their own organization

---

## Future Enhancements

Potential future roles and features:

1. **ROLE_SUPER_ADMIN** - System maintenance and configuration
2. **ROLE_AUDITOR** - Read-only access for compliance monitoring
3. **ROLE_SUPPORT** - Limited access for customer support
4. **Fine-grained permissions** - Custom permission sets per user
5. **Multi-organization admin** - Users who admin multiple organizations
6. **Delegated permissions** - Organization admins granting limited permissions to others

---

## Testing Authorization

### Backend Tests
Test that:
- General admins can access all organizations
- Organization admins can only access their own organizations
- Organization admins cannot access others' organizations
- Voters properly deny unauthorized access

### Frontend Tests
Test that:
- Protected routes properly check for ROLE_ORGANIZATION_ADMIN
- UI shows correct messaging based on role
- Admin field is disabled for organization admins

---

## API Behavior Examples

### List Organizations

**General Admin (ROLE_ADMIN)**:
```bash
GET /api/admin/organizations
Returns: All organizations in the system
```

**Organization Admin (ROLE_ORGANIZATION_ADMIN)**:
```bash
GET /api/admin/organizations
Returns: Only organizations where they are the admin
```

### Create Organization

**General Admin**:
```json
POST /api/admin/organizations
{
  "name": "School A",
  "adminId": "any-user-uuid"  // Can set anyone as admin
}
```

**Organization Admin**:
```json
POST /api/admin/organizations
{
  "name": "School B",
  "adminId": "their-own-uuid"  // Must be themselves
}
```

### Edit Organization

**General Admin**: Can change admin to anyone
**Organization Admin**: Cannot change admin field (or can only set to themselves)

---

## Summary

The role system provides:
- ✅ Clear separation of concerns
- ✅ Data isolation between organizations
- ✅ Flexibility for different deployment scenarios
- ✅ Security through voter pattern and role checks
- ✅ Scalability for multi-tenant scenarios

General Admins have full system access, while Organization Admins have scoped access to their own organizations, providing the perfect balance for multi-organization deployments.

