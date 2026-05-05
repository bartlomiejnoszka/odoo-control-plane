# ADR 0005: Use Demo-Grade Secret Storage

## Status

Accepted

## Context

The MVP is intended to demonstrate architecture and basic tool knowledge. Full production secret management would add complexity that does not help the first demo.

## Decision

Allow SSH key paths and simple secrets to be stored in application configuration or database fields for the MVP.

## Consequences

Benefits:

- Easy local setup.
- Faster implementation.
- Good enough for a controlled demo.

Tradeoffs:

- Not suitable for production as-is.
- Production would need a secret manager, stronger access controls, and audit logging.

