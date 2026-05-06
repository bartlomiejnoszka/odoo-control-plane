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
- [Future Prompts](docs/prompts/future-prompts.md)
- [ADRs](docs/adr)

## Local Setup

Install PHP dependencies:

```bash
composer install
```

Start the local MySQL service, if you use Docker Compose:

```bash
docker compose up -d database
```

Create the database and run migrations:

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate
```

Start the Symfony local web server:

```bash
symfony server:start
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

## Environment

The default `.env` is local-demo friendly:

- `DATABASE_URL` uses MySQL 8 at `127.0.0.1:3306/odoo-platform`.
- `MESSENGER_TRANSPORT_DSN` uses Doctrine transport with `auto_setup=1`.
- `ANSIBLE_RUNNER_MODE` uses `simulate`, so jobs save realistic logs without requiring Ansible.
- `ADMIN_EMAIL` and `ADMIN_PASSWORD_HASH` define the single demo admin user.

Use `.env.local` for machine-specific overrides. See `.env.local.example`.
