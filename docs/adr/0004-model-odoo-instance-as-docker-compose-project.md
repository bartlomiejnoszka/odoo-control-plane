# ADR 0004: Model Each Odoo Instance as a Docker Compose Project

## Status

Accepted

## Context

The MVP should provision and manage Odoo instances without requiring complex infrastructure. Docker Compose is simpler than managing bare-metal services or Kubernetes for a portfolio demo.

## Decision

Represent each Odoo instance as one Docker Compose project with one Odoo container.

## Consequences

Benefits:

- Simple mental model.
- Easy local demo.
- Good stepping stone to production automation conversations.

Tradeoffs:

- This is not a complete production architecture for thousands of instances.
- Networking, persistent volumes, backups, and PostgreSQL operations will need more design later.

