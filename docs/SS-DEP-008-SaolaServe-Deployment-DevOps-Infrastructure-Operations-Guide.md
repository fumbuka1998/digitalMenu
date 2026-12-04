
# TamuTap
# Deployment, DevOps & Infrastructure Operations Guide

| Document Attribute | Details |
|---|---|
| Document Title | Deployment, DevOps & Infrastructure Operations Guide |
| Product Name | TamuTap |
| Document ID | SS-DEP-008 |
| Version | 1.0 |
| Status | Draft for Implementation |
| Date | 18 November 2026 |
| Document Type | Technical / Infrastructure |
| Classification | Internal |
| Prepared For | Saola Company Limited |
| Application Framework | Laravel |
| Backend Language | PHP |
| Database | MySQL |
| Frontend | Bootstrap 5, JavaScript, jQuery, AJAX |
| Cache and Queues | Redis |
| Realtime | Laravel Reverb |
| Web Server | Nginx |
| Operating System | Ubuntu Server LTS |
| Architecture | Multi-Tenant SaaS Modular Monolith |
| Related Document 01 | SS-SRS-001 — Software Requirements Specification |
| Related Document 02 | SS-SATD-002 — System Architecture & Technical Design |
| Related Document 03 | SS-DDD-003 — Database Design Document |
| Related Document 04 | SS-API-004 — API Specification Document |
| Related Document 05 | SS-UIUX-005 — UI/UX Design Specification |
| Related Document 06 | SS-SEC-006 — Security Architecture & Implementation Specification |
| Related Document 07 | SS-TST-007 — Software Testing & Quality Assurance Plan |

---

# 1. Introduction

## 1.1 Purpose

This document defines the deployment architecture, infrastructure requirements, server configuration, DevOps practices, deployment procedures, monitoring, backup, disaster recovery, and maintenance processes for TamuTap.

It provides an implementation guide for deploying TamuTap from development through staging, pilot, and production environments.

The document is intended for:

- Backend developers.
- Frontend developers.
- DevOps engineers.
- System administrators.
- Technical leads.
- Infrastructure support personnel.

## 1.2 Deployment Objectives

The deployment strategy must:

1. Provide a secure and reliable production environment.
2. Support multiple restaurants and branches.
3. Support increasing application traffic.
4. Maintain reliable order and payment processing.
5. Support real-time kitchen and POS updates.
6. Provide automated application deployment.
7. Protect production credentials and customer data.
8. Support database and file backups.
9. Provide application and infrastructure monitoring.
10. Enable controlled application updates and rollback.
11. Minimize service interruptions during releases.
12. Provide a repeatable deployment process.

## 1.3 Deployment Principles

TamuTap shall follow these principles:

- Separate development, staging, and production environments.
- Use environment-specific configuration.
- Keep secrets outside source control.
- Use HTTPS for public application traffic.
- Use least-privilege server and database accounts.
- Use Redis for configured cache and queue workloads.
- Use a process manager for persistent workers.
- Keep MySQL as the source of truth for operational records.
- Back up databases and uploaded files independently.
- Test restoration, not only backup creation.
- Deploy reviewed and tested application versions.
- Monitor application health continuously.
- Keep infrastructure configuration reproducible.

## 1.4 Scope

This document covers:

- VPS selection and sizing.
- Ubuntu server preparation.
- Nginx configuration.
- PHP-FPM configuration.
- MySQL installation and security.
- Redis installation and configuration.
- Laravel deployment.
- Queue worker configuration.
- Laravel Reverb deployment.
- HTTPS and SSL.
- Domain and DNS configuration.
- File storage and permissions.
- CI/CD.
- Database migrations.
- Backup and recovery.
- Monitoring and logging.
- Security hardening.
- Deployment and rollback.
- Operational maintenance.

---

# 2. Infrastructure Architecture

## 2.1 Recommended MVP Architecture

The initial production architecture should use a Linux VPS with the required application services.

```mermaid
flowchart TD
    U[Restaurant Users and Customers] --> DNS[DNS Provider]
    DNS --> HTTPS[HTTPS / TLS]
    HTTPS --> NGINX[Nginx Web Server]

    NGINX --> PHP[PHP-FPM]
    PHP --> APP[Laravel Application]

    APP --> DB[(MySQL Database)]
    APP --> REDIS[(Redis)]
    APP --> STORAGE[Application Storage]

    REDIS --> QUEUE[Laravel Queue Workers]
    QUEUE --> APP

    APP --> REVERB[Laravel Reverb]
    REVERB --> WS[WebSocket Clients]

    APP --> LOGS[Application Logs]
    NGINX --> ACCESS[Access and Error Logs]

    DB --> BACKUP[Backup Process]
    STORAGE --> BACKUP

    BACKUP --> OFFSITE[Offsite Backup Storage]
```

## 2.2 Architecture Components

| Component | Responsibility |
|---|---|
| DNS | Resolves TamuTap domains |
| TLS / HTTPS | Encrypts public traffic |
| Nginx | Handles HTTP requests and serves static assets |
| PHP-FPM | Executes Laravel PHP code |
| Laravel | Application business logic |
| MySQL | Persistent application database |
| Redis | Cache, queues and other configured ephemeral workloads |
| Queue Workers | Execute background jobs |
| Laravel Reverb | Handles WebSocket connections |
| Storage | Stores application files |
| Monitoring | Tracks application and infrastructure health |
| Backup Service | Protects database and file data |

## 2.3 Initial Infrastructure Deployment Model

For the first pilot, TamuTap may use one appropriately sized VPS running the application, database, Redis, queue workers, and Reverb.

This is a cost-conscious deployment model, not a high-availability architecture.

A production deployment with many restaurants or demanding uptime requirements should progressively separate services.

Recommended separation as the platform grows:

1. Application web servers.
2. Database server.
3. Redis and queue infrastructure.
4. Realtime service.
5. Offsite backup storage.
6. Monitoring infrastructure.

---

# 3. Server Requirements

## 3.1 Recommended MVP VPS

Initial pilot recommendation:

| Resource | Recommended Starting Point |
|---|---|
| CPU | 2–4 vCPU |
| RAM | 4–8 GB |
| Storage | 80–160 GB SSD/NVMe |
| Operating System | Ubuntu Server LTS |
| Web Server | Nginx |
| PHP | Supported PHP release compatible with selected Laravel version |
| Database | MySQL 8.0+ |
| Cache | Redis |
| Network | Public IPv4, HTTPS |
| Backup | Separate offsite storage |

These specifications are starting estimates. Actual capacity depends on concurrent users, active WebSocket connections, database size, reports, image uploads, and background processing.

## 3.2 Growth Infrastructure

