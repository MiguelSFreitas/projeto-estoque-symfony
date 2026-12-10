<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201223931 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Move a URL da imagem de produto.imagem_url para a tabela imagem_url (1:1).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE imagem_url (id INT AUTO_INCREMENT NOT NULL, url VARCHAR(255) NOT NULL, produto_id INT NOT NULL, UNIQUE INDEX UNIQ_90C65D2C105CFD56 (produto_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE imagem_url ADD CONSTRAINT FK_90C65D2C105CFD56 FOREIGN KEY (produto_id) REFERENCES produto (id)');

        // Preserva as URLs já cadastradas antes de remover a coluna antiga.
        $this->addSql('INSERT INTO imagem_url (produto_id, url) SELECT id, imagem_url FROM produto WHERE imagem_url IS NOT NULL AND imagem_url <> \'\'');

        $this->addSql('ALTER TABLE produto DROP imagem_url');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE produto ADD imagem_url VARCHAR(255) DEFAULT NULL');

        // Devolve as URLs para a coluna antiga antes de apagar a tabela.
        $this->addSql('UPDATE produto p INNER JOIN imagem_url i ON i.produto_id = p.id SET p.imagem_url = i.url');

        $this->addSql('ALTER TABLE imagem_url DROP FOREIGN KEY FK_90C65D2C105CFD56');
        $this->addSql('DROP TABLE imagem_url');
    }
}
