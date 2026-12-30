ALTER TABLE `#__tkdclub_members` ADD COLUMN `trainer_salary` decimal(8,2) DEFAULT NULL AFTER `functions`;
ALTER TABLE `#__tkdclub_members` ADD COLUMN `assistent_salary` decimal(8,2) DEFAULT NULL AFTER `trainer_salary`;
