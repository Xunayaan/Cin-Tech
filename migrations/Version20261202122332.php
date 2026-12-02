<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202122332 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE watchlist_item (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, added_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, note LONGTEXT DEFAULT NULL, user_id INT NOT NULL, movie_id INT NOT NULL, INDEX IDX_WATCHLIST_USER_STATUS (user_id, status), UNIQUE INDEX UNIQ_WATCHLIST_USER_MOVIE (user_id, movie_id), INDEX IDX_1DEA83F6A76ED395 (user_id), INDEX IDX_1DEA83F68F93B6FC (movie_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE watchlist_item ADD CONSTRAINT FK_1DEA83F6A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE watchlist_item ADD CONSTRAINT FK_1DEA83F68F93B6FC FOREIGN KEY (movie_id) REFERENCES movie (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE watchlist_item DROP FOREIGN KEY FK_1DEA83F6A76ED395');
        $this->addSql('ALTER TABLE watchlist_item DROP FOREIGN KEY FK_1DEA83F68F93B6FC');
        $this->addSql('DROP TABLE watchlist_item');
    }
}
