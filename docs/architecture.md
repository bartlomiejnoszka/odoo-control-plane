# Architecture

## Context

This MVP is a local demo control plane for Odoo instance management. It mirrors the shape of a production platform without trying to be production-grade on day one.

The application is built around Symfony and EasyAdmin. Admin users manage customers, servers, Odoo instances, and Ansible jobs from a web UI. Long-running infrastructure actions are dispatched through Symfony Messenger and executed by a worker. Ansible playbooks live in the Symfony repository.

## High-Level Flow

```mermaid
flowchart TD
    Admin["Admin user"] --> EasyAdmin["Symfony EasyAdmin"]
    EasyAdmin --> Doctrine["Doctrine ORM"]
    EasyAdmin --> Messenger["Symfony Messenger"]
    Messenger --> Worker["Messenger worker"]
    Worker --> Runner["Ansible runner service"]
    Runner --> Playbooks["Ansible playbooks in repo"]
    Playbooks --> Servers["Demo servers"]
    Servers --> Compose["Docker Compose"]
    Compose --> Odoo["Odoo container"]
    Worker --> Logs["AnsibleJob status and logs"]
    Logs --> Doctrine
```

## Main Components

### Symfony Web App

Responsibilities:

- Provide EasyAdmin CRUD screens.
- Expose instance actions such as provision, restart, update, and retry job.
- Validate that actions are allowed for the current instance state.
- Dispatch Ansible jobs to Symfony Messenger.
- Display job status and captured logs.

### EasyAdmin

Initial admin sections:

- Customers
- Servers
- Odoo instances
- Ansible jobs
- Ansible playbooks

Only one admin user is required for the MVP.

### Symfony Messenger

Messenger is used so infrastructure actions do not run inside the HTTP request.

The MVP should use Doctrine transport because it is simple, local, and easy to demonstrate.

Expected message:

- `RunAnsibleJobMessage`

Expected handler:

- `RunAnsibleJobHandler`

### Ansible Runner Service

Symfony should not build shell commands directly inside controllers.

Use a small application service responsible for:

- Resolving the playbook path.
- Preparing inventory variables from Doctrine entities.
- Executing `ansible-playbook`.
- Capturing stdout, stderr, exit code, started time, and finished time.
- Updating the `AnsibleJob` record.

For local demo mode, this runner can initially support a safe dry-run or localhost inventory.

### Ansible Playbooks

Playbooks live inside the Symfony repository:

```text
ansible/
  inventory/
  playbooks/
    provision_odoo.yml
    restart_odoo.yml
    update_odoo.yml
  roles/
    odoo_compose/
```

The playbooks should target Docker Compose based Odoo instances.

### Docker Compose

Each Odoo instance is modeled as one Docker Compose project running at least:

- Odoo container
- PostgreSQL container, if needed for local demo simplicity

For the MVP, one Odoo instance maps to one Odoo Docker container.

## Data Model

### Customer

Represents the tenant or business owner of one or more Odoo instances.

Suggested fields:

- `id`
- `name`
- `contactEmail`
- `createdAt`
- `updatedAt`

Relationships:

- One customer has many Odoo instances.

### Server

Represents a machine where Docker Compose projects can run.

Suggested fields:

- `id`
- `name`
- `hostname`
- `sshHost`
- `sshPort`
- `sshUser`
- `sshKeyPath`
- `region`
- `role`
- `cpuCores`
- `memoryMb`
- `status`
- `createdAt`
- `updatedAt`

Relationships:

- One server has many Odoo instances.

### OdooInstance

Represents a managed Odoo environment.

Suggested fields:

- `id`
- `customer`
- `server`
- `name`
- `subdomain`
- `odooVersion`
- `status`
- `databaseName`
- `adminEmail`
- `composeProjectName`
- `containerName`
- `createdAt`
- `updatedAt`
- `lastProvisionedAt`
- `lastUpdatedAt`

Suggested statuses:

- `draft`
- `provisioning`
- `running`
- `restarting`
- `updating`
- `failed`
- `stopped`

### AnsiblePlaybook

Represents an allowed automation action.

Suggested fields:

- `id`
- `name`
- `action`
- `path`
- `description`
- `enabled`
- `createdAt`
- `updatedAt`

Suggested actions:

- `provision`
- `restart`
- `update`

### AnsibleJob

Represents one execution of an Ansible playbook.

Suggested fields:

- `id`
- `odooInstance`
- `server`
- `playbook`
- `action`
- `status`
- `requestedBy`
- `stdoutLog`
- `stderrLog`
- `exitCode`
- `startedAt`
- `finishedAt`
- `createdAt`
- `updatedAt`
- `retryOf`

Suggested statuses:

- `pending`
- `running`
- `success`
- `failed`
- `cancelled`

## Action Rules

### Provision

Allowed when:

- Odoo instance status is `draft` or `failed`.

Effect:

- Create an `AnsibleJob` with action `provision`.
- Set instance status to `provisioning`.
- Worker runs `provision_odoo.yml`.
- On success, set instance status to `running`.
- On failure, set instance status to `failed`.

### Restart

Allowed when:

- Odoo instance status is `running` or `failed`.

Effect:

- Create an `AnsibleJob` with action `restart`.
- Set instance status to `restarting`.
- Worker runs `restart_odoo.yml`.
- On success, set instance status to `running`.
- On failure, set instance status to `failed`.

### Update

Allowed when:

- Odoo instance status is `running` or `failed`.

Effect:

- Create an `AnsibleJob` with action `update`.
- Set instance status to `updating`.
- Worker runs `update_odoo.yml`.
- On success, set instance status to `running`.
- On failure, set instance status to `failed`.

### Retry

Allowed when:

- Ansible job status is `failed`.

Effect:

- Create a new `AnsibleJob` with `retryOf` pointing to the failed job.
- Dispatch the same action again.

## Security Model

The MVP assumes a single admin user.

Secrets are stored in the application configuration or database for demo purposes. This is acceptable for the portfolio MVP, but should be called out clearly during interviews as a simplification.

Production alternatives:

- Symfony secrets vault
- External secret manager
- SSH agent forwarding
- Per-server deployment users with restricted permissions
- Audit log for all infrastructure actions

## Local Demo Strategy

The simplest demo should run on one machine first:

- Symfony app runs locally.
- Messenger worker runs locally.
- Ansible targets localhost or a local demo host.
- Docker Compose creates Odoo projects locally.

This keeps the first implementation easy to test while still showing the control-plane pattern.

## Deliberate Non-Goals

Not included in the first MVP:

- Backups and restores
- High availability
- PostgreSQL replication
- Nginx reverse proxy automation
- Multi-user RBAC
- Billing
- Monitoring and alerting
- Kubernetes
- Real production secret management