When demand increases, consider:

| Component | Growth Option |
|---|---|
| Web Application | Multiple application servers |
| Load Balancing | Nginx or managed load balancer |
| Database | Dedicated MySQL server |
| Redis | Dedicated Redis service |
| Queues | Separate worker server |
| Realtime | Dedicated Reverb service |
| Files | S3-compatible object storage |
| Monitoring | Dedicated monitoring service |
| Backups | Automated offsite and retention policies |

## 3.3 Capacity Planning

Monitor these indicators before upgrading:

- CPU utilization.
- Memory utilization.
- Swap usage.
- Disk utilization.
- Database connection count.
- Database query latency.
- PHP-FPM active workers.
- Queue backlog.
- Reverb connection count.
- HTTP response times.
- Application error rate.

Do not upgrade infrastructure based only on the number of registered restaurants. Actual workload measurements should determine capacity.

---

# 4. Domain and DNS Configuration

## 4.1 Recommended Domain Structure

Example production domain structure:

| Domain | Purpose |
|---|---|
| `saolaserve.co.tz` | Main website and marketing |
| `app.saolaserve.co.tz` | Restaurant administration and POS |
| `api.saolaserve.co.tz` | API, if separated |
| `ws.saolaserve.co.tz` | Realtime WebSocket endpoint |
| `status.saolaserve.co.tz` | Service status page, if implemented |

The initial deployment may serve the application and API from one application domain.

Separating domains is optional and should be based on routing, security, and operational requirements.

## 4.2 DNS Records

Illustrative DNS configuration:

| Type | Name | Value |
|---|---|---|
| A | app | VPS_PUBLIC_IP |
| A | api | VPS_PUBLIC_IP |
| A | ws | VPS_PUBLIC_IP |
| A | @ | VPS_PUBLIC_IP |

The actual IP address must be obtained from the hosting provider.

## 4.3 DNS Verification

After configuring DNS:

```bash
dig app.saolaserve.co.tz
dig api.saolaserve.co.tz
dig ws.saolaserve.co.tz
```

Confirm that each record resolves to the intended server.

DNS propagation and resolver caching may delay the visibility of changes.

---

# 5. Ubuntu Server Preparation

## 5.1 Initial Server Access

Connect using the server's authorized SSH account:

```bash
ssh administrator@SERVER_IP
```

Do not use the root account for routine application deployment.

## 5.2 Update the Operating System

```bash
sudo apt update
sudo apt upgrade -y
```

Install common utilities:

```bash
sudo apt install -y \
    curl \
    wget \
    git \
    unzip \
    zip \
    ca-certificates \
    gnupg \
    lsb-release \
    software-properties-common \
    ufw \
    fail2ban \
    htop \
    nano \
    vim
```

## 5.3 Create a Deployment User

Example:

```bash
sudo adduser deploy
```

Grant the required administrative permissions only where necessary.

```bash
sudo usermod -aG sudo deploy
```

Configure SSH key authentication for the deployment account.

Test the new account before disabling password-based SSH authentication.

## 5.4 SSH Hardening

Review:

```bash
sudo nano /etc/ssh/sshd_config
```

Recommended security settings, after validating the environment:

```text
PermitRootLogin no
PubkeyAuthentication yes
PasswordAuthentication no
```

Do not disable password authentication until key-based access has been tested in a separate session.

Validate configuration:

```bash
sudo sshd -t
```

Reload SSH:

```bash
sudo systemctl reload ssh
```

Keep an active administrative session until the new login method is verified.

## 5.5 Configure Firewall

Allow required services:

```bash
sudo ufw allow OpenSSH
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
```

Enable firewall:

```bash
sudo ufw enable
sudo ufw status verbose
```

Do not expose MySQL or Redis publicly.

Reverb should normally be accessed through the reverse proxy rather than exposing its internal listening port directly.

## 5.6 Enable Fail2ban

```bash
sudo systemctl enable fail2ban
sudo systemctl start fail2ban
```

Review status:

```bash
sudo fail2ban-client status
```

Configure appropriate SSH protection according to the server's authentication and logging setup.

---

# 6. Install and Configure Nginx

## 6.1 Install Nginx

```bash
sudo apt install -y nginx
```

Enable and start:

```bash
sudo systemctl enable nginx
sudo systemctl start nginx
```

Verify:

```bash
sudo systemctl status nginx
```

## 6.2 Application Directory

Recommended directory structure:

```text
/var/www/
└── saolaserve/
    ├── current -> /var/www/saolaserve/releases/RELEASE_ID
    ├── releases/
    │   ├── RELEASE_ID_1/
    │   └── RELEASE_ID_2/
    ├── shared/
    │   ├── .env
    │   └── storage/
    └── deployment/
```

This structure supports controlled releases and rollback.

The `current` symlink points to the active application release.

The shared storage directory preserves application data between releases.

## 6.3 Nginx Server Configuration

Create:

```bash
sudo nano /etc/nginx/sites-available/saolaserve
```

Example configuration:

```nginx
server {
    listen 80;
    listen [::]:80;

    server_name app.saolaserve.co.tz;

    root /var/www/saolaserve/current/public;
    index index.php;

    server_tokens off;

    client_max_body_size 10M;

    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header X-Frame-Options "SAMEORIGIN" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico {
        access_log off;
        log_not_found off;
    }

    location = /robots.txt {
        access_log off;
        log_not_found off;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    location ~* \.(?:env|log|sql|bak|ini|conf|sh)$ {
        deny all;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }

    location ~* \.(?:css|js|jpg|jpeg|png|gif|ico|svg|webp|woff|woff2)$ {
        expires 7d;
        access_log off;
        add_header Cache-Control "public";
    }
}
```

Important implementation note:

The PHP-FPM socket shown above is a placeholder.

Replace it with the actual installed PHP-FPM socket, for example:

```nginx
fastcgi_pass unix:/run/php/php8.3-fpm.sock;
```

The installed PHP version and socket must match the deployed PHP-FPM service.

The Nginx configuration must point only to Laravel's `public` directory.

Never configure the document root to expose the Laravel project root.

## 6.4 Enable Site

```bash
sudo ln -s \
    /etc/nginx/sites-available/saolaserve \
    /etc/nginx/sites-enabled/saolaserve
```

Remove the default site if it is not required:

```bash
sudo rm -f /etc/nginx/sites-enabled/default
```

Test:

```bash
sudo nginx -t
```

Reload:

```bash
sudo systemctl reload nginx
```

## 6.5 Security Headers

The initial configuration includes basic headers.

The final production configuration must be reviewed against SS-SEC-006.

Additional headers may include:

- Strict-Transport-Security.
- Content-Security-Policy.
- Permissions-Policy.

