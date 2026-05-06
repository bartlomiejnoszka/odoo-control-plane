<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260505202821 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create Odoo control plane domain tables and Doctrine Messenger transport table.';
    }

    public function up(Schema $schema): void
    {
        $customer = $schema->createTable('customer');
        $customer->addColumn('id', 'integer', ['autoincrement' => true]);
        $customer->addColumn('name', 'string', ['length' => 160]);
        $customer->addColumn('contact_email', 'string', ['length' => 180]);
        $customer->addColumn('created_at', 'datetime_immutable');
        $customer->addColumn('updated_at', 'datetime_immutable');
        $customer->setPrimaryKey(['id']);

        $server = $schema->createTable('managed_server');
        $server->addColumn('id', 'integer', ['autoincrement' => true]);
        $server->addColumn('name', 'string', ['length' => 120]);
        $server->addColumn('hostname', 'string', ['length' => 255]);
        $server->addColumn('ssh_host', 'string', ['length' => 255]);
        $server->addColumn('ssh_port', 'integer');
        $server->addColumn('ssh_user', 'string', ['length' => 80]);
        $server->addColumn('ssh_key_path', 'string', ['length' => 255]);
        $server->addColumn('region', 'string', ['length' => 80, 'notnull' => false]);
        $server->addColumn('role', 'string', ['length' => 80, 'notnull' => false]);
        $server->addColumn('cpu_cores', 'integer', ['notnull' => false]);
        $server->addColumn('memory_mb', 'integer', ['notnull' => false]);
        $server->addColumn('status', 'string', ['length' => 40]);
        $server->addColumn('created_at', 'datetime_immutable');
        $server->addColumn('updated_at', 'datetime_immutable');
        $server->setPrimaryKey(['id']);

        $playbook = $schema->createTable('ansible_playbook');
        $playbook->addColumn('id', 'integer', ['autoincrement' => true]);
        $playbook->addColumn('name', 'string', ['length' => 120]);
        $playbook->addColumn('action', 'string', ['length' => 40]);
        $playbook->addColumn('path', 'string', ['length' => 255]);
        $playbook->addColumn('description', 'text', ['notnull' => false]);
        $playbook->addColumn('enabled', 'boolean');
        $playbook->addColumn('created_at', 'datetime_immutable');
        $playbook->addColumn('updated_at', 'datetime_immutable');
        $playbook->setPrimaryKey(['id']);

        $instance = $schema->createTable('odoo_instance');
        $instance->addColumn('id', 'integer', ['autoincrement' => true]);
        $instance->addColumn('customer_id', 'integer');
        $instance->addColumn('server_id', 'integer');
        $instance->addColumn('name', 'string', ['length' => 120]);
        $instance->addColumn('domain', 'string', ['length' => 255]);
        $instance->addColumn('odoo_version', 'string', ['length' => 40]);
        $instance->addColumn('status', 'string', ['length' => 40]);
        $instance->addColumn('database_name', 'string', ['length' => 120]);
        $instance->addColumn('admin_email', 'string', ['length' => 180]);
        $instance->addColumn('compose_project_name', 'string', ['length' => 120]);
        $instance->addColumn('container_name', 'string', ['length' => 120]);
        $instance->addColumn('created_at', 'datetime_immutable');
        $instance->addColumn('updated_at', 'datetime_immutable');
        $instance->addColumn('last_provisioned_at', 'datetime_immutable', ['notnull' => false]);
        $instance->addColumn('last_updated_at', 'datetime_immutable', ['notnull' => false]);
        $instance->setPrimaryKey(['id']);
        $instance->addIndex(['customer_id'], 'IDX_649AC38D9395C3F3');
        $instance->addIndex(['server_id'], 'IDX_649AC38D1844E6B7');
        $instance->addForeignKeyConstraint('customer', ['customer_id'], ['id']);
        $instance->addForeignKeyConstraint('managed_server', ['server_id'], ['id']);

        $job = $schema->createTable('ansible_job');
        $job->addColumn('id', 'integer', ['autoincrement' => true]);
        $job->addColumn('odoo_instance_id', 'integer');
        $job->addColumn('server_id', 'integer');
        $job->addColumn('playbook_id', 'integer');
        $job->addColumn('retry_of_id', 'integer', ['notnull' => false]);
        $job->addColumn('action', 'string', ['length' => 40]);
        $job->addColumn('status', 'string', ['length' => 40]);
        $job->addColumn('requested_by', 'string', ['length' => 180, 'notnull' => false]);
        $job->addColumn('stdout_log', 'text', ['notnull' => false]);
        $job->addColumn('stderr_log', 'text', ['notnull' => false]);
        $job->addColumn('exit_code', 'integer', ['notnull' => false]);
        $job->addColumn('started_at', 'datetime_immutable', ['notnull' => false]);
        $job->addColumn('finished_at', 'datetime_immutable', ['notnull' => false]);
        $job->addColumn('created_at', 'datetime_immutable');
        $job->addColumn('updated_at', 'datetime_immutable');
        $job->setPrimaryKey(['id']);
        $job->addIndex(['odoo_instance_id'], 'IDX_9643C4997FA1B350');
        $job->addIndex(['server_id'], 'IDX_9643C4991844E6B7');
        $job->addIndex(['playbook_id'], 'IDX_9643C4992DB77442');
        $job->addIndex(['retry_of_id'], 'IDX_9643C499A13AEA65');
        $job->addForeignKeyConstraint('odoo_instance', ['odoo_instance_id'], ['id']);
        $job->addForeignKeyConstraint('managed_server', ['server_id'], ['id']);
        $job->addForeignKeyConstraint('ansible_playbook', ['playbook_id'], ['id']);
        $job->addForeignKeyConstraint('ansible_job', ['retry_of_id'], ['id'], ['onDelete' => 'SET NULL']);

        $messages = $schema->createTable('messenger_messages');
        $messages->addColumn('id', 'bigint', ['autoincrement' => true]);
        $messages->addColumn('body', 'text');
        $messages->addColumn('headers', 'text');
        $messages->addColumn('queue_name', 'string', ['length' => 190]);
        $messages->addColumn('created_at', 'datetime');
        $messages->addColumn('available_at', 'datetime');
        $messages->addColumn('delivered_at', 'datetime', ['notnull' => false]);
        $messages->setPrimaryKey(['id']);
        $messages->addIndex(['queue_name', 'available_at', 'delivered_at', 'id'], 'IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('ansible_job');
        $schema->dropTable('odoo_instance');
        $schema->dropTable('ansible_playbook');
        $schema->dropTable('customer');
        $schema->dropTable('managed_server');
        $schema->dropTable('messenger_messages');
    }
}
