# ADR 0001: Use Symfony and EasyAdmin as the Control Plane

## Status

Accepted

## Context

The target role asks for a mix of Symfony backend development and infrastructure automation. The MVP should show both sides without spending too much time on custom UI.

## Decision

Use Symfony as the backend application and EasyAdmin as the management interface.

## Consequences

Benefits:

- Fast CRUD implementation.
- Clear fit for the job description.
- Less time spent designing custom UI.
- Easy to demonstrate domain modeling and platform actions.

Tradeoffs:

- UI will look like an admin tool, not a polished customer-facing product.
- Custom workflows may need EasyAdmin custom actions and controllers.

