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
        $this->addSql('CREATE TABLE ansible_job (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, "action" VARCHAR(40) NOT NULL, status VARCHAR(40) NOT NULL, requested_by VARCHAR(180) DEFAULT NULL, stdout_log CLOB DEFAULT NULL, stderr_log CLOB DEFAULT NULL, exit_code INTEGER DEFAULT NULL, started_at DATETIME DEFAULT NULL, finished_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, odoo_instance_id INTEGER NOT NULL, server_id INTEGER NOT NULL, playbook_id INTEGER NOT NULL, retry_of_id INTEGER DEFAULT NULL, CONSTRAINT FK_9643C4997FA1B350 FOREIGN KEY (odoo_instance_id) REFERENCES odoo_instance (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_9643C4991844E6B7 FOREIGN KEY (server_id) REFERENCES managed_server (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_9643C4992DB77442 FOREIGN KEY (playbook_id) REFERENCES ansible_playbook (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_9643C499A13AEA65 FOREIGN KEY (retry_of_id) REFERENCES ansible_job (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_9643C4997FA1B350 ON ansible_job (odoo_instance_id)');
        $this->addSql('CREATE INDEX IDX_9643C4991844E6B7 ON ansible_job (server_id)');
        $this->addSql('CREATE INDEX IDX_9643C4992DB77442 ON ansible_job (playbook_id)');
        $this->addSql('CREATE INDEX IDX_9643C499A13AEA65 ON ansible_job (retry_of_id)');
        $this->addSql('CREATE TABLE ansible_playbook (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(120) NOT NULL, "action" VARCHAR(40) NOT NULL, path VARCHAR(255) NOT NULL, description CLOB DEFAULT NULL, enabled BOOLEAN NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL)');
        $this->addSql('CREATE TABLE customer (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(160) NOT NULL, contact_email VARCHAR(180) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL)');
        $this->addSql('CREATE TABLE managed_server (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(120) NOT NULL, hostname VARCHAR(255) NOT NULL, ssh_host VARCHAR(255) NOT NULL, ssh_port INTEGER NOT NULL, ssh_user VARCHAR(80) NOT NULL, ssh_key_path VARCHAR(255) NOT NULL, region VARCHAR(80) DEFAULT NULL, role VARCHAR(80) DEFAULT NULL, cpu_cores INTEGER DEFAULT NULL, memory_mb INTEGER DEFAULT NULL, status VARCHAR(40) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL)');
        $this->addSql('CREATE TABLE odoo_instance (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(120) NOT NULL, domain VARCHAR(255) NOT NULL, odoo_version VARCHAR(40) NOT NULL, status VARCHAR(40) NOT NULL, database_name VARCHAR(120) NOT NULL, admin_email VARCHAR(180) NOT NULL, compose_project_name VARCHAR(120) NOT NULL, container_name VARCHAR(120) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, last_provisioned_at DATETIME DEFAULT NULL, last_updated_at DATETIME DEFAULT NULL, customer_id INTEGER NOT NULL, server_id INTEGER NOT NULL, CONSTRAINT FK_649AC38D9395C3F3 FOREIGN KEY (customer_id) REFERENCES customer (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_649AC38D1844E6B7 FOREIGN KEY (server_id) REFERENCES managed_server (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_649AC38D9395C3F3 ON odoo_instance (customer_id)');
        $this->addSql('CREATE INDEX IDX_649AC38D1844E6B7 ON odoo_instance (server_id)');
        $this->addSql('CREATE TABLE messenger_messages (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, body CLOB NOT NULL, headers CLOB NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL)');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 ON messenger_messages (queue_name, available_at, delivered_at, id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE ansible_job');
        $this->addSql('DROP TABLE odoo_instance');
        $this->addSql('DROP TABLE ansible_playbook');
        $this->addSql('DROP TABLE customer');
        $this->addSql('DROP TABLE managed_server');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
