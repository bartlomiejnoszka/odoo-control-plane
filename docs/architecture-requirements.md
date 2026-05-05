# Architecture Requirements

## Product Intent

Create a simple but credible Symfony platform demo that shows how backend platform features and infrastructure automation can work together.

The app should demonstrate:

- Symfony domain modeling.
- EasyAdmin management UI.
- Symfony Messenger async processing.
- Doctrine-backed job tracking.
- Ansible playbook execution.
- Docker Compose based Odoo lifecycle management.

## Primary User

The primary user is a single technical admin.

This admin can:

- Create customers.
- Register servers.
- Create Odoo instance records.
- Trigger provisioning, restart, update, and retry actions.
- Inspect job status and logs.

## Functional Requirements

### Customers

- The admin can create, edit, list, and delete customers.
- A customer can own multiple Odoo instances.

### Servers

- The admin can create, edit, list, and delete servers.
- Server records include SSH and capacity metadata.
- Server records can be used by Ansible jobs.

### Odoo Instances

- The admin can create, edit, list, and delete Odoo instances.
- Each Odoo instance belongs to one customer.
- Each Odoo instance runs on one server.
- Each Odoo instance maps to one Docker Compose project and one Odoo container.
- The admin can trigger provision, restart, and update actions.

### Ansible Playbooks

- The app keeps an allow-list of playbooks.
- The admin can see which playbooks are available.
- Disabled playbooks cannot be executed.

### Ansible Jobs

- Each action creates an Ansible job record.
- Jobs run asynchronously through Symfony Messenger.
- Jobs store status, timestamps, exit code, stdout, and stderr.
- Failed jobs can be manually retried.

## Non-Functional Requirements

### Simplicity

Prefer boring, understandable implementation choices.

The MVP should be easy to explain in an interview and easy to extend later.

### Demo Safety

The app should default to local demo behavior.

Dangerous commands should be isolated inside Ansible playbooks and runner services, not scattered across controllers.

### Observability

Each automation run must leave a readable trace:

- Who requested it, if user tracking exists.
- Which instance it targeted.
- Which server it targeted.
- Which playbook ran.
- Whether it succeeded.
- What Ansible printed.

### Extensibility

The design should allow future additions:

- Backups
- Restores
- Nginx virtual hosts
- PostgreSQL tuning
- Monitoring
- Multi-user roles
- Real secret management

## Constraints

- Symfony application.
- EasyAdmin for management UI.
- Doctrine ORM for persistence.
- Symfony Messenger with Doctrine transport.
- Ansible playbooks stored in the repository.
- Docker Compose for Odoo demo environments.
- Single admin user for MVP.
- No backup feature in the first MVP.

## Acceptance Criteria

The first complete MVP is done when:

- A Symfony app can be run locally.
- EasyAdmin exposes Customer, Server, OdooInstance, AnsiblePlaybook, and AnsibleJob sections.
- The admin can create a customer, server, and Odoo instance.
- The admin can click provision, restart, and update actions for an instance.
- Each action creates a queued job.
- A Messenger worker processes the job.
- Job status and logs are visible in EasyAdmin.
- Failed jobs can be retried manually.

