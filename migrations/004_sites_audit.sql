-- Fixes of the audit of the sites. Stop the game server, make a backup of the database,
-- run part 1, and only if its first three queries return nothing run the rest and upload the new files right after it.
-- The new files do not work without this migration, and the old ones cannot give out donate codes after it.
-- Needs MariaDB 10.2.4+ or MySQL 8: older versions forget the last number of an InnoDB table at a restart,
-- and a car from the auction could meet another car with its number.

-- Part 1. Doubles that have to be sorted out by hand first.
SELECT `code`, COUNT(*) FROM `dcode` GROUP BY `code` HAVING COUNT(*) > 1;
SELECT `id_order`, COUNT(*) FROM `robokassa` GROUP BY `id_order` HAVING COUNT(*) > 1;
SELECT `unitpayId`, COUNT(*) FROM `unitpay_payments` GROUP BY `unitpayId` HAVING COUNT(*) > 1;
-- Nicks and numbers that belong to several accounts. They do not stop the migration.
SELECT LOWER(`name`), COUNT(*) FROM `members` GROUP BY LOWER(`name`) HAVING COUNT(*) > 1;
SELECT `Pnumber`, COUNT(*) FROM `members` WHERE `Pnumber` > 0 GROUP BY `Pnumber` HAVING COUNT(*) > 1;

-- Part 2. Tables of the sites.
CREATE TABLE `site_attempts` (
	`id` int NOT NULL AUTO_INCREMENT,
	`kind` varchar(20) NOT NULL,
	`who` varchar(64) NOT NULL,
	`time` int NOT NULL,
	PRIMARY KEY (`id`),
	KEY `attempt` (`kind`, `who`, `time`),
	KEY `time` (`time`)
) ENGINE=InnoDB DEFAULT CHARSET=cp1251;

-- The address that is known to belong to the owner of the security code
CREATE TABLE `site_emails` (
	`member_id` int NOT NULL,
	`email` varchar(150) NOT NULL,
	`since` int NOT NULL,
	PRIMARY KEY (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=cp1251;
INSERT INTO `site_emails` (`member_id`, `email`, `since`) SELECT `member_id`, `email`, 0 FROM `members` WHERE `code` <> '';

-- Part 3. Links, codes and payments. The old links for the reset stop working.
DELETE FROM `confirm_link`;
ALTER TABLE `confirm_link` ENGINE=InnoDB, MODIFY `c_hash` varchar(64) NOT NULL, ADD `c_time` int NOT NULL DEFAULT 0, ADD UNIQUE KEY `c_id` (`c_id`);
ALTER TABLE `dcode` ENGINE=InnoDB, MODIFY `code` varchar(32) NOT NULL, ADD UNIQUE KEY `code` (`code`), ADD KEY `member` (`member`), ADD KEY `to_id` (`to_id`);
ALTER TABLE `robokassa` ENGINE=InnoDB, MODIFY `itemsCount` decimal(10,2) NOT NULL, MODIFY `email` varchar(255) NOT NULL, DROP KEY `id`, ADD UNIQUE KEY `id_order` (`id_order`), ADD KEY `userid` (`userid`);
ALTER TABLE `unitpay_payments` ENGINE=InnoDB, MODIFY `unitpayId` varchar(64) NOT NULL, MODIFY `account` varchar(64) NOT NULL, ADD UNIQUE KEY `unitpayId` (`unitpayId`), ADD KEY `account` (`account`);
ALTER TABLE `name` ENGINE=InnoDB, MODIFY `Newname` varchar(24) NOT NULL, MODIFY `Oldname` varchar(24) NOT NULL, ADD KEY `userid` (`userid`);
DELETE `a` FROM `likes` `a` INNER JOIN `likes` `b` ON `a`.`pp_member_id` = `b`.`pp_member_id` AND `a`.`member_id` = `b`.`member_id` AND `a`.`id` > `b`.`id`;
ALTER TABLE `likes` ENGINE=InnoDB, ADD UNIQUE KEY `once` (`pp_member_id`, `member_id`);

-- Part 4. Money and property: transactions work only in InnoDB.
ALTER TABLE `members` ENGINE=InnoDB, ADD KEY `Pnumber` (`Pnumber`);
ALTER TABLE `vehicles_player` ENGINE=InnoDB, ADD KEY `Owned` (`Owned`);
ALTER TABLE `veh_auction` ENGINE=InnoDB, ADD KEY `Owned` (`Owned`), ADD KEY `auc_member_id` (`auc_member_id`);
ALTER TABLE `house` ENGINE=InnoDB, ADD KEY `Owned` (`Owned`);
ALTER TABLE `bizzes` ENGINE=InnoDB, ADD KEY `Owned` (`Owned`);
ALTER TABLE `bizzes_zapravki` ENGINE=InnoDB, ADD KEY `Owned` (`Owned`);
ALTER TABLE `cash_back` ENGINE=InnoDB, ADD KEY `c_member_id` (`c_member_id`);
ALTER TABLE `rshop` ENGINE=InnoDB, ADD KEY `userid` (`userid`);
ALTER TABLE `cash_log` ENGINE=InnoDB;

-- Part 5. Journals.
ALTER TABLE `smember_log` ADD KEY `login` (`userid`, `id`), ADD KEY `last` (`userid`, `time`);
ALTER TABLE `banlog` ADD KEY `tid` (`tid`), ADD KEY `aid` (`aid`);

-- Part 6. The forum: 15 seconds between messages. The forum keeps the settings in a cache too.
UPDATE `core_sys_conf_settings` SET `conf_value` = '15' WHERE `conf_key` = 'flood_control';
UPDATE `cache_store` SET `cs_value` = REPLACE(`cs_value`, 's:13:"flood_control";s:1:"0";', 's:13:"flood_control";s:2:"15";') WHERE `cs_key` = 'settings';
