# Future Prompts

Use these prompts to continue implementation in focused steps.

## Prompt 1: Scaffold Symfony Project

Create a Symfony app for this Odoo Control Plane MVP. Use Doctrine ORM, Symfony Messenger with Doctrine transport, EasyAdmin, security for a single admin user, and MakerBundle if appropriate. Follow the docs in `docs/architecture.md` and `docs/architecture-requirements.md`. Keep implementation simple and local-demo friendly.

Expected result:

- Symfony project bootstrapped.
- Required packages installed.
- Basic `.env` documented.
- App can start locally.

## Prompt 2: Create Entities and Migrations

Create Doctrine entities and migrations for Customer, Server, OdooInstance, AnsiblePlaybook, and AnsibleJob. Use the fields and relationships from `docs/architecture.md`. Add simple enum-like constants for statuses and actions unless native enums are already preferred by the project style.

Expected result:

- Entities created.
- Migrations generated.
- Relationships mapped.
- Basic validation added where useful.

## Prompt 3: Build EasyAdmin CRUD

Create EasyAdmin dashboard and CRUD controllers for Customer, Server, OdooInstance, AnsiblePlaybook, and AnsibleJob. Make job logs readable, prevent editing fields that should be system-managed, and keep the UI simple.

Expected result:

- Admin dashboard works.
- CRUD pages exist.
- Important fields are displayed.
- Logs are readable.

## Prompt 4: Add Messenger Job Flow

Implement the async Ansible job flow. Add `RunAnsibleJobMessage`, `RunAnsibleJobHandler`, and an application service that updates job lifecycle state. Use Doctrine Messenger transport.

Expected result:

- Instance actions create jobs.
- Jobs move through `pending`, `running`, `success`, and `failed`.
- Worker can process jobs.
- Logs and exit codes are saved.

## Prompt 5: Add EasyAdmin Actions

Add EasyAdmin custom actions for OdooInstance: provision, restart, and update. Add an AnsibleJob retry action. Use the action rules documented in `docs/architecture.md`.

Expected result:

- Buttons appear in the right admin screens.
- Actions validate current state.
- Actions dispatch Messenger jobs.
- Failed jobs can be retried.

## Prompt 6: Add Ansible Playbooks

Create minimal Ansible playbooks inside the Symfony repository for provisioning, restarting, and updating Docker Compose based Odoo instances. Keep them local-demo friendly.

Expected result:

- `ansible/playbooks/provision_odoo.yml`
- `ansible/playbooks/restart_odoo.yml`
- `ansible/playbooks/update_odoo.yml`
- Minimal role or tasks for Docker Compose lifecycle.

## Prompt 7: Polish Demo Narrative

Prepare this project for an interview demo. Add seed data, README instructions, and a short architecture note explaining what is intentionally simplified and what would change in production.

Expected result:

- Demo can be run from fresh checkout.
- Seed data exists.
- Interview talking points are clear.

