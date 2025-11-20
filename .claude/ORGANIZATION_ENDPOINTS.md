# Organization CRUD Endpoints - Documentation

## Overview
This document describes the Organization management endpoints that have been implemented. These endpoints allow administrators to create, read, update, and delete organizations in the system.

## Authentication & Authorization
- **Required Role**: `ROLE_ADMIN`
- **Authentication**: JWT Bearer token required
- **Base URL**: `/api/admin/organizations`

All endpoints require a valid JWT token with `ROLE_ADMIN` role. Any attempt to access without proper authentication will result in:
- `401 Unauthorized` - No token or invalid token
- `403 Forbidden` - Valid token but insufficient permissions (not an admin)

## Endpoints

### 1. List All Organizations
**GET** `/api/admin/organizations`

Returns a list of all organizations in the system.

**Request Headers**:
```
Authorization: Bearer {your-jwt-token}
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": [
    {
      "id": "uuid",
      "name": "Springfield Elementary",
      "address": "123 Main St, Springfield",
      "phone": "+1234567890",
      "email": "info@springfield.edu",
      "admin": {
        "id": "uuid",
        "email": "admin@example.com",
        "firstName": "John",
        "lastName": "Doe",
        "roles": ["ROLE_ADMIN"],
        ...
      },
      "createdAt": "2025-11-20T12:00:00+00:00",
      "updatedAt": "2025-11-20T12:00:00+00:00"
    }
  ]
}
```

---

### 2. Get Single Organization
**GET** `/api/admin/organizations/{id}`

Retrieves a single organization by its UUID.

**URL Parameters**:
- `id` (UUID) - The organization's unique identifier

**Request Headers**:
```
Authorization: Bearer {your-jwt-token}
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "id": "uuid",
    "name": "Springfield Elementary",
    "address": "123 Main St, Springfield",
    "phone": "+1234567890",
    "email": "info@springfield.edu",
    "admin": { ... },
    "createdAt": "2025-11-20T12:00:00+00:00",
    "updatedAt": "2025-11-20T12:00:00+00:00"
  }
}
```

**Error Responses**:
- `400 Bad Request` - Invalid UUID format
```json
{
  "success": false,
  "message": "Invalid organization ID format"
}
```

- `404 Not Found` - Organization doesn't exist
```json
{
  "success": false,
  "message": "Organization not found"
}
```

---

### 3. Create Organization
**POST** `/api/admin/organizations`

Creates a new organization.

**Request Headers**:
```
Authorization: Bearer {your-jwt-token}
Content-Type: application/json
```

**Request Body**:
```json
{
  "name": "Springfield Elementary",
  "address": "123 Main St, Springfield",
  "phone": "+1234567890",
  "email": "info@springfield.edu",
  "adminId": "uuid-of-admin-user"
}
```

**Field Requirements**:
| Field | Type | Required | Validation |
|-------|------|----------|------------|
| name | string | ✅ Yes | Min: 2, Max: 255 characters |
| address | string | ❌ No | Max: 1000 characters |
| phone | string | ❌ No | Max: 50 chars, Format: digits, spaces, +, -, (, ) |
| email | string | ❌ No | Valid email format, Max: 255 chars |
| adminId | UUID | ✅ Yes | Must be valid UUID of existing user with ROLE_ADMIN |

**Response** (201 Created):
```json
{
  "success": true,
  "message": "Organization created successfully",
  "data": {
    "id": "newly-generated-uuid",
    "name": "Springfield Elementary",
    ...
  }
}
```

**Error Responses**:

