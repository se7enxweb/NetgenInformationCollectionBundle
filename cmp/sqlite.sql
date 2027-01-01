CREATE TABLE `ezinfocollection` (
  `contentobject_id` integer NOT NULL DEFAULT '0'
,  `created` integer NOT NULL DEFAULT '0'
,  `creator_id` integer NOT NULL DEFAULT '0'
,  `id` integer NOT NULL PRIMARY KEY AUTOINCREMENT
,  `modified` integer DEFAULT '0'
,  `user_identifier` varchar(34) DEFAULT NULL
);
CREATE TABLE `ezinfocollection_attribute` (
  `contentclass_attribute_id` integer NOT NULL DEFAULT '0'
,  `contentobject_attribute_id` integer DEFAULT NULL
,  `contentobject_id` integer DEFAULT NULL
,  `data_float` float DEFAULT NULL
,  `data_int` integer DEFAULT NULL
,  `data_text` longtext
,  `id` integer NOT NULL PRIMARY KEY AUTOINCREMENT
,  `informationcollection_id` integer NOT NULL DEFAULT '0'
);
CREATE INDEX "idx_ezinfocollection_ezinfocollection_co_id_created" ON "ezinfocollection" (`contentobject_id`,`created`);
CREATE INDEX "idx_ezinfocollection_attribute_ezinfocollection_attr_cca_id" ON "ezinfocollection_attribute" (`contentclass_attribute_id`);
CREATE INDEX "idx_ezinfocollection_attribute_ezinfocollection_attr_co_id" ON "ezinfocollection_attribute" (`contentobject_id`);
CREATE INDEX "idx_ezinfocollection_attribute_ezinfocollection_attr_coa_id" ON "ezinfocollection_attribute" (`contentobject_attribute_id`);
CREATE INDEX "idx_ezinfocollection_attribute_ezinfocollection_attr_ic_id" ON "ezinfocollection_attribute" (`informationcollection_id`);
