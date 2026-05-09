# Local Ansible Playbooks

These playbooks are intentionally small and local-demo friendly. The Symfony
worker passes instance data as JSON extra vars when `ANSIBLE_RUNNER_MODE=process`
is enabled.

Example:

```bash
ANSIBLE_RUNNER_MODE=process php bin/console messenger:consume async -vv
```

The generated Docker Compose projects live under `ansible/runtime/`, which is
ignored by Git. If Docker Compose is not installed, the role still renders the
compose file and logs a friendly skip message so the MVP demo can continue.

For local browser checks, Odoo is exposed on a deterministic host port:

```text
18000 + Odoo instance id
```

For example, instance id `6` is available at `http://127.0.0.1:18006` after the
Compose project finishes starting.
