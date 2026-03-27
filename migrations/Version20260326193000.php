<?php

declare(strict_types = 1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260326193000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add product signatures, hit counters, and signature-based cache items.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE packing_product_signature (id INT AUTO_INCREMENT NOT NULL, signature_hash VARCHAR(64) NOT NULL, width INT NOT NULL, height INT NOT NULL, length INT NOT NULL, weight INT NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX uniq_packing_product_signature_hash (signature_hash), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE packing_cache_key ADD hit_count INT NOT NULL DEFAULT 0, ADD last_hit_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('UPDATE packing_cache_key SET last_hit_at = updated_at, hit_count = 0');

        $this->addSql('ALTER TABLE packing_cache_item ADD product_signature_id INT DEFAULT NULL');
        $this->addSql('INSERT INTO packing_product_signature (signature_hash, width, height, length, weight, created_at)
            SELECT DISTINCT SHA2(CONCAT(width, \':\', height, \':\', length, \':\', weight), 256), width, height, length, weight, UTC_TIMESTAMP()
            FROM packing_cache_item');
        $this->addSql('UPDATE packing_cache_item pci
            INNER JOIN packing_product_signature pps
                ON pps.signature_hash = SHA2(CONCAT(pci.width, \':\', pci.height, \':\', pci.length, \':\', pci.weight), 256)
            SET pci.product_signature_id = pps.id');
        $this->addSql('ALTER TABLE packing_cache_item MODIFY product_signature_id INT NOT NULL');
        $this->addSql('CREATE INDEX IDX_1AD4694E8A6614E8 ON packing_cache_item (product_signature_id)');
        $this->addSql('ALTER TABLE packing_cache_item ADD CONSTRAINT FK_1AD4694E8A6614E8 FOREIGN KEY (product_signature_id) REFERENCES packing_product_signature (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE packing_cache_item DROP COLUMN width, DROP COLUMN height, DROP COLUMN length, DROP COLUMN weight');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE packing_cache_item ADD width INT NOT NULL, ADD height INT NOT NULL, ADD length INT NOT NULL, ADD weight INT NOT NULL');
        $this->addSql('UPDATE packing_cache_item pci
            INNER JOIN packing_product_signature pps ON pps.id = pci.product_signature_id
            SET pci.width = pps.width, pci.height = pps.height, pci.length = pps.length, pci.weight = pps.weight');
        $this->addSql('ALTER TABLE packing_cache_item DROP FOREIGN KEY FK_1AD4694E8A6614E8');
        $this->addSql('DROP INDEX IDX_1AD4694E8A6614E8 ON packing_cache_item');
        $this->addSql('ALTER TABLE packing_cache_item DROP COLUMN product_signature_id');

        $this->addSql('ALTER TABLE packing_cache_key DROP COLUMN hit_count, DROP COLUMN last_hit_at');
        $this->addSql('DROP TABLE packing_product_signature');
    }
}
