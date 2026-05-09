# Odoo Control Plane MVP

Small Symfony MVP for managing demo Odoo instances with EasyAdmin, Symfony Messenger, Doctrine, Docker Compose, and Ansible.

The project is intended as a portfolio/interview demo for a Senior Platform / DevOps Engineer role where Symfony backend work meets infrastructure automation.

## MVP Goal

Build a simple control plane that can:

- Manage customers.
- Manage infrastructure servers.
- Manage Odoo instances as Docker Compose based environments.
- Trigger Ansible-backed actions from EasyAdmin.
- Run actions asynchronously with Symfony Messenger and Doctrine transport.
- Store job status and Ansible output logs.
- Allow manual retry of failed jobs.

## First Actions

The first supported instance actions should be:

- Provision a new Odoo instance.
- Restart an existing Odoo instance.
- Update an existing Odoo instance.

Backups and restores are intentionally out of scope for the first MVP.

## Documentation

- [Architecture](docs/architecture.md)
- [Architecture Requirements](docs/architecture-requirements.md)
- [Diagrams](docs/diagrams.md)
- [Interview Demo Notes](docs/interview-demo.md)
- [Future Prompts](docs/prompts/future-prompts.md)
- [ADRs](docs/adr)

## Local Setup

Install PHP dependencies:

```bash
composer install
```

Start the local MySQL service:

```bash
docker compose up -d database
```

Create the database and run migrations:

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate
```

Seed interview demo data:

```bash
php bin/console app:demo:seed
```

The seed command is idempotent, so it is safe to rerun when you want to restore
the demo records.

Start the Symfony local web server:

```bash
symfony server:start
```

If the Symfony CLI is not installed, use PHP's built-in server:

```bash
php -S 127.0.0.1:8000 -t public
```

Open the admin area:

```text
http://127.0.0.1:8000/admin
```

Demo credentials:

```text
Username: admin@example.com
Password: admin
```

Run the Messenger worker when async jobs are added:

```bash
php bin/console messenger:consume async -vv
```

The Ansible runner defaults to local demo simulation:

```text
ANSIBLE_RUNNER_MODE=simulate
```

Use `ANSIBLE_RUNNER_MODE=process` when you want the worker to execute `ansible-playbook`.

## Fresh Checkout Demo Script

From a clean clone, the quickest local demo path is:

```bash
composer install
docker compose up -d database
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:demo:seed
symfony server:start
```

In a second terminal, process queued jobs:

```bash
php bin/console messenger:consume async -vv
```

Demo path:

- Open `http://127.0.0.1:8000/admin`.
- Use `admin@example.com` / `admin`.
- Provision `Retail Staging`.
- Restart or update `Acme Production`.
- Retry the failed job for `Acme Failed Upgrade`.

## Environment

The default `.env` is local-demo friendly:

- `DATABASE_URL` uses MySQL 8 at `127.0.0.1:3306/odoo-platform`.
- `MESSENGER_TRANSPORT_DSN` uses Doctrine transport with `auto_setup=1`.
- `ODOO_INSTANCE_BASE_DOMAIN` is the base domain used to build Odoo instance domains from admin-entered subdomains.
- `ANSIBLE_RUNNER_MODE` uses `simulate`, so jobs save realistic logs without requiring Ansible.
- `ADMIN_EMAIL` and `ADMIN_PASSWORD_HASH` define the single demo admin user.

Use `.env.local` for machine-specific overrides. See `.env.local.example`.
