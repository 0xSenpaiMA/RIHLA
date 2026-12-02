<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création du schéma de la plateforme de covoiturage.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, full_name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE cities (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, region VARCHAR(100) NOT NULL, latitude NUMERIC(10, 7) DEFAULT NULL, longitude NUMERIC(10, 7) DEFAULT NULL, UNIQUE INDEX uniq_city_name_region (name, region), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE vehicles (id INT AUTO_INCREMENT NOT NULL, owner_id INT NOT NULL, make VARCHAR(80) NOT NULL, model VARCHAR(80) NOT NULL, color VARCHAR(20) NOT NULL, plate_number VARCHAR(20) NOT NULL, seats INT NOT NULL, UNIQUE INDEX UNIQ_4E4C1E5FA6E44244 (plate_number), INDEX IDX_4E4C1E5F7E3C61F9 (owner_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE rides (id INT AUTO_INCREMENT NOT NULL, driver_id INT NOT NULL, vehicle_id INT NOT NULL, departure_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', price_per_km NUMERIC(8, 2) NOT NULL, status VARCHAR(20) NOT NULL, route_geometry JSON NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_9C7D75A0C2ED4B0 (driver_id), INDEX IDX_9C7D75A0F2BFAE8 (vehicle_id), INDEX idx_ride_status_departure (status, departure_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE ride_stops (id INT AUTO_INCREMENT NOT NULL, ride_id INT NOT NULL, city_id INT NOT NULL, position INT NOT NULL, arrival_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', distance_from_previous_km NUMERIC(7, 2) NOT NULL, UNIQUE INDEX uniq_ride_stop_position (ride_id, position), INDEX IDX_55A63BCF34B6393F (city_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE bookings (id INT AUTO_INCREMENT NOT NULL, ride_id INT NOT NULL, passenger_id INT NOT NULL, start_stop_id INT NOT NULL, end_stop_id INT NOT NULL, seats INT NOT NULL, total_price NUMERIC(9, 2) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_8495B72134B6393F (ride_id), INDEX IDX_8495B7216B899279 (passenger_id), INDEX IDX_8495B72F3E2D63B (start_stop_id), INDEX IDX_8495B723A3796A0 (end_stop_id), INDEX idx_booking_segment_status (ride_id, start_stop_id, end_stop_id, status), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE reviews (id INT AUTO_INCREMENT NOT NULL, ride_id INT NOT NULL, author_id INT NOT NULL, target_id INT NOT NULL, rating INT NOT NULL, comment VARCHAR(1000) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX uniq_review_author_target_ride (ride_id, author_id, target_id), INDEX IDX_794381C34B6393F (ride_id), INDEX IDX_794381CF675F31B (author_id), INDEX IDX_794381CF9A5F3C4 (target_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE vehicles ADD CONSTRAINT FK_4E4C1E5F7E3C61F9 FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE rides ADD CONSTRAINT FK_9C7D75A0C2ED4B0 FOREIGN KEY (driver_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE rides ADD CONSTRAINT FK_9C7D75A0F2BFAE8 FOREIGN KEY (vehicle_id) REFERENCES vehicles (id)');
        $this->addSql('ALTER TABLE ride_stops ADD CONSTRAINT FK_55A63BCF34B6393F FOREIGN KEY (city_id) REFERENCES cities (id)');
        $this->addSql('ALTER TABLE ride_stops ADD CONSTRAINT FK_55A63BCF34B6393F_RIDE FOREIGN KEY (ride_id) REFERENCES rides (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE bookings ADD CONSTRAINT FK_8495B72134B6393F FOREIGN KEY (ride_id) REFERENCES rides (id)');
        $this->addSql('ALTER TABLE bookings ADD CONSTRAINT FK_8495B7216B899279 FOREIGN KEY (passenger_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE bookings ADD CONSTRAINT FK_8495B72F3E2D63B FOREIGN KEY (start_stop_id) REFERENCES ride_stops (id)');
        $this->addSql('ALTER TABLE bookings ADD CONSTRAINT FK_8495B723A3796A0 FOREIGN KEY (end_stop_id) REFERENCES ride_stops (id)');
        $this->addSql('ALTER TABLE reviews ADD CONSTRAINT FK_794381C34B6393F FOREIGN KEY (ride_id) REFERENCES rides (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reviews ADD CONSTRAINT FK_794381CF675F31B FOREIGN KEY (author_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE reviews ADD CONSTRAINT FK_794381CF9A5F3C4 FOREIGN KEY (target_id) REFERENCES users (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE reviews');
        $this->addSql('DROP TABLE bookings');
        $this->addSql('DROP TABLE ride_stops');
        $this->addSql('DROP TABLE rides');
        $this->addSql('DROP TABLE vehicles');
        $this->addSql('DROP TABLE cities');
        $this->addSql('DROP TABLE users');
    }
}
