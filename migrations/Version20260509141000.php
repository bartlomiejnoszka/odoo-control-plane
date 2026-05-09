<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260509141000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store Odoo instance subdomains instead of full domains.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odoo_instance ADD subdomain VARCHAR(63) NOT NULL DEFAULT \'\'');
        $this->addSql('UPDATE odoo_instance SET subdomain = CASE WHEN LOCATE(\'.\', domain) > 0 THEN SUBSTRING_INDEX(domain, \'.\', 1) ELSE domain END');
        $this->addSql('ALTER TABLE odoo_instance DROP domain');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odoo_instance ADD domain VARCHAR(255) NOT NULL DEFAULT \'\'');
        $this->addSql('UPDATE odoo_instance SET domain = subdomain');
        $this->addSql('ALTER TABLE odoo_instance DROP subdomain');
    }
}