HSTS should only be enabled after HTTPS is correctly configured and all relevant subdomains have been assessed.

A Content-Security-Policy must be tested against the actual frontend, scripts, styles, fonts, payment integrations, and WebSocket connections before enforcement.

---

# 7. Install PHP and Required Extensions

## 7.1 PHP Version

Use a PHP version officially supported by the selected Laravel release and compatible with all required dependencies.

The project must verify compatibility before production deployment.

## 7.2 Install PHP Packages

Example for a PHP 8.3 environment:

```bash
sudo apt install -y \
    php8.3-fpm \
    php8.3-cli \
    php8.3-common \
    php8.3-mysql \
    php8.3-curl \
    php8.3-mbstring \
    php8.3-xml \
    php8.3-zip \
    php8.3-bcmath \
    php8.3-intl \
    php8.3-gd \
    php8.3-redis \
    php8.3-opcache
```

The package names must be adjusted to the chosen PHP version and available Ubuntu repositories.

## 7.3 Verify PHP

```bash
php -v
php -m
```

Verify required extensions:

- PDO.
- PDO MySQL.
- Mbstring.
- OpenSSL.
- XML.
- Ctype.
- JSON.
- BCMath.
- Fileinfo.
- Tokenizer.
- cURL.
- GD or another selected image processing extension.

## 7.4 PHP-FPM

Enable:

```bash
sudo systemctl enable php8.3-fpm
sudo systemctl start php8.3-fpm
```

Check:

```bash
sudo systemctl status php8.3-fpm
```

## 7.5 PHP Production Settings

Review the PHP configuration:

```bash
sudo nano /etc/php/8.3/fpm/php.ini
```

Example production considerations:

```ini
expose_php = Off
display_errors = Off
log_errors = On
memory_limit = 256M
upload_max_filesize = 10M
post_max_size = 12M
max_execution_time = 60
date.timezone = UTC
```

These are initial settings. Adjust limits based on application requirements and measured workloads.

Use UTC for server-side timestamps. Convert to `Africa/Dar_es_Salaam` for Tanzania-facing display where appropriate.

After changes:

```bash
sudo systemctl restart php8.3-fpm
```

## 7.6 OPcache

Enable and tune OPcache for production.

Example settings:

```ini
opcache.enable=1
opcache.enable_cli=0
opcache.memory_consumption=128
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
```

When timestamp validation is disabled, deployment must explicitly reload PHP-FPM or reset OPcache after switching releases.

---

# 8. Install and Configure MySQL

## 8.1 Install MySQL

```bash
sudo apt install -y mysql-server
```

Enable:

```bash
sudo systemctl enable mysql
sudo systemctl start mysql
```

Verify:

```bash
sudo systemctl status mysql
```

## 8.2 Secure MySQL

Run:

```bash
sudo mysql_secure_installation
```

Follow the security recommendations appropriate to the selected MySQL installation.

## 8.3 Create Database

Access MySQL:

```bash
sudo mysql
```

Create the database:

```sql
CREATE DATABASE saolaserve
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Create a dedicated application user:

```sql
CREATE USER 'saolaserve_app'@'localhost'
IDENTIFIED BY 'REPLACE_WITH_A_STRONG_SECRET';
```

Grant the privileges required by the application's operational needs:

```sql
GRANT SELECT, INSERT, UPDATE, DELETE,
CREATE, ALTER, INDEX, DROP,
REFERENCES, CREATE TEMPORARY TABLES,
LOCK TABLES
ON saolaserve.*
TO 'saolaserve_app'@'localhost';
```

The final privilege set must be reviewed against migration, backup, and runtime requirements.

A stricter production design may use separate runtime and migration database accounts.

Apply:

```sql
FLUSH PRIVILEGES;
```

Exit:

```sql
EXIT;
```

## 8.4 Database Security

- Do not expose MySQL publicly unless a documented architecture requires it.
- Use a dedicated database account.
- Use strong credentials.
- Restrict administrative access.
- Keep database backups encrypted.
- Monitor slow queries.
- Review connection limits.
- Keep MySQL patched.
- Use InnoDB.
- Verify indexes and foreign keys.
- Test migrations before production.

## 8.5 Database Time and Application Time

Store timestamps consistently in UTC.

Use the application timezone for user-facing display.

Example Laravel configuration:

```php
'timezone' => 'UTC',
```

For Tanzania-facing display:

```php
$displayTime = $date->timezone('Africa/Dar_es_Salaam');
```

Do not store ambiguous local timestamps for operational events.

---

# 9. Install and Configure Redis

## 9.1 Install Redis

```bash
sudo apt install -y redis-server
```

Enable:

```bash
sudo systemctl enable redis-server
sudo systemctl start redis-server
```

Check:

```bash
redis-cli ping
```

Expected:

```text
PONG
```

## 9.2 Redis Security

Redis must not be publicly accessible.

Review:

```bash
sudo nano /etc/redis/redis.conf
```

Recommended considerations:

```text
bind 127.0.0.1 ::1
protected-mode yes
```

If Redis is accessed over a private network, configure authentication, network restrictions, and encryption appropriate to that architecture.

## 9.3 Redis Usage

TamuTap may use Redis for:

- Application caching.
- Queue processing.
- Rate limiting.
- Session storage where configured.
- Realtime infrastructure support.

Do not treat Redis as the permanent source of truth for orders, payments, refunds, or other critical financial records.

## 9.4 Redis Database Separation

Where appropriate, use separate logical Redis databases or key prefixes for different application purposes.

For example:

- Cache.
- Queue.
- Session.
- Realtime-related workloads.

Logical separation does not replace access control or independent infrastructure isolation.

---

# 10. Laravel Application Deployment

## 10.1 Deployment Prerequisites

Before deployment, confirm:

- Laravel application is committed to the approved Git repository.
- Required PHP version is available.
- Composer is installed.
- Node.js and npm are available if the asset build requires them.
- MySQL database exists.
- Redis is available.
- Nginx is configured.
- PHP-FPM is running.
- DNS resolves correctly.
- HTTPS is configured or ready for issuance.
- Production `.env` values are prepared securely.

## 10.2 Install Composer

Use the official Composer installation instructions.

Verify:

```bash
composer --version
```

Do not download an unverified Composer executable from an unknown source.

## 10.3 Clone Repository

Example:

```bash
cd /var/www/saolaserve

sudo -u deploy git clone \
    YOUR_PRIVATE_GIT_REPOSITORY \
    releases/initial
```

The repository URL must be replaced with the actual private repository.

## 10.4 Install Dependencies

```bash
cd /var/www/saolaserve/releases/initial

composer install \
    --no-dev \
    --prefer-dist \
    --optimize-autoloader
