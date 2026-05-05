# Architecture Decision Records

This directory contains lightweight ADRs for the Odoo Control Plane MVP.

## Accepted Decisions

- [ADR 0001: Use Symfony and EasyAdmin as the Control Plane](0001-use-symfony-easyadmin-control-plane.md)
- [ADR 0002: Use Symfony Messenger with Doctrine Transport for Ansible Jobs](0002-use-messenger-doctrine-for-ansible-jobs.md)
- [ADR 0003: Store Ansible Playbooks in the Symfony Repository](0003-store-ansible-playbooks-in-repository.md)
- [ADR 0004: Model Each Odoo Instance as a Docker Compose Project](0004-model-odoo-instance-as-docker-compose-project.md)
- [ADR 0005: Use Demo-Grade Secret Storage](0005-use-demo-grade-secret-storage.md)

## ADR Template

Use this structure for future decisions:

```markdown
# ADR 0000: Title

## Status

Proposed | Accepted | Superseded

## Context

What problem or constraint forced a decision?

## Decision

What are we choosing?

## Consequences

What gets easier, what gets harder, and what should be revisited later?
```

