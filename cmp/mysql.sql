CREATE TABLE ezinfocollection (
  contentobject_id int(11) NOT NULL default '0',
  created int(11) NOT NULL default '0',
  creator_id int(11) NOT NULL default '0',
  id int(11) NOT NULL auto_increment,
  modified int(11) default '0',
  user_identifier varchar(34) default NULL,
  PRIMARY KEY  (id),
  KEY ezinfocollection_co_id_created (contentobject_id,created)
) ENGINE=InnoDB;
CREATE TABLE ezinfocollection_attribute (
  contentclass_attribute_id int(11) NOT NULL default '0',
  contentobject_attribute_id int(11) default NULL,
  contentobject_id int(11) default NULL,
  data_float float default NULL,
  data_int int(11) default NULL,
  data_text longtext,
  id int(11) NOT NULL auto_increment,
  informationcollection_id int(11) NOT NULL default '0',
  PRIMARY KEY  (id),
  KEY ezinfocollection_attr_cca_id (contentclass_attribute_id),
  KEY ezinfocollection_attr_co_id (contentobject_id),
  KEY ezinfocollection_attr_coa_id (contentobject_attribute_id),
  KEY ezinfocollection_attr_ic_id (informationcollection_id)
) ENGINE=InnoDB;
