# Interview Demo Notes

This project is a compact Symfony control plane for managing Docker Compose
based Odoo instances with EasyAdmin, Doctrine, Messenger, and Ansible.

## Demo Flow

1. Open `/admin` with `admin@example.com` / `admin`.
2. Show Customers, Servers, Odoo instances, Ansible playbooks, and Ansible jobs.
3. Open `Retail Staging` and click `Provision`.
4. Run `php bin/console messenger:consume async -vv` to process the queued job.
5. Refresh the job detail page and show status, exit code, stdout, stderr, and the instance status transition.
6. Open `Acme Production` to show restart and update actions on a running instance.
7. Open the failed job for `Acme Failed Upgrade` and use `Retry`.

## What This Demonstrates

- Symfony owns the control-plane model and user workflow.
- EasyAdmin gives a fast, inspectable admin UI.
- Doctrine models customers, servers, instances, playbooks, and jobs.
- Messenger keeps infrastructure actions out of HTTP requests.
- Ansible playbooks are treated as versioned automation owned by the repo.
- Job logs and exit codes are persisted for support/debugging conversations.

## Intentional MVP Simplifications

- Authentication is one demo admin user from environment variables.
- Messenger uses Doctrine transport instead of RabbitMQ, Redis, or SQS.
- `ANSIBLE_RUNNER_MODE=simulate` is the default so the demo works without Ansible or Docker.
- Docker Compose targets localhost and writes generated projects under `ansible/runtime/`.
- Server SSH details are modeled, but the local runner currently executes against localhost.
- Secrets such as SSH key paths and demo passwords are simple fields/config values.
- There is no backup/restore flow, monitoring, billing, RBAC, audit log, or HA design yet.

## What Would Change In Production

- Replace the single admin user with real identity, RBAC, and action audit logging.
- Move secrets to Symfony secrets, Vault, SOPS, cloud secret managers, or SSH agent based access.
- Use a durable queue backend and separate worker fleet with retry/dead-letter monitoring.
- Run Ansible against real inventories with locked-down deployment users and CI-linted playbooks.
- Add observability: structured logs, metrics, traces, job duration alerts, and incident notes.
- Add backup/restore, PostgreSQL replication, Nginx/TLS automation, capacity checks, and health probes.
- Add stronger state-machine protection so concurrent operations cannot fight over one instance.
- Add automated tests around action rules, job lifecycle transitions, and runner failure modes.

## Useful Talking Point

The MVP is deliberately small, but it keeps the production shape: a Symfony
control plane records desired actions, a queue decouples user intent from
infrastructure work, Ansible performs the host lifecycle, and the database keeps
the operational history visible to support and engineering.