- `400 Bad Request` - Validation failed
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "name": "This value is too short. It should have 2 characters or more.",
    "email": "This value is not a valid email address."
  }
}
```

- `400 Bad Request` - Admin user not found
```json
{
  "success": false,
  "message": "Admin user not found"
}
```

- `400 Bad Request` - User doesn't have admin role
```json
{
  "success": false,
  "message": "Selected user must have ROLE_ADMIN"
}
```

---

### 4. Update Organization
**PUT** `/api/admin/organizations/{id}`  
**PATCH** `/api/admin/organizations/{id}`

Updates an existing organization. All fields are optional - only provided fields will be updated.

**URL Parameters**:
- `id` (UUID) - The organization's unique identifier

**Request Headers**:
```
Authorization: Bearer {your-jwt-token}
Content-Type: application/json
```

**Request Body** (all fields optional):
```json
{
  "name": "Updated School Name",
  "address": "New Address",
  "phone": "+0987654321",
  "email": "newemail@school.edu",
  "adminId": "uuid-of-new-admin"
}
```

**Field Requirements** (same as create, but all optional):
| Field | Type | Required | Validation |
|-------|------|----------|------------|
| name | string | ❌ No | Min: 2, Max: 255 characters |
| address | string | ❌ No | Max: 1000 characters |
| phone | string | ❌ No | Max: 50 chars, Format: digits, spaces, +, -, (, ) |
| email | string | ❌ No | Valid email format, Max: 255 chars |
| adminId | UUID | ❌ No | Must be valid UUID of existing user with ROLE_ADMIN |

**Response** (200 OK):
```json
{
  "success": true,
  "message": "Organization updated successfully",
  "data": {
    "id": "uuid",
    "name": "Updated School Name",
    ...
  }
}
```

**Error Responses**:
- `400 Bad Request` - Invalid UUID format
- `400 Bad Request` - Validation failed
- `400 Bad Request` - Admin user not found (if adminId provided)
- `400 Bad Request` - User doesn't have admin role (if adminId provided)
- `404 Not Found` - Organization doesn't exist

---

### 5. Delete Organization
**DELETE** `/api/admin/organizations/{id}`

Deletes an organization. This will also cascade delete all activities associated with the organization.

**URL Parameters**:
- `id` (UUID) - The organization's unique identifier

**Request Headers**:
```
Authorization: Bearer {your-jwt-token}
```

**Response** (200 OK):
```json
{
  "success": true,
  "message": "Organization deleted successfully"
}
```

**Error Responses**:
- `400 Bad Request` - Invalid UUID format
```json
{
  "success": false,
  "message": "Invalid organization ID format"
}
```

- `404 Not Found` - Organization doesn't exist
```json
{
  "success": false,
  "message": "Organization not found"
}
```

**⚠️ Warning**: Deleting an organization will cascade delete:
- All activities belonging to the organization
- All staff-activity assignments for those activities
- All child-activity enrollments for those activities

---

## Usage Examples

### Using cURL

**Create Organization**:
```bash
curl -X POST https://amajuns.lndo.site/api/admin/organizations \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test School",
    "address": "123 Test St",
    "phone": "+40123456789",
    "email": "school@test.com",
    "adminId": "YOUR_ADMIN_USER_UUID"
  }'
```

**List Organizations**:
```bash
curl -X GET https://amajuns.lndo.site/api/admin/organizations \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

**Update Organization**:
```bash
curl -X PUT https://amajuns.lndo.site/api/admin/organizations/ORG_UUID \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Updated School Name"
  }'
```

**Delete Organization**:
```bash
curl -X DELETE https://amajuns.lndo.site/api/admin/organizations/ORG_UUID \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

---

## Frontend Integration

### Using Axios (React/TypeScript)

```typescript
import axios from 'axios';

const API_URL = process.env.VITE_API_URL;

// Get JWT token from AuthContext
const token = localStorage.getItem('jwt_token');

// Configure axios instance
const api = axios.create({
  baseURL: API_URL,
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json'
  }
});

// List organizations
const getOrganizations = async () => {
  const response = await api.get('/admin/organizations');
  return response.data.data;
};

// Create organization
const createOrganization = async (data: CreateOrganizationRequest) => {
  const response = await api.post('/admin/organizations', data);
  return response.data.data;
};

// Update organization
const updateOrganization = async (id: string, data: UpdateOrganizationRequest) => {
  const response = await api.put(`/admin/organizations/${id}`, data);
  return response.data.data;
};

// Delete organization
const deleteOrganization = async (id: string) => {
  await api.delete(`/admin/organizations/${id}`);
};
```

---

## Testing

Comprehensive test suite available at:
`backend/tests/Controller/Admin/OrganizationControllerTest.php`

**Test Coverage**: 14 tests covering:
- ✅ Successful CRUD operations
- ✅ Authorization checks (admin-only access)
- ✅ Validation errors
- ✅ Not found errors
- ✅ Invalid UUID format handling
- ✅ Non-existent admin user handling

**Run tests**:
```bash
cd backend
lando php vendor/bin/phpunit tests/Controller/Admin/OrganizationControllerTest.php --testdox
```

---

## Notes

1. **Serialization**: Organization responses include the full admin user object (without password)
2. **Timestamps**: All timestamps are in ISO 8601 format with timezone
3. **Cascade Deletes**: Deleting an organization will delete all related activities
4. **UUID Format**: All IDs use UUID v4 format
5. **Role Requirement**: Only users with `ROLE_ADMIN` can access these endpoints

---

## Related Entities

- **Organization** → has many **Activity**
- **Organization** → has one **admin** (User with ROLE_ADMIN)

See `.claude/01-backend-architecture.md` for complete entity relationships.

