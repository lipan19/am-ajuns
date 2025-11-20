# Am Ajuns - Project Documentation

This directory contains comprehensive documentation for the Am Ajuns parent pickup notification system. These files are designed to help future Claude Code instances (and developers) understand and continue the project.

## Documentation Files

### [00-project-overview.md](00-project-overview.md)
High-level overview of the project including:
- Project description and goals
- Core requirements (functional and technical)
- User roles and key user flows
- Success metrics
- Technology stack summary

**Read this first** to understand what the project is about.

### [01-backend-architecture.md](01-backend-architecture.md)
Detailed backend architecture documentation:
- Symfony project structure
- Database entities and relationships
- API endpoints (RESTful)
- Services (OneSignal, Notification, Translation)
- Security and authorization
- Internationalization approach
- Required dependencies

**Essential for backend development** - contains all entity schemas and API specifications.

### [02-frontend-architecture.md](02-frontend-architecture.md)
Detailed frontend architecture documentation:
- React + TypeScript project structure
- Material-UI component usage
- State management with Context API
- Routing structure
- TypeScript interfaces
- OneSignal integration on frontend
- Internationalization with react-i18next
- PWA configuration

**Essential for frontend development** - contains all component structures and type definitions.

### [03-notification-system.md](03-notification-system.md)
In-depth notification system design:
- OneSignal integration details
- Backend notification service implementation
- Frontend notification handling
- Complete notification flow
- Error handling strategies
- Testing approaches
- Security considerations

**Critical for implementing the notification feature** - the core functionality of the app.

### [04-implementation-roadmap.md](04-implementation-roadmap.md)
Step-by-step implementation plan:
- 10 phases from setup to launch
- Detailed checklists for each phase
- Estimated timeline
- Git workflow recommendations
- Success criteria

**Use this as your implementation guide** - follow phases sequentially for best results.

### [05-lando-configuration.md](05-lando-configuration.md)
Local development environment setup:
- Complete .lando.yml configuration
- Quick start commands
- Common development workflows
- Troubleshooting guide
- Environment variables
- Database access

**Start here for setting up your local environment**.

## Quick Start

If you're a new Claude Code instance or developer picking up this project:

1. **Read** [00-project-overview.md](00-project-overview.md) to understand the project
2. **Set up environment** using [05-lando-configuration.md](05-lando-configuration.md)
3. **Review architecture** in [01-backend-architecture.md](01-backend-architecture.md) and [02-frontend-architecture.md](02-frontend-architecture.md)
4. **Follow roadmap** in [04-implementation-roadmap.md](04-implementation-roadmap.md)
5. **Implement notifications** using [03-notification-system.md](03-notification-system.md)

## Key Design Decisions

### Why These Technologies?

- **Symfony (headless)**: Robust, mature framework with excellent ORM and security features
- **PostgreSQL**: Superior handling of complex relationships and data integrity
- **React + TypeScript**: Type safety and component reusability for maintainable frontend
- **Material-UI**: Professional, accessible UI components with minimal custom styling needed
- **OneSignal**: Reliable, free push notification service with great developer experience
- **JWT**: Stateless authentication suitable for API-first architecture
- **Lando**: Simplified Docker orchestration for consistent dev environments
- **pnpm**: Fast, efficient package management with strict dependency resolution
- **i18n from start**: Built-in multi-language support (en, ro) as core requirement

### Key Features

1. **Many-to-many family relationships**: Children can have multiple authorized pickup persons (parents, grandparents, guardians)
2. **Staff notification control**: Staff can enable/disable notifications per activity and set time windows
3. **Real-time notifications**: OneSignal provides sub-2-second delivery
4. **Multi-language**: All content translated in English and Romanian
5. **Time-window validation**: Prevents notification spam outside working hours
6. **Role-based access**: Strict separation between parent, staff, and admin capabilities

## Project Status

✅ **Phase 0**: Project Setup - Complete  
✅ **Phase 1**: Authentication & User Management - Complete  
✅ **Password Reset Feature** - Complete with full test coverage  
✅ **Test Suite** - 41 tests passing (27 auth + 14 organization)
✅ **Phase 2 (Part 1)**: Core Entities - Complete (5 entities, 5 migrations)
✅ **Phase 2 (Part 2a)**: Organization CRUD Backend - Complete (5 endpoints, 14 tests)
✅ **Phase 2 (Part 2b)**: Organization CRUD Frontend - Complete (list, create, edit, delete UI)

**Current Phase: Phase 2 - Core Entities & Admin Panel**
- ✅ Organization entity and migration
- ✅ Activity entity and migration
- ✅ Child entity and migration
- ✅ ChildFamilyMember entity and migration
- ✅ StaffActivityAssignment entity and migration
- ✅ Organization CRUD endpoints (backend + frontend complete)
- ⏳ **Next**: Activity CRUD endpoints and UI

**Upcoming Phases**:
- **Phase 3**: Family Member Features
- **Phase 4**: OneSignal Integration  
- **Phase 5**: Pickup Notification System

See [04-implementation-roadmap.md](04-implementation-roadmap.md) for detailed implementation plan.

## How to Use This Documentation

### For Implementation
Follow the roadmap phases in order. Each phase references the relevant architecture documents.

### For Understanding a Feature
1. Check the overview for context
2. Review backend architecture for API/data model
3. Review frontend architecture for UI implementation
4. Check notification system if it involves notifications

### For Debugging
1. Lando configuration for environment issues
2. Architecture docs for expected behavior
3. Roadmap for testing strategies

### For New Features
1. Understand current architecture
2. Ensure compatibility with existing design
3. Update relevant documentation
4. Add to roadmap as new phase

## Important Notes

- All code must support **internationalization** from the start
- All times should respect **time zones** (configured per organization/activity)
- All notifications must respect **staff preferences** (active/inactive, time windows)
- All family relationships must be **explicitly defined** (not just "parent")
- All API responses should be **translated** based on user's locale
- Security is paramount: **never trust client input**, always validate

## Contact & Resources

- **OneSignal**: https://onesignal.com/
- **Symfony**: https://symfony.com/doc/current/index.html
- **React**: https://react.dev/
- **Material-UI**: https://mui.com/
- **Lando**: https://docs.lando.dev/

## Testing

The project has comprehensive test coverage. See **[05-testing-guide.md](05-testing-guide.md)** for:
- How to run tests
- Writing new tests
- Test database management
- Testing best practices
- Troubleshooting

### Quick Test Commands
```bash
# Reset test database
lando symfony doctrine:database:drop --force --if-exists --env=test
lando symfony doctrine:database:create --env=test
lando symfony doctrine:migrations:migrate --no-interaction --env=test

# Run all tests
cd backend && lando php vendor/bin/phpunit --testdox
```

## Future Claude Instances

When you pick up this project:
1. Read this README completely
2. Check git log to see what has been implemented
3. Refer to the roadmap to see what phase you're in
4. **Run the test suite** to verify everything is working: `cd backend && lando php vendor/bin/phpunit --testdox`
5. Ask the user what specific task they want to work on
6. Reference the appropriate architecture document before coding
7. **Write tests for new features** following patterns in 05-testing-guide.md
8. Update documentation if you make architectural changes

Good luck! This is a well-planned project with clear goals and solid architecture. Follow the plan and you'll build something valuable.
