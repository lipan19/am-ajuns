# Lando Configuration Guide

## Overview
This guide provides the Lando configuration for local development of the Am Ajuns project. Lando wraps Docker containers and provides a simplified development environment.

## Prerequisites
- Lando installed (https://docs.lando.dev/getting-started/installation.html)
- Docker Desktop installed and running

## Project Structure

```
am-ajuns/
├── backend/          # Symfony API
├── frontend/         # React app
├── .lando.yml        # Lando configuration
└── README.md
```

## .lando.yml Configuration

```yaml
name: amajuns
recipe: lamp
config:
  webroot: backend/public
  php: '8.2'
  database: postgres:15
  xdebug: false

services:
  # PHP/Symfony Backend
  appserver:
    type: php:8.2
    webroot: backend/public
    overrides:
      environment:
        APP_ENV: dev
        DATABASE_URL: postgres://postgres:postgres@database:5432/amajuns
        JWT_SECRET_KEY: /app/backend/config/jwt/private.pem
        JWT_PUBLIC_KEY: /app/backend/config/jwt/public.pem
        JWT_PASSPHRASE: changeme
        CORS_ALLOW_ORIGIN: ^https?://(localhost|.*\.lndo\.site)(:[0-9]+)?$
    build_as_root:
      - apt-get update -y
      - apt-get install -y libpq-dev
      - docker-php-ext-install pdo pdo_pgsql
    build:
      - cd /app/backend && composer install
    ssl: true

  # PostgreSQL Database
  database:
    type: postgres:15
    portforward: 5433
    creds:
      user: postgres
      password: postgres
      database: amajuns
    config:
      database: config/postgres.cnf

  # Node.js for React Frontend
  node:
    type: node:18
    overrides:
      ports:
        - '5173:5173'
      environment:
        VITE_API_URL: https://amajuns.lndo.site/api
        VITE_ONESIGNAL_APP_ID: your_onesignal_app_id_here
    build_as_root:
      - npm install -g pnpm
    build:
      - cd /app/frontend && pnpm install
    scanner: false
    ssl: false

  # MailHog for local email testing (optional)
  mailhog:
    type: mailhog
    portforward: true
    hogfrom:
      - appserver

proxy:
  appserver:
    - amajuns.lndo.site
  node:
    - node.amajuns.lndo.site:5173
  mailhog:
    - mail.amajuns.lndo.site

tooling:
  # Symfony/PHP commands
  php:
    service: appserver
    cmd: php

  composer:
    service: appserver
    cmd: composer

  symfony:
    service: appserver
    cmd: php /app/backend/bin/console

  # Database commands
  psql:
    service: database
    cmd: psql -U postgres amajuns

  db-import:
    service: database
    description: Import a database dump
    cmd: /helpers/sql-import.sh
    user: root
    options:
      file:
        description: The database dump file to import
        alias:
          - f

  # Node/Frontend commands (pnpm)
  pnpm:
    service: node
    cmd: pnpm

  node:
    service: node
    cmd: node

  # Development servers
  dev:frontend:
    service: node
    description: Start Vite dev server
    cmd: cd /app/frontend && pnpm run dev -- --host 0.0.0.0

  dev:backend:
    service: appserver
    description: Start Symfony dev server (if needed)
    cmd: cd /app/backend && symfony server:start

  # Testing commands
  phpunit:
    service: appserver
    cmd: php /app/backend/bin/phpunit

  test:frontend:
    service: node
    cmd: cd /app/frontend && pnpm run test

  # Doctrine commands
  doctrine:
    service: appserver
    cmd: php /app/backend/bin/console doctrine

  make:migration:
    service: appserver
    cmd: php /app/backend/bin/console make:migration

  migrate:
    service: appserver
    cmd: php /app/backend/bin/console doctrine:migrations:migrate

  # Utility commands
  logs:backend:
    service: appserver
    cmd: tail -f /app/backend/var/log/dev.log

  cache:clear:
    service: appserver
    cmd: php /app/backend/bin/console cache:clear

  # JWT key generation
  jwt:generate:
    service: appserver
    description: Generate JWT keys
    cmd: |
      mkdir -p /app/backend/config/jwt
      openssl genrsa -out /app/backend/config/jwt/private.pem -aes256 -passout pass:changeme 4096
      openssl rsa -pubout -in /app/backend/config/jwt/private.pem -out /app/backend/config/jwt/public.pem -passin pass:changeme
      chmod 644 /app/backend/config/jwt/private.pem
      chmod 644 /app/backend/config/jwt/public.pem

events:
  post-start:
    - appserver: echo "Backend running at https://amajuns.lndo.site"
    - node: echo "Frontend dev server: Run 'lando dev:frontend' then visit http://node.amajuns.lndo.site:5173"
    - appserver: cd /app/backend && php bin/console doctrine:database:create --if-not-exists || true
```

## PostgreSQL Configuration (Optional)

Create `config/postgres.cnf` if you need custom PostgreSQL settings:

```conf
[postgres]
max_connections = 200
shared_buffers = 256MB
```

## Quick Start Commands

### Initial Setup

```bash
# Start Lando
lando start

# Generate JWT keys
lando jwt:generate

# Install backend dependencies
lando composer install

# Create database and run migrations
lando symfony doctrine:database:create
lando make:migration
lando migrate

# Install frontend dependencies
lando pnpm install --prefix frontend

# Start frontend dev server
lando dev:frontend
```

### Daily Development

```bash
# Start services
lando start

# Run frontend dev server
lando dev:frontend

# Access backend
# https://amajuns.lndo.site

# Access frontend
# http://node.amajuns.lndo.site:5173
```

### Common Commands

```bash
# Symfony console
lando symfony doctrine:migrations:status
lando symfony make:entity
lando symfony cache:clear

# Database operations
lando psql
lando db-import --file=dump.sql

# Run tests
lando phpunit
lando test:frontend

# Composer operations
lando composer require package/name
lando composer update

# pnpm operations
lando pnpm install --prefix frontend
lando pnpm add package-name --prefix frontend
lando pnpm run build --prefix frontend
```

### Stop Services

```bash
# Stop Lando
lando stop

# Rebuild (if config changes)
lando rebuild -y

# Destroy everything (careful!)
lando destroy
```

## Environment Variables

### Backend (.env.local)

Create `backend/.env.local`:

```env
APP_ENV=dev
APP_SECRET=your_random_secret_here

DATABASE_URL=postgresql://postgres:postgres@database:5432/amajuns?serverVersion=15&charset=utf8

JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=changeme

ONESIGNAL_APP_ID=your_onesignal_app_id
ONESIGNAL_REST_API_KEY=your_onesignal_rest_api_key

CORS_ALLOW_ORIGIN=^https?://(localhost|.*\.lndo\.site)(:[0-9]+)?$

MAILER_DSN=smtp://mailhog:1025
```

### Frontend (.env)

Create `frontend/.env`:

```env
VITE_API_URL=https://amajuns.lndo.site/api
VITE_ONESIGNAL_APP_ID=your_onesignal_app_id
```

## Database Access

### Via psql CLI
```bash
lando psql
```

### Via Database Client
- **Host**: localhost
- **Port**: 5433 (forwarded)
- **Database**: amajuns
- **User**: postgres
- **Password**: postgres

### Popular Database Clients
- DBeaver
- pgAdmin
- TablePlus
- DataGrip

## Troubleshooting

### Services won't start
```bash
# Rebuild Lando
lando rebuild -y

# Check logs
lando logs -s appserver
lando logs -s database
```

### JWT keys not working
```bash
# Regenerate keys
lando jwt:generate

# Check permissions
lando ssh -s appserver -c "ls -la /app/backend/config/jwt"
```

### Database connection issues
```bash
# Check database is running
lando info

# Recreate database
lando symfony doctrine:database:drop --force
lando symfony doctrine:database:create
lando migrate
```

### Frontend can't connect to backend
- Ensure CORS is configured correctly
- Check `VITE_API_URL` points to `https://amajuns.lndo.site/api`
- Verify backend is accessible at https://amajuns.lndo.site

### Port conflicts
```bash
# Change ports in .lando.yml if needed
# Then rebuild
lando rebuild -y
```

### pnpm issues
```bash
# Clear pnpm cache
lando ssh -s node -c "pnpm store prune"

# Reinstall dependencies
lando ssh -s node -c "cd /app/frontend && rm -rf node_modules pnpm-lock.yaml && pnpm install"
```

## Tips & Best Practices

1. **Always use Lando commands**: Instead of running `composer` or `pnpm` directly, use `lando composer` and `lando pnpm`

2. **Trust Lando SSL certificates**: Add Lando's CA certificate to your system trust store for local HTTPS development

3. **Use .lndo.site domains**: These are automatically managed by Lando and don't require /etc/hosts entries

4. **Keep .lando.yml in version control**: Share the configuration with your team

5. **Use separate terminals**: Run `lando dev:frontend` in one terminal and keep another free for commands

6. **Check service info**: Run `lando info` to see all service URLs and connection details

7. **Backup before destroy**: Always export your database before running `lando destroy`

8. **pnpm advantages**:
   - Faster installation times
   - Efficient disk space usage
   - Strict dependency resolution
   - Built-in monorepo support

## Additional Services (Optional)

### Redis (for caching/sessions)
```yaml
services:
  redis:
    type: redis:6
    portforward: 6380
```

### Adminer (database UI)
```yaml
services:
  adminer:
    type: compose
    services:
      image: adminer:latest
      command: php -S 0.0.0.0:80 -t /var/www/html

proxy:
  adminer:
    - adminer.amajuns.lndo.site
```

## Resources

- [Lando Documentation](https://docs.lando.dev/)
- [Symfony with Lando](https://docs.lando.dev/symfony/)
- [Node.js with Lando](https://docs.lando.dev/node/)
- [PostgreSQL with Lando](https://docs.lando.dev/postgres/)
- [pnpm Documentation](https://pnpm.io/)
