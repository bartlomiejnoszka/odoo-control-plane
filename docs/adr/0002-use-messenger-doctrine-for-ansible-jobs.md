# ADR 0002: Use Symfony Messenger with Doctrine Transport for Ansible Jobs

## Status

Accepted

## Context

Provisioning, restarting, and updating Odoo instances are infrastructure tasks that may take longer than a normal HTTP request. The MVP should show asynchronous platform behavior without requiring Redis, RabbitMQ, or another service.

## Decision

Use Symfony Messenger with Doctrine transport for queued Ansible jobs.

## Consequences

Benefits:

- Simple local setup.
- Good fit with Doctrine and Symfony.
- Demonstrates async architecture clearly.
- Avoids running Ansible directly inside web requests.

Tradeoffs:

- Doctrine transport is not ideal for high-volume production workloads.
- A real platform might use Redis, RabbitMQ, SQS, or another queue backend.

