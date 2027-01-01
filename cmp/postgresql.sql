CREATE SEQUENCE ezinfocollection_id_seq; CREATE SEQUENCE ezinfocollection_attribute_id_seq;
CREATE TABLE ezinfocollection (
    contentobject_id integer DEFAULT 0 NOT NULL,
    created integer DEFAULT 0 NOT NULL,
    creator_id integer DEFAULT 0 NOT NULL,
    id integer DEFAULT nextval('ezinfocollection_id_seq'::text) NOT NULL,
    modified integer DEFAULT 0,
    user_identifier character varying(34)
);
CREATE TABLE ezinfocollection_attribute (
    contentclass_attribute_id integer DEFAULT 0 NOT NULL,
    contentobject_attribute_id integer,
    contentobject_id integer,
    data_float real,
    data_int integer,
    data_text text,
    id integer DEFAULT nextval('ezinfocollection_attribute_id_seq'::text) NOT NULL,
    informationcollection_id integer DEFAULT 0 NOT NULL
);
CREATE INDEX ezinfocollection_co_id_created ON ezinfocollection USING btree (contentobject_id, created);
CREATE INDEX ezinfocollection_attr_cca_id ON ezinfocollection_attribute USING btree (contentclass_attribute_id);
CREATE INDEX ezinfocollection_attr_co_id ON ezinfocollection_attribute USING btree (contentobject_id);
CREATE INDEX ezinfocollection_attr_coa_id ON ezinfocollection_attribute USING btree (contentobject_attribute_id);
CREATE INDEX ezinfocollection_attr_ic_id ON ezinfocollection_attribute USING btree (informationcollection_id);
ALTER TABLE ONLY ezinfocollection
    ADD CONSTRAINT ezinfocollection_pkey PRIMARY KEY (id);
ALTER TABLE ONLY ezinfocollection_attribute
    ADD CONSTRAINT ezinfocollection_attribute_pkey PRIMARY KEY (id);
