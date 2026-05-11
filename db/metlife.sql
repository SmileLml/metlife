-- Metlife V3.0
ALTER TABLE `zt_repo` MODIFY COLUMN `extra` varchar(100) NOT NULL DEFAULT '';

ALTER TABLE `zt_repo` ADD COLUMN `azureCollectionName` varchar(100) NOT NULL DEFAULT '';
ALTER TABLE `zt_repo` ADD COLUMN `azureProjectName` varchar(100) NOT NULL DEFAULT '';