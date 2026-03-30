SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Event Cinema scraper schema for Hear and See
-- Apply this after your existing users table is created.

CREATE TABLE IF NOT EXISTS `cinema_sources` (
                                                `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    `chain` varchar(50) NOT NULL DEFAULT 'Event',
    `state_code` varchar(20) DEFAULT NULL,
    `att1` varchar(255) DEFAULT NULL,
    `cinema` varchar(255) NOT NULL,
    `cinema_name` varchar(255) NOT NULL,
    `source_cinema_id` bigint(20) UNSIGNED DEFAULT NULL,
    `source_mode` varchar(20) NOT NULL DEFAULT 'client_api',
    `cinema_sessions_url` text DEFAULT NULL,
    `cinema_url` varchar(500) DEFAULT NULL,
    `website_path` varchar(255) DEFAULT NULL,
    `address` varchar(255) DEFAULT NULL,
    `directions` text DEFAULT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `created` datetime DEFAULT NULL,
    `modified` datetime DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cinema_sources_chain_name` (`chain`, `cinema_name`),
    KEY `idx_cinema_sources_chain_active` (`chain`, `is_active`),
    KEY `idx_cinema_sources_state_code` (`state_code`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `movies` (
                                        `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    `source_chain` varchar(50) DEFAULT NULL,
    `title` varchar(255) NOT NULL,
    `slug` varchar(255) NOT NULL,
    `poster_url` text DEFAULT NULL,
    `release_date` date DEFAULT NULL,
    `release_year` smallint(5) UNSIGNED DEFAULT NULL,
    `raw_payload` longtext DEFAULT NULL,
    `created` datetime DEFAULT NULL,
    `modified` datetime DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_movies_slug` (`slug`),
    UNIQUE KEY `uq_movies_source_title_release` (`source_chain`, `title`, `release_date`),
    KEY `idx_movies_release_year` (`release_year`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `movie_sessions` (
                                                `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    `movie_id` int(10) UNSIGNED NOT NULL,
    `cinema_source_id` int(10) UNSIGNED NOT NULL,
    `chain` varchar(50) NOT NULL DEFAULT 'Event',
    `caption_type` varchar(100) NOT NULL,
    `session_start` datetime NOT NULL,
    `session_date` date NOT NULL,
    `session_time_display` varchar(20) NOT NULL,
    `session_day` varchar(10) NOT NULL,
    `booking_url` varchar(500) DEFAULT NULL,
    `iso_date_t` varchar(30) DEFAULT NULL,
    `is_accessible` tinyint(1) NOT NULL DEFAULT 1,
    `raw_payload` longtext DEFAULT NULL,
    `created` datetime DEFAULT NULL,
    `modified` datetime DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_movie_sessions_unique` (`movie_id`, `cinema_source_id`, `session_start`, `caption_type`),
    KEY `idx_movie_sessions_start` (`session_start`),
    KEY `idx_movie_sessions_date` (`session_date`),
    KEY `idx_movie_sessions_caption` (`caption_type`),
    CONSTRAINT `fk_movie_sessions_movie` FOREIGN KEY (`movie_id`) REFERENCES `movies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_movie_sessions_cinema_source` FOREIGN KEY (`cinema_source_id`) REFERENCES `cinema_sources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP VIEW IF EXISTS `event_accessible_sessions_export`;
CREATE VIEW `event_accessible_sessions_export` AS
SELECT
    ms.chain AS `Chain`,
    COALESCE(cs.att1, cs.state_code) AS `Att1`,
    cs.cinema_name AS `CinemaName`,
    m.title AS `MovieName`,
    DATE_FORMAT(ms.session_date, '%Y-%m-%d') AS `Date`,
    ms.session_time_display AS `Time`,
    ms.caption_type AS `CaptionType`,
    ms.session_day AS `Day`,
    m.release_year AS `ReleaseYear`,
    cs.cinema_url AS `CinemaURL`,
    CONCAT("'", ms.iso_date_t) AS `ISODateT`
FROM movie_sessions ms
         INNER JOIN movies m ON m.id = ms.movie_id
         INNER JOIN cinema_sources cs ON cs.id = ms.cinema_source_id
WHERE ms.is_accessible = 1
ORDER BY ms.session_start ASC, cs.cinema_name ASC, m.title ASC;

-- Example seed template for a single Event cinema source.
-- Replace the placeholder values with the real rows from the client's cinema source table.
-- INSERT INTO cinema_sources (
--   chain, state_code, cinema, cinema_name, source_cinema_id,
--   cinema_sessions_url, cinema_url, website_path, address, directions, is_active,
--   created, modified
-- ) VALUES (
--   'Event', 'VIC', 'Example Cinema', 'Event Example Cinema', 12345,
--   'https://example.eventcinemas-public-url?cinemaId=12345',
--   'https://www.eventcinemas.com.au/Cinema/Example-Cinema',
--   '/Cinema/Example-Cinema',
--   '123 Example St', 'Near the station', 1,
--   NOW(), NOW()
-- );


-- Starter Event-only source rows seeded from the public Event cinema directory.
INSERT INTO `cinema_sources` (`chain`, `state_code`, `att1`, `cinema`, `cinema_name`, `source_mode`, `cinema_sessions_url`, `cinema_url`, `website_path`, `address`, `directions`, `is_active`, `created`, `modified`) VALUES
                                                                                                                                                                                                                           ('Event', 'NSW', 'NSW', 'George Street', 'Event George Street', 'public_page', 'https://www.eventcinemas.com.au/Cinema/George-Street/Sessions', 'https://www.eventcinemas.com.au/Cinema/George-Street', '/Cinema/George-Street', '505-525 George Street, Sydney, NSW, 2000', NULL, 1, NOW(), NOW()),
                                                                                                                                                                                                                           ('Event', 'WA', 'WA', 'Innaloo', 'Event Innaloo', 'public_page', 'https://www.eventcinemas.com.au/Cinema/Innaloo/Sessions', 'https://www.eventcinemas.com.au/Cinema/Innaloo', '/Cinema/Innaloo', '57 Liege Street, Innaloo, WA, 6018', NULL, 1, NOW(), NOW()),
                                                                                                                                                                                                                           ('Event', 'QLD', 'QLD', 'Chermside', 'Event Chermside', 'public_page', 'https://www.eventcinemas.com.au/Cinema/Chermside/Sessions', 'https://www.eventcinemas.com.au/Cinema/Chermside', '/Cinema/Chermside', 'Westfield Shopping Centre, Cnr Gympie & Hamilton Roads, Chermside, QLD, 4032', NULL, 1, NOW(), NOW()),
                                                                                                                                                                                                                           ('Event', 'SA', 'SA', 'Marion', 'Event Marion', 'public_page', 'https://www.eventcinemas.com.au/Cinema/Marion/Sessions', 'https://www.eventcinemas.com.au/Cinema/Marion', '/Cinema/Marion', 'Level 3, Westfield Marion, Marion, SA', NULL, 1, NOW(), NOW()),
                                                                                                                                                                                                                           ('Event', 'NSW', 'NSW', 'Campbelltown', 'Event Campbelltown', 'public_page', 'https://www.eventcinemas.com.au/Cinema/Campbelltown/Sessions', 'https://www.eventcinemas.com.au/Cinema/Campbelltown', '/Cinema/Campbelltown', 'Macarthur Square Shopping Centre, Kellicar Road, Campbelltown, NSW, 2560', NULL, 1, NOW(), NOW()),
                                                                                                                                                                                                                           ('Event', 'QLD', 'QLD', 'Robina', 'Event Robina', 'public_page', 'https://www.eventcinemas.com.au/Cinema/Robina/Sessions', 'https://www.eventcinemas.com.au/Cinema/Robina', '/Cinema/Robina', NULL, NULL, 1, NOW(), NOW())
    ON DUPLICATE KEY UPDATE
                         `att1` = VALUES(`att1`),
                         `source_mode` = VALUES(`source_mode`),
                         `cinema_sessions_url` = VALUES(`cinema_sessions_url`),
                         `cinema_url` = VALUES(`cinema_url`),
                         `website_path` = VALUES(`website_path`),
                         `address` = VALUES(`address`),
                         `directions` = VALUES(`directions`),
                         `is_active` = VALUES(`is_active`),
                         `modified` = NOW();


COMMIT;



COMMIT;
