
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";




CREATE TABLE `users` (
                         `id` int(10) UNSIGNED NOT NULL,
                         `name` varchar(255) NOT NULL,
                         `email` varchar(255) NOT NULL,
                         `password` varchar(255) NOT NULL,
                         `role` enum('user','admin') NOT NULL DEFAULT 'user',
                         `timezone` varchar(255) DEFAULT NULL,
                         `password_reset_token` varchar(255) DEFAULT NULL,
                         `password_reset_expires` datetime DEFAULT NULL,
                         `created` datetime DEFAULT NULL,
                         `modified` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `timezone`, `password_reset_token`, `password_reset_expires`, `created`, `modified`) VALUES
                                                                                                                                                         (1, 'Gehret Chang', '2293964048@qq.com', '$2y$10$LOF5ONe7KreY6Mcrac1JBes6Fe3pFiHtAkws2ergM.qHqOcEk2XA6', 'user', NULL, NULL, NULL, '2026-03-24 10:11:57', '2026-03-24 10:11:57'),
                                                                                                                                                         (2, 'Sharon', 'Sharon@hearandsee.com', '$2y$10$vxBn1XVlicnD4FD8I6UyOe6grhIOL3qCqK2BX3/bAu6TIENcpqE7m', 'admin', NULL, NULL, NULL, '2026-03-24 11:56:29', '2026-03-24 11:56:29');


ALTER TABLE `users`
    ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);


ALTER TABLE `users`
    MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

