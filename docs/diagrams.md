# Diagrams

These Mermaid diagrams are meant for interview discussion. They describe the
shape of the MVP and the production-minded boundaries, while keeping the current
implementation intentionally small.

## C4 Context

```mermaid
C4Context
title Odoo Control Plane MVP - System Context

Person(admin, "Admin", "Platform engineer or founder managing Odoo instances")
System(controlPlane, "Odoo Control Plane", "Symfony and EasyAdmin application for managing Odoo environments")
System_Ext(ansible, "Ansible", "Automation runner used for instance lifecycle actions")
System_Ext(dockerHost, "Docker Compose Host", "Local demo host running Odoo and PostgreSQL containers")
System_Ext(odooUsers, "Odoo Users", "Business users who access provisioned Odoo instances")

Rel(admin, controlPlane, "Manages customers, servers, instances, playbooks, and jobs", "Browser")
Rel(controlPlane, ansible, "Runs provision, restart, and update playbooks", "ansible-playbook")
Rel(ansible, dockerHost, "Creates and manages Docker Compose projects", "Docker Compose")
Rel(odooUsers, dockerHost, "Use Odoo once an instance is running", "HTTP")

UpdateLayoutConfig($c4ShapeInRow="2", $c4BoundaryInRow="1")
```

## C4 Container

```mermaid
C4Container
title Odoo Control Plane MVP - Container Diagram

Person(admin, "Admin", "Platform engineer or founder")

System_Boundary(controlPlane, "Odoo Control Plane") {
  Container(web, "Symfony Web App", "PHP 8.4 / Symfony / EasyAdmin", "Admin UI, CRUD screens, action validation, and job creation")
  Container(worker, "Messenger Worker", "Symfony Console", "Consumes queued jobs and executes the Ansible runner service")
  ContainerDb(appDb, "Application Database", "MySQL 8", "Doctrine entities, admin data, jobs, logs, and Doctrine Messenger queue")
  Container(playbooks, "Ansible Playbooks", "YAML", "Versioned provision, restart, and update automation")
}

System_Ext(dockerHost, "Local Docker Compose Host", "Runs generated Odoo and PostgreSQL Compose projects")

Rel(admin, web, "Uses", "HTTP Basic / browser")
Rel(web, appDb, "Reads and writes control-plane data", "Doctrine ORM")
Rel(web, appDb, "Queues RunAnsibleJobMessage", "Doctrine Messenger transport")
Rel(worker, appDb, "Consumes queued messages and updates job lifecycle", "Doctrine")
Rel(worker, playbooks, "Executes selected playbook", "Symfony Process")
Rel(playbooks, dockerHost, "Manages Odoo Compose projects", "docker compose")
Rel(worker, appDb, "Stores stdout, stderr, exit code, and final status", "Doctrine ORM")

UpdateLayoutConfig($c4ShapeInRow="2", $c4BoundaryInRow="1")
```

## Activity: Provision Instance

```mermaid
flowchart TD
    start([Admin opens Odoo instance]) --> statusCheck{Instance status is draft or failed?}
    statusCheck -- No --> blocked[Show validation warning in EasyAdmin]
    blocked --> stopBlocked([No job created])

    statusCheck -- Yes --> click[Admin clicks Provision]
    click --> createJob[Create AnsibleJob with pending status]
    createJob --> markProvisioning[Set OdooInstance status to provisioning]
    markProvisioning --> dispatch[Dispatch RunAnsibleJobMessage]
    dispatch --> queued[(Doctrine Messenger queue)]
    queued --> worker[Messenger worker receives message]
    worker --> running[Set job status to running and startedAt]
    running --> runner[AnsibleRunner resolves playbook and extra vars]
    runner --> mode{ANSIBLE_RUNNER_MODE}

    mode -- simulate --> simulated[Generate local demo logs]
    mode -- process --> execute[Run ansible-playbook provision_odoo.yml]

    simulated --> result{Successful?}
    execute --> result

    result -- Yes --> success[Set job success, exitCode 0, save logs]
    success --> instanceRunning[Set instance status to running and lastProvisionedAt]
    instanceRunning --> done([Provision complete])

    result -- No --> failed[Set job failed, save stderr and exit code]
    failed --> instanceFailed[Set instance status to failed]
    instanceFailed --> doneFailed([Ready for retry])
```

## Activity: Retry Failed Job

```mermaid
flowchart TD
    start([Admin opens failed Ansible job]) --> failedCheck{Job status is failed?}
    failedCheck -- No --> blocked[Hide or reject retry action]
    blocked --> stopBlocked([No retry created])

    failedCheck -- Yes --> click[Admin clicks Retry]
    click --> clone[Create new AnsibleJob with same action and retryOf link]
    clone --> transition[Set instance transition status]
    transition --> dispatch[Dispatch RunAnsibleJobMessage]
    dispatch --> queue[(Doctrine Messenger queue)]
    queue --> worker[Messenger worker processes retry job]
    worker --> run[Run simulated or real Ansible execution]
    run --> result{Successful?}
    result -- Yes --> success[Persist success logs and set instance running]
    result -- No --> fail[Persist failure logs and keep instance failed]
    success --> done([Retry finished])
    fail --> done
```
