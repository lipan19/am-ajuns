# Environment Variables Configuration

This document describes the environment variables used in the application.

## Pagination Settings

### PAGINATION_DEFAULT_PAGE_SIZE

**Default value:** `10`

Controls the default number of items displayed per page in paginated lists (e.g., organizations list).

**Usage:**
- Set this in your `.env` or `.env.local` file
- Or set it as an environment variable in your deployment environment

**Example:**
```bash
# In .env or .env.local
PAGINATION_DEFAULT_PAGE_SIZE=10
```

**Valid range:** 1-100 (values outside this range will be clamped by the API)

**Where it's used:**
- Organizations list (`/api/admin/organizations`)
- Any other paginated endpoints

## How to Configure

1. Copy the `.env` file to `.env.local` (if it doesn't exist)
2. Add or modify the `PAGINATION_DEFAULT_PAGE_SIZE` variable
3. The application will automatically pick up the new value

**Note:** `.env.local` is gitignored and should contain your local/environment-specific overrides.