```

Do not use `composer update` as a routine production deployment command.

Production deployments should use the committed lock file.

## 10.5 Configure Environment

Create the shared environment file:

```bash
sudo nano /var/www/saolaserve/shared/.env
```

Example:

```dotenv
APP_NAME=TamuTap
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://app.saolaserve.co.tz

APP_TIMEZONE=UTC

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=saolaserve
DB_USERNAME=saolaserve_app
DB_PASSWORD=REPLACE_WITH_STRONG_SECRET

CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

BROADCAST_CONNECTION=reverb

REVERB_APP_ID=REPLACE_WITH_APP_ID
REVERB_APP_KEY=REPLACE_WITH_PUBLIC_KEY
REVERB_APP_SECRET=REPLACE_WITH_SECRET

REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8080
REVERB_SERVER_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST=ws.saolaserve.co.tz
VITE_REVERB_PORT=443
VITE_REVERB_SCHEME=https
```

This is an illustrative environment template.

Confirm exact variable names against the selected Laravel version, installed packages, and project configuration.

Do not copy this file unchanged into production.

## 10.6 Generate Application Key

For a new installation only:

```bash
php artisan key:generate
```

The generated key must be preserved securely.

Do not regenerate the production application key during routine deployments because existing encrypted data and sessions may become unreadable.

## 10.7 Shared Storage

Link shared storage into the release:

```bash
ln -s /var/www/saolaserve/shared/.env .env
```

Prepare storage:

```bash
mkdir -p /var/www/saolaserve/shared/storage
```

Link:

```bash
rm -rf storage
ln -s /var/www/saolaserve/shared/storage storage
```

Use a deployment script that validates these paths before creating or replacing links.

## 10.8 File Permissions

The PHP-FPM user must be able to write to the required Laravel storage directories.

Example where the web process uses `www-data`:

```bash
sudo chown -R deploy:www-data \
    /var/www/saolaserve

sudo chmod -R 750 \
    /var/www/saolaserve
```

Grant write permissions only to required storage and cache paths:

```bash
sudo chmod -R 770 \
    /var/www/saolaserve/shared/storage
