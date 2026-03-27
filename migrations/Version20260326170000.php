<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260326170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create packing cache key and normalized item tables.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE packing_cache_key (id INT AUTO_INCREMENT NOT NULL, request_hash VARCHAR(64) NOT NULL, result_payload JSON NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX uniq_packing_cache_key_request_hash (request_hash), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE packing_cache_item (id INT AUTO_INCREMENT NOT NULL, cache_key_id INT NOT NULL, width INT NOT NULL, height INT NOT NULL, length INT NOT NULL, weight INT NOT NULL, quantity INT NOT NULL, INDEX IDX_1AD4694EADCD3E31 (cache_key_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE packing_cache_item ADD CONSTRAINT FK_1AD4694EADCD3E31 FOREIGN KEY (cache_key_id) REFERENCES packing_cache_key (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE packing_cache_item DROP FOREIGN KEY FK_1AD4694EADCD3E31');
        $this->addSql('DROP TABLE packing_cache_item');
        $this->addSql('DROP TABLE packing_cache_key');
    }
}
