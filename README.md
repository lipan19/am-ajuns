# Am Ajuns - Parent Pickup Notification System

A web-based platform that enables parents to notify teachers/staff members when they arrive to pick up their children from various activities.

## Technology Stack

### Backend
- Symfony 7.2 (headless/API-only)
- PostgreSQL 15
- JWT Authentication
- OneSignal API integration

### Frontend
- React 18+ with TypeScript
- Material-UI (MUI) v5
- Vite
- pnpm package manager

### Development Environment
- Lando (Docker wrapper)

## Quick Start

### Prerequisites
- Lando installed: https://docs.lando.dev/getting-started/installation.html
- Docker Desktop running

### Initial Setup

1. **Start Lando**
   ```bash
   lando start
   ```

2. **Generate JWT keys**
   ```bash
   lando jwt:generate
   ```

3. **Create database and run migrations** (when available)
   ```bash
   lando symfony doctrine:database:create
   lando migrate
   ```

4. **Install frontend dependencies**
   ```bash
   cd frontend
   pnpm install
   ```

5. **Start the frontend dev server**
   ```bash
   lando dev:frontend
   ```

### Access the Application

- **Backend API**: https://amajuns.lndo.site
- **Frontend**: http://node.amajuns.lndo.site:5173
- **MailHog** (email testing): http://mail.amajuns.lndo.site

### Common Commands

```bash
# Symfony console
lando symfony cache:clear
lando symfony make:entity

# Database operations
lando psql
lando make:migration
lando migrate

# Composer
lando composer require package/name

# Frontend (pnpm)
lando pnpm install --prefix frontend
lando pnpm add package-name --prefix frontend

# Tests
lando phpunit
lando test:frontend
```

## Project Structure

```
am-ajuns/
├── .claude/              # Project documentation
├── backend/              # Symfony API
│   ├── config/
│   ├── public/
│   ├── src/
│   └── ...
├── frontend/             # React app
│   ├── src/
│   ├── public/
│   └── ...
├── config/               # Lando config files (if needed)
├── .lando.yml            # Lando configuration
└── README.md
```

## Documentation

Comprehensive project documentation is available in the [.claude](.claude) directory:

- **[00-project-overview.md](.claude/00-project-overview.md)** - Project requirements and goals
- **[01-backend-architecture.md](.claude/01-backend-architecture.md)** - Backend architecture and API design
- **[02-frontend-architecture.md](.claude/02-frontend-architecture.md)** - Frontend architecture and components
- **[03-notification-system.md](.claude/03-notification-system.md)** - OneSignal notification system
- **[04-implementation-roadmap.md](.claude/04-implementation-roadmap.md)** - Implementation plan
- **[05-lando-configuration.md](.claude/05-lando-configuration.md)** - Development environment setup

## Development Workflow

1. Review the [implementation roadmap](.claude/04-implementation-roadmap.md)
2. Follow phases sequentially
3. Update documentation as needed
4. Commit frequently with meaningful messages

## Environment Variables

### Backend (.env.local)
```env
DATABASE_URL=postgresql://postgres:postgres@database:5432/amajuns
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
ONESIGNAL_APP_ID=your_app_id
ONESIGNAL_REST_API_KEY=your_api_key
```

### Frontend (.env)
```env
VITE_API_URL=https://amajuns.lndo.site/api
VITE_ONESIGNAL_APP_ID=your_onesignal_app_id
```

## License

[To be determined]

## Current Phase

**Phase 0: Project Setup** ✅ Complete  
**Phase 1: Authentication & User Management** ✅ Complete  
**Phase 2: Core Entities** ✅ Complete (Part 1 - Entities)

**Currently Working On**: Phase 2 (Part 2) - Admin CRUD endpoints and Admin Panel UI

See [.claude/README.md](.claude/README.md) for detailed status.