```

Verify actual ownership and group membership before applying permissions.

Do not make the whole application directory world-writable.

## 10.9 Laravel Optimization

Run the appropriate commands for the selected Laravel version:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Only cache routes if the application routes are compatible with route caching.

For deployments, verify that configuration cache contains the intended production settings.

---

# 11. Database Migration and Deployment Safety

## 11.1 Migration Process

Before production migration:

1. Review migration files.
2. Test migrations in automated testing.
3. Test migrations in staging.
4. Confirm backup availability.
5. Review expected schema changes.
6. Confirm rollback or forward-fix strategy.
7. Schedule potentially disruptive changes.
8. Execute migrations.
9. Verify application health.

Run:

```bash
php artisan migrate --force
```

## 11.2 Migration Rules

- Never edit an already executed production migration as a substitute for a new migration.
- Avoid destructive schema changes in the same release that removes old application code.
- Use expand-and-contract migration strategies for high-risk changes.
- Back up before destructive changes.
- Review long-running migrations.
- Avoid unnecessary table locks.
- Verify foreign keys and indexes.
- Test migrations against realistic data volumes.

## 11.3 Expand-and-Contract Example

Suppose an existing `orders` table needs a new column.

A safer deployment sequence is:

1. Add the new nullable column.
2. Deploy code that can read both old and new formats.
3. Populate the new column.
4. Verify data.
5. Deploy code that relies on the new column.
6. Remove the old column in a later release after compatibility is confirmed.

This reduces deployment risk.

---

# 12. Queue Worker Deployment

## 12.1 Purpose

TamuTap background jobs may process:

- Notifications.
- Email.
- Report exports.
- Scheduled processing.
- Operational events.
- Other asynchronous tasks.

Critical financial operations must remain transaction-safe and idempotent.

## 12.2 Supervisor Installation

```bash
sudo apt install -y supervisor
```

## 12.3 Queue Worker Configuration

Create:

```bash
sudo nano /etc/supervisor/conf.d/saolaserve-worker.conf
```

Example:

```ini
[program:saolaserve-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/saolaserve/current/artisan queue:work redis --sleep=3 --tries=3 --timeout=90
directory=/var/www/saolaserve/current
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/log/saolaserve-worker.log
stopwaitsecs=120
```

Adjust:

- PHP executable path.
- Application directory.
- Number of workers.
- Queue names.
- Timeout.
- Retry policy.
- User permissions.

The worker timeout must be shorter than the applicable queue retry and visibility timeout configuration.

## 12.4 Enable Worker

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start saolaserve-worker:*
```

Check:

```bash
sudo supervisorctl status
```

## 12.5 Graceful Worker Restart

After a new deployment:

```bash
php artisan queue:restart
```

This signals workers to finish current work and restart.

Supervisor should automatically start replacement workers.

Verify worker health after deployment.

---

# 13. Laravel Reverb Deployment

## 13.1 Purpose

Reverb provides WebSocket communication for TamuTap operational interfaces.

Typical uses:

- New order notifications.
- Kitchen ticket updates.
- Order status changes.
- POS updates.
- Authorized operational notifications.

## 13.2 Reverb Configuration

Use the Reverb configuration appropriate to the installed Laravel package.

Example application configuration:

```dotenv
REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8080
REVERB_SERVER_SCHEME=http
```

The internal Reverb server should normally bind to localhost or a restricted private interface.

Public clients should connect through HTTPS/WSS using the reverse proxy.

## 13.3 Supervisor Configuration

Create:

```bash
sudo nano /etc/supervisor/conf.d/saolaserve-reverb.conf
```

Example:

```ini
[program:saolaserve-reverb]
process_name=%(program_name)s
command=php /var/www/saolaserve/current/artisan reverb:start --host=127.0.0.1 --port=8080
directory=/var/www/saolaserve/current
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/saolaserve-reverb.log
stopwaitsecs=30
```

Apply:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start saolaserve-reverb
```

Verify:

```bash
sudo supervisorctl status
```

## 13.4 Nginx WebSocket Proxy

For a dedicated WebSocket hostname:

```nginx
server {
    listen 443 ssl;
    listen [::]:443 ssl;

    server_name ws.saolaserve.co.tz;

    # SSL certificate paths are configured
    # by the selected certificate management process.

    location / {
        proxy_pass http://127.0.0.1:8080;

        proxy_http_version 1.1;

        proxy_set_header Host $host;
        proxy_set_header Scheme $scheme;

        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "upgrade";

        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;

        proxy_read_timeout 120s;
        proxy_send_timeout 120s;
    }
}
```

The SSL configuration must be completed with valid certificate paths.

Verify the exact WebSocket path and connection behaviour against the deployed Reverb version.

## 13.5 Realtime Security

- Authorize private channels.
- Validate tenant membership.
- Validate branch access.
- Avoid broadcasting sensitive payment information.
- Never rely on frontend channel names as authorization.
- Reconcile state through authenticated API requests after reconnecting.
- Monitor failed WebSocket connections.

---

# 14. HTTPS and SSL Configuration

## 14.1 HTTPS Requirement

All production application traffic must use HTTPS.

The following should be protected:

- Restaurant administration.
- POS.
- Public QR menu.
- API.
- Authentication.
- WebSocket connections.
- Payment-related endpoints.

## 14.2 Install Certbot

For Ubuntu installations using the distribution packages:

```bash
sudo apt install -y certbot python3-certbot-nginx
```

## 14.3 Obtain Certificate

Example:

```bash
sudo certbot --nginx \
    -d app.saolaserve.co.tz \
    -d api.saolaserve.co.tz \
    -d ws.saolaserve.co.tz
```

Use only the hostnames that have been correctly configured and are intended to serve the application.

## 14.4 Certificate Verification

```bash
sudo certbot certificates
```

Test renewal:

```bash
sudo certbot renew --dry-run
```

Confirm automatic renewal is configured and monitored.

## 14.5 HTTPS Enforcement

Configure:

- HTTP to HTTPS redirect.
- Secure session cookies.
- Secure API access.
- WSS for WebSocket connections.
- Appropriate HSTS after validation.

Do not enable HSTS with `includeSubDomains` until every affected subdomain is ready for HTTPS.

---

# 15. Storage and Uploaded Files

## 15.1 Storage Requirements

TamuTap stores files such as:

- Menu images.
- Restaurant logos.
- User profile images, if enabled.
- Generated exports.
- Other authorized documents.

## 15.2 Storage Strategy

For the MVP, local server storage may be used if backups and access controls are correctly configured.

As the platform grows, consider S3-compatible object storage.

## 15.3 File Security

- Validate file extensions and MIME types.
- Restrict file sizes.
- Generate safe filenames.
- Do not trust user-provided filenames.
- Prevent executable uploads.
- Avoid exposing private files through public URLs.
- Enforce tenant authorization for private downloads.
- Back up required files.
- Use a CDN only for content intended to be publicly accessible.

## 15.4 Tenant File Isolation

Tenant-owned files must be stored and retrieved using tenant-aware paths or equivalent ownership controls.

Example logical structure:

```text
storage/
└── app/
    └── tenants/
        ├── TENANT_A/
        │   ├── logos/
        │   ├── menus/
        │   └── exports/
        └── TENANT_B/
            ├── logos/
            ├── menus/
            └── exports/
```

The directory structure alone is not a security boundary.

Server-side authorization must verify tenant ownership before serving files.

---

# 16. Continuous Integration and Continuous Deployment

## 16.1 CI/CD Objectives

CI/CD should make deployments:

- Repeatable.
- Reviewable.
- Testable.
- Traceable.
- Recoverable.

Production deployment must not depend on manually editing application files on the server.

## 16.2 Recommended Workflow

```mermaid
flowchart TD
    A[Developer Creates Feature Branch] --> B[Commit Changes]
    B --> C[Push to Git Repository]
    C --> D[Automated CI Pipeline]
    D --> E[Unit and Feature Tests]
    E --> F[Security and Dependency Checks]
    F --> G{Pipeline Passed?}
    G -->|No| H[Fix and Re-run]
    G -->|Yes| I[Code Review]
    I --> J[Merge to Main]
    J --> K[Deploy to Staging]
    K --> L[Staging Smoke Tests]
    L --> M[QA Approval]
    M --> N[Production Approval]
    N --> O[Production Deployment]
    O --> P[Production Smoke Tests]
    P --> Q[Release Monitoring]
```

## 16.3 Branching Strategy

Recommended:

| Branch | Purpose |
|---|---|
| main | Production-ready code |
| develop | Integration branch, if used |
| feature/* | New functionality |
| bugfix/* | Non-urgent bug fixes |
| hotfix/* | Production-critical fixes |
| release/* | Release preparation, if needed |

The exact branching strategy may be simplified for a small development team.

## 16.4 Pull Request Requirements

Every pull request should include:

- Feature or defect description.
- Related requirement or issue.
- Database changes.
- API changes.
- Security implications.
- Test evidence.
- Screenshots where UI changes apply.
- Migration and rollback considerations.

## 16.5 Deployment Pipeline Responsibilities

The CI pipeline should:

1. Check out the approved commit.
2. Install dependencies.
3. Validate PHP syntax.
4. Run automated tests.
5. Perform dependency security checks.
6. Build frontend assets.
7. Package the release artifact.
8. Deploy to staging.
9. Run smoke tests.
10. Wait for production approval.
11. Deploy the approved release.
12. Run production verification.

Do not expose production secrets to untrusted pull request workflows.

## 16.6 GitHub Actions Example

Illustrative workflow:

```yaml
name: TamuTap CI

on:
  push:
    branches:
      - main
      - develop
  pull_request:

jobs:
  test:
    runs-on: ubuntu-latest

    steps:
      - name: Checkout repository
        uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: mbstring, pdo_mysql, bcmath, redis
          coverage: none

      - name: Install Composer dependencies
        run: composer install --prefer-dist --no-interaction

      - name: Copy environment file
        run: cp .env.example .env

      - name: Generate application key
        run: php artisan key:generate

      - name: Run tests
        run: php artisan test
```

This is a starting example.

Before adopting it:

- Confirm the actual PHP version.
- Configure required database services.
- Configure test environment variables.
- Pin third-party actions to reviewed immutable commit SHAs.
- Add frontend asset builds.
- Add dependency audits.
- Add deployment jobs separately.
- Ensure secrets are protected.

---

# 17. Production Deployment Procedure

## 17.1 Deployment Model

Use release-based deployments where practical.

Each release receives a unique directory.

The active application is selected through a `current` symlink.

Example:

```text
/var/www/saolaserve/
├── current -> releases/20261118-120000
├── releases/
│   ├── 20261117-090000/
│   └── 20261118-120000/
└── shared/
    ├── .env
    └── storage/
```

## 17.2 Standard Deployment Steps

### Step 1 — Confirm Release

Confirm:

- Approved Git commit.
- Passing CI pipeline.
- QA approval.
- Production approval.
- Deployment window.

### Step 2 — Backup

Create or verify the latest database and file backups.

### Step 3 — Create Release Directory

Example:

```bash
RELEASE_ID=$(date +%Y%m%d-%H%M%S)

mkdir -p /var/www/saolaserve/releases/$RELEASE_ID
```

### Step 4 — Deploy Code

Retrieve the approved source or build artifact into the release directory.

Do not deploy unreviewed local working files.

### Step 5 — Install Dependencies

```bash
composer install \
    --no-dev \
    --prefer-dist \
    --optimize-autoloader
```

### Step 6 — Link Shared Configuration and Storage

Link the shared `.env` and storage directories.

Validate that the links point to the correct production paths.

### Step 7 — Build Frontend Assets

Where applicable:

```bash
npm ci
npm run build
```

Use the project's committed lock file.

If the frontend is built in CI, deploy the reviewed build artifact instead.

### Step 8 — Run Database Migrations

```bash
php artisan migrate --force
```

Only after confirming that the migration is safe and approved.

### Step 9 — Cache Configuration

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Step 10 — Switch Active Release

After verifying the new release:

```bash
ln -sfn \
    /var/www/saolaserve/releases/$RELEASE_ID \
    /var/www/saolaserve/current
```

### Step 11 — Reload Services

```bash
sudo systemctl reload php8.3-fpm
sudo systemctl reload nginx
```

Restart or gracefully recycle queue workers:

```bash
cd /var/www/saolaserve/current
php artisan queue:restart
```

Restart Reverb if the deployment changes require it:

```bash
sudo supervisorctl restart saolaserve-reverb
```

### Step 12 — Smoke Test

Verify:

- Application loads.
- Login works.
- Tenant dashboard works.
- QR menu loads.
- POS works.
- Kitchen updates work.
- API works.
- Realtime connection works.
- No critical errors appear.

### Step 13 — Monitor

Monitor the release for errors, failed jobs, and abnormal performance.

### Step 14 — Retain Previous Releases

Keep a controlled number of previous releases for rollback.

Do not delete releases required for an active rollback or incident investigation.

---

# 18. Rollback Strategy

## 18.1 Rollback Objectives

Rollback must restore a known-good application release without introducing additional data loss.

## 18.2 Application Rollback

If the application release is defective:

1. Identify the previous stable release.
2. Confirm database compatibility.
3. Switch the `current` symlink.
4. Reload PHP-FPM and relevant services.
5. Restart queue workers.
6. Verify application health.
7. Record the incident.

Example:

```bash
ln -sfn \
    /var/www/saolaserve/releases/PREVIOUS_RELEASE_ID \
    /var/www/saolaserve/current
```

Then:

```bash
sudo systemctl reload php8.3-fpm
sudo supervisorctl restart saolaserve-worker:*
sudo supervisorctl restart saolaserve-reverb
```

## 18.3 Database Rollback

Application rollback does not automatically reverse database changes.

Database rollback must be handled separately.

Use one of these strategies:

- Backward-compatible schema changes.
- Explicit tested rollback migrations.
- Forward-fix deployment.
- Restore from backup when necessary and approved.

Restoring a production database may discard transactions created after the backup.

Before restoration, assess:

- Orders created after backup.
- Payments recorded after backup.
- Refunds.
- Cashier shifts.
- Customer activity.
- Data reconciliation requirements.

Never automatically restore a database simply because an application deployment failed.

## 18.4 Rollback Acceptance

A rollback is complete only when:

- Application is available.
- Authentication works.
- Critical workflows work.
- Database compatibility is confirmed.
- Queue processing is healthy.
- Realtime communication is healthy.
- No new data integrity issue is present.

---

# 19. Backup and Disaster Recovery

## 19.1 Backup Scope

TamuTap must back up:

1. MySQL database.
2. Required uploaded files.
3. Application environment configuration, securely.
4. Deployment configuration.
5. Infrastructure configuration.
6. Other required persistent application data.

The Git repository is not a substitute for a production data backup.

## 19.2 Backup Schedule

Initial recommendation:

| Backup Type | Frequency | Storage |
|---|---|---|
| Database | Daily | Offsite |
| Database incremental/binlog strategy | According to recovery requirements | Separate protected storage |
| Uploaded files | Daily or according to change volume | Offsite |
| Configuration | After approved changes | Secure backup |
| Full recovery test | Before production and periodically | Isolated environment |

Retention must be defined according to business, operational, privacy, and legal requirements.

## 19.3 MySQL Backup Example

Example logical backup:

```bash
mysqldump \
    --single-transaction \
    --routines \
    --triggers \
    --events \
    -u saolaserve_backup \
    -p saolaserve \
    > saolaserve_backup.sql
```

Use a dedicated backup account with only the privileges required by the backup method.

For larger databases, evaluate physical backups or other appropriate MySQL backup methods.

## 19.4 Backup Encryption

Encrypt backups before transferring or storing them offsite.

Protect encryption keys separately from backup files.

A backup that cannot be decrypted is not a usable backup.

## 19.5 Backup Verification

For every backup cycle:

- Verify backup completion.
- Verify backup file size.
- Verify storage availability.
- Verify encryption.
- Verify upload success.
- Record backup time.
- Alert on failure.

Periodically restore backups into an isolated environment.

## 19.6 Recovery Targets

Initial proposed objectives:

| Metric | Target |
|---|---|
| RPO | 24 hours |
| RTO | 4–8 hours |

These are planning targets only.

If the business requires less data loss, configure more frequent backups or database point-in-time recovery.

## 19.7 Disaster Recovery Procedure

1. Declare the incident.
2. Identify affected infrastructure.
3. Secure available backups.
4. Provision replacement infrastructure.
5. Install required operating system and services.
6. Restore database.
7. Restore application files.
8. Restore configuration and secrets securely.
9. Configure DNS and HTTPS.
10. Verify tenant data.
11. Verify order and payment integrity.
12. Verify queue and realtime services.
13. Perform smoke tests.
14. Reopen service.
15. Document recovery outcome.

---

# 20. Monitoring and Logging

## 20.1 Monitoring Objectives

Monitoring must identify problems before they cause significant operational disruption.

Monitor both infrastructure and application behaviour.

## 20.2 Infrastructure Monitoring

| Metric | Purpose |
|---|---|
| CPU Usage | Detect excessive processing |
| Memory Usage | Detect resource exhaustion |
| Disk Usage | Prevent storage exhaustion |
| Network Traffic | Detect abnormal network behaviour |
| MySQL Availability | Detect database failure |
| Redis Availability | Detect cache/queue failure |
| PHP-FPM Health | Detect application execution problems |
| Nginx Health | Detect web server problems |
| Queue Backlog | Detect delayed jobs |
| Reverb Health | Detect realtime failures |

## 20.3 Application Monitoring

Monitor:

- HTTP 5xx responses.
- Authentication failures.
- Failed orders.
- Failed payment operations.
- Duplicate operation attempts.
- Queue failures.
- Slow endpoints.
- Database exceptions.
- Subscription processing failures.
- Unauthorized access attempts.
- Tenant isolation violations.

## 20.4 Logging

Recommended logs:

```text
storage/logs/
├── laravel.log
├── orders.log
├── payments.log
├── security.log
├── audit.log
└── integrations.log
```

Actual logging channels must be configured according to Laravel's logging architecture.

Do not create duplicate logs unnecessarily.

## 20.5 Sensitive Information

Never log:

- Passwords.
- Password reset tokens.
- Application secrets.
- Payment provider secrets.
- Full authentication tokens.
- Unnecessary personal information.
- Sensitive payment credentials.

Use correlation IDs to connect related requests and operations without exposing secrets.

## 20.6 Alerting

Configure alerts for:

- Application unavailable.
- Database unavailable.
- Disk usage above threshold.
- High memory utilization.
- Failed backup.
- Queue backlog above threshold.
- Repeated payment failures.
- Abnormal 5xx rate.
- Reverb service failure.
- Certificate expiry approaching.

Alert thresholds must be established using actual operating conditions.

---

# 21. Security Hardening Checklist

Before production deployment:

## Server

- [ ] Ubuntu security updates applied.
- [ ] Root SSH login disabled.
- [ ] SSH key authentication verified.
- [ ] Firewall enabled.
- [ ] Unnecessary ports closed.
- [ ] Fail2ban configured.
- [ ] Administrative users reviewed.
- [ ] Server time synchronization enabled.
- [ ] Disk and memory monitoring configured.

## Nginx and PHP

- [ ] HTTPS enabled.
- [ ] TLS configuration reviewed.
- [ ] Server version disclosure minimized.
- [ ] Laravel public directory is the document root.
- [ ] `.env` cannot be accessed publicly.
- [ ] PHP errors are not displayed publicly.
- [ ] Required PHP extensions only.
- [ ] PHP-FPM permissions reviewed.
- [ ] Upload size limits configured.

## MySQL and Redis

- [ ] MySQL not publicly exposed.
- [ ] Dedicated application account configured.
- [ ] Backup account configured.
- [ ] Strong database passwords.
- [ ] Redis not publicly exposed.
- [ ] Redis access restrictions configured.
- [ ] Database backups encrypted.
- [ ] Restore process tested.

## Laravel

- [ ] `APP_ENV=production`.
- [ ] `APP_DEBUG=false`.
- [ ] Production `APP_KEY` preserved.
- [ ] Production secrets protected.
- [ ] Dependencies audited.
- [ ] Authentication configured.
- [ ] Tenant isolation tests passed.
- [ ] Branch authorization tests passed.
- [ ] CSRF protection reviewed.
- [ ] Rate limiting configured.
- [ ] File upload validation enabled.
- [ ] Realtime channel authorization verified.

---

# 22. Scheduled Tasks and Maintenance

## 22.1 Laravel Scheduler

Configure the server cron entry:

```bash
sudo crontab -u www-data -e
```

Add:

```cron
* * * * * cd /var/www/saolaserve/current && php artisan schedule:run >> /dev/null 2>&1
```

The scheduler should run once per minute.

Only define the actual scheduled tasks required by TamuTap.

Examples:

- Subscription expiry checks.
- Grace-period processing.
- Scheduled reports.
- Cleanup of expired temporary records.
- Notification dispatch.
- Operational maintenance.

## 22.2 Maintenance Tasks

| Task | Frequency |
|---|---|
| Review application errors | Daily |
| Check backup status | Daily |
| Review disk usage | Daily |
| Check queue workers | Daily |
| Check database health | Daily |
| Review security alerts | Daily |
| Apply approved security updates | Regularly |
| Review dependency updates | Regularly |
| Test database restoration | Periodically |
| Review server capacity | Monthly |
| Review access accounts | Monthly |
| Review disaster recovery plan | Periodically |

## 22.3 Log Rotation

Configure log rotation for:

- Nginx access logs.
- Nginx error logs.
- Queue worker logs.
- Reverb logs.
- Application logs where stored outside Laravel's normal rotation mechanism.

Avoid unlimited log growth.

---

# 23. Infrastructure Scaling Strategy

## 23.1 Scaling Triggers

Consider infrastructure changes when:

- CPU remains consistently high.
- Memory pressure causes instability.
- Database query latency increases.
- Queue backlog grows continuously.
- Reverb connections exceed practical server capacity.
- Disk space becomes constrained.
- Application response times degrade.
- Backup windows become too long.

## 23.2 Horizontal Application Scaling

When using multiple application servers:

- Keep application releases consistent.
- Share session storage where required.
- Use shared or object-based file storage.
- Use centralized Redis where appropriate.
- Use a shared database service.
- Configure a load balancer.
- Ensure all servers use consistent environment settings.
- Configure health checks.
- Ensure queue jobs are not accidentally processed multiple times without idempotency.

## 23.3 Database Scaling

Possible improvements:

- Query optimization.
- Index review.
- Connection tuning.
- Dedicated database server.
- Read replicas for appropriate read-heavy workloads.
- Database backup optimization.
- Archiving strategy for old operational data.

Do not introduce read replicas until the application correctly handles replication lag and read-after-write requirements.

## 23.4 Realtime Scaling

Possible improvements:

- Dedicated Reverb server.
- Multiple Reverb instances.
- Shared broadcasting infrastructure.
- Load balancing with WebSocket support.
- Connection and event monitoring.

Realtime scaling must preserve tenant and branch authorization.

---

# 24. Production Incident Management

## 24.1 Incident Categories

| Severity | Example |
|---|---|
| Critical | Application unavailable or tenant data exposure |
| High | POS or order processing unavailable |
| Medium | Reports unavailable or delayed |
| Low | Non-critical visual defect |

## 24.2 Incident Response

1. Detect the incident.
2. Record the incident.
3. Assess business impact.
4. Identify affected tenants and branches.
5. Contain the issue.
6. Protect financial and customer data.
7. Notify responsible personnel.
8. Restore service safely.
9. Verify data integrity.
10. Identify root cause.
11. Implement corrective actions.
12. Document lessons learned.

## 24.3 Incident Communication

Communication should explain:

- What service is affected.
- When the issue started.
- Which users may be affected.
- Whether data is at risk.
- What actions are being taken.
- When the next update is expected.
- When service is restored.

Do not make unsupported claims about the security or integrity of data during an active incident.

---

# 25. Deployment Acceptance Checklist

A production deployment is accepted only when the following are confirmed.

## Infrastructure

- [ ] VPS operational.
- [ ] DNS configured.
- [ ] Nginx operational.
- [ ] PHP-FPM operational.
- [ ] MySQL operational.
- [ ] Redis operational.
- [ ] Supervisor operational.
- [ ] Queue workers operational.
- [ ] Reverb operational.
- [ ] HTTPS valid.
- [ ] Firewall configured.

## Application

- [ ] Laravel deployed.
- [ ] Dependencies installed.
- [ ] Production environment configured.
- [ ] Database migrations completed.
- [ ] Storage permissions correct.
- [ ] Application caches prepared.
- [ ] Frontend assets built.
- [ ] Scheduler configured.
- [ ] Error logging enabled.

## Security

- [ ] `APP_DEBUG=false`.
- [ ] Secrets protected.
- [ ] Database not publicly exposed.
- [ ] Redis not publicly exposed.
- [ ] Tenant isolation verified.
- [ ] Branch access verified.
- [ ] Security headers reviewed.
- [ ] Authentication tested.
- [ ] Realtime authorization tested.

## Operations

- [ ] Backup completed.
- [ ] Backup restoration tested.
- [ ] Monitoring enabled.
- [ ] Alerts configured.
- [ ] Deployment procedure documented.
- [ ] Rollback procedure tested.
- [ ] Support process established.
- [ ] Release approval recorded.

---

# 26. Deployment Roadmap

| Phase | Activity | Deliverable |
|---|---|---|
| Phase 1 | VPS and domain preparation | Infrastructure foundation |
| Phase 2 | Ubuntu hardening | Secured server |
| Phase 3 | Nginx and PHP installation | Web application runtime |
| Phase 4 | MySQL and Redis setup | Data and cache services |
| Phase 5 | Laravel deployment | Running application |
| Phase 6 | Queue and Reverb setup | Background and realtime services |
| Phase 7 | HTTPS and DNS verification | Secure public access |
| Phase 8 | CI/CD configuration | Repeatable deployment |
| Phase 9 | Backup and monitoring | Operational protection |
| Phase 10 | Staging and UAT | Verified release |
| Phase 11 | Production pilot | Controlled live operation |
| Phase 12 | Capacity review | Scaling recommendations |

---

# 27. Operational Command Reference

Common commands for administrators:

## Service Status

```bash
sudo systemctl status nginx
sudo systemctl status mysql
sudo systemctl status redis-server
sudo systemctl status php8.3-fpm
```

## Restart Services

```bash
sudo systemctl restart nginx
sudo systemctl restart mysql
sudo systemctl restart redis-server
sudo systemctl restart php8.3-fpm
```

Use restarts only when required. Prefer reloads where supported and appropriate.

## Supervisor

```bash
sudo supervisorctl status
sudo supervisorctl restart saolaserve-worker:*
sudo supervisorctl restart saolaserve-reverb
```

## Laravel

```bash
php artisan about
php artisan migrate:status
php artisan queue:restart
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Run commands from the active release directory.

## Nginx

```bash
sudo nginx -t
sudo systemctl reload nginx
```

## Logs

```bash
sudo journalctl -u nginx -n 100
sudo journalctl -u mysql -n 100
sudo journalctl -u redis-server -n 100
```

Laravel logs:

```bash
tail -f storage/logs/laravel.log
```

## Server Resources

```bash
htop
df -h
free -h
uptime
```

These commands are operational references. Production access should be restricted to authorized administrators.

---

# 28. Assumptions and Open Decisions

| ID | Decision | Proposed Approach | Status |
|---|---|---|---|
| DEP-OD-001 | Initial hosting | Ubuntu VPS | Proposed |
| DEP-OD-002 | Web server | Nginx | Proposed |
| DEP-OD-003 | PHP version | Laravel-compatible supported release | To Confirm |
| DEP-OD-004 | Database | MySQL 8.0+ | Proposed |
| DEP-OD-005 | Cache and queues | Redis | Proposed |
| DEP-OD-006 | Realtime | Laravel Reverb | Proposed |
| DEP-OD-007 | Process manager | Supervisor | Proposed |
| DEP-OD-008 | CI/CD | GitHub Actions or GitLab CI | To Confirm |
| DEP-OD-009 | Backup storage | Encrypted offsite storage | Required |
| DEP-OD-010 | File storage | Local storage initially; object storage later | Proposed |
| DEP-OD-011 | Monitoring | Infrastructure and application monitoring | Required |
| DEP-OD-012 | Deployment model | Release directories and symlink switching | Proposed |
| DEP-OD-013 | Initial RPO | 24 hours | Proposed |
| DEP-OD-014 | Initial RTO | 4–8 hours | Proposed |
| DEP-OD-015 | High availability | Future infrastructure phase | Deferred |

---

# 29. Final Deployment Acceptance Criteria

TamuTap deployment infrastructure is considered ready for controlled production use when:

1. The production VPS is configured and secured.
2. Domain and DNS resolution work correctly.
3. Nginx and PHP-FPM serve the Laravel application.
4. MySQL is secured and accessible to the application.
5. Redis is operational and protected.
6. Queue workers execute background jobs.
7. Reverb supports authorized real-time communication.
8. HTTPS is valid and enforced.
9. Production configuration is protected.
10. Tenant and branch isolation have been tested.
11. Automated deployment procedures are documented.
12. Database migrations have been tested.
13. Backups are generated and stored offsite.
14. Restoration has been demonstrated.
15. Monitoring and alerting are operational.
16. Rollback procedures are documented.
17. Critical production smoke tests pass.
18. Technical and product owners approve deployment.

---

# 30. Conclusion

TamuTap must be deployed using a repeatable, secure, and maintainable infrastructure process.

The initial VPS architecture provides a practical starting point for the first restaurant pilot while preserving a clear path toward dedicated application servers, database infrastructure, object storage, and horizontally scalable realtime services.

Deployment quality is especially important for a restaurant SaaS platform because operational failures can interrupt customer ordering, kitchen preparation, cashier activities, and financial reporting.

The infrastructure must therefore prioritize:

- Secure server configuration.
- Reliable application execution.
- Database integrity.
- Queue and realtime reliability.
- Tenant data protection.
- Backup and recovery.
- Controlled releases.
- Continuous monitoring.
- Measured infrastructure scaling.

---

# 31. Document Approval

| Role | Name | Signature | Date |
|---|---|---|---|
| Prepared By | TamuTap Development Team | | |
| Reviewed By | DevOps / Infrastructure Lead | | |
| Reviewed By | Technical Lead | | |
| Approved By | Product Owner | | |

**Document ID:** SS-DEP-008  
**Document Version:** 1.0  
**Product:** TamuTap  
**Status:** Draft for Implementation
