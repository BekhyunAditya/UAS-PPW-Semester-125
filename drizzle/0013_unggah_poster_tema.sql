CREATE TABLE `class_theme_images` (
	`class_id` varchar(36) NOT NULL,
	`kind` enum('logo','banner','background') NOT NULL,
	`file_type` varchar(50) NOT NULL,
	`file_size` int NOT NULL,
	`file_data` mediumblob NOT NULL,
	`updated_at` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
	CONSTRAINT `class_theme_images_class_id_kind_pk` PRIMARY KEY(`class_id`,`kind`),
	CONSTRAINT `class_theme_images_file_size_check` CHECK(`class_theme_images`.`file_size` > 0 AND `class_theme_images`.`file_size` <= 5242880)
);
--> statement-breakpoint
CREATE TABLE `poster_images` (
	`poster_id` varchar(36) NOT NULL,
	`file_type` varchar(50) NOT NULL,
	`file_size` int NOT NULL,
	`file_data` mediumblob NOT NULL,
	`updated_at` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
	CONSTRAINT `poster_images_poster_id` PRIMARY KEY(`poster_id`),
	CONSTRAINT `poster_images_file_size_check` CHECK(`poster_images`.`file_size` > 0 AND `poster_images`.`file_size` <= 5242880)
);
--> statement-breakpoint
ALTER TABLE `class_theme_images` ADD CONSTRAINT `class_theme_images_class_id_classes_id_fk` FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE cascade ON UPDATE no action;--> statement-breakpoint
ALTER TABLE `poster_images` ADD CONSTRAINT `poster_images_poster_id_posters_id_fk` FOREIGN KEY (`poster_id`) REFERENCES `posters`(`id`) ON DELETE cascade ON UPDATE no action;