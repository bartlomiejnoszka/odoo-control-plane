# ADR 0003: Store Ansible Playbooks in the Symfony Repository

## Status

Accepted

## Context

The MVP needs to show how the Symfony control plane connects to infrastructure automation. Keeping playbooks in the same repository makes the demo easier to understand and run.

## Decision

Store Ansible playbooks under `ansible/` in the Symfony repository.

## Consequences

Benefits:

- One repository contains the full demo.
- Easier local setup.
- Clear relationship between platform actions and automation code.

Tradeoffs:

- A real company may prefer a separate infrastructure repository.
- Playbook release cadence is tied to application release cadence.

