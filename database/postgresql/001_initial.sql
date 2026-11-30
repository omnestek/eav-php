CREATE EXTENSION IF NOT EXISTS postgis;

CREATE TABLE IF NOT EXISTS eav_entity_types (
    id bigint PRIMARY KEY CHECK (id > 0),
    code text NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS eav_attributes (
    type_id bigint NOT NULL REFERENCES eav_entity_types (id) ON DELETE CASCADE,
    name text NOT NULL CHECK (name ~ '^[a-z][a-z0-9_]{0,63}$'),
    value_kind text NOT NULL CHECK (value_kind IN ('decimal', 'point')),
    PRIMARY KEY (type_id, name),
    UNIQUE (type_id, name, value_kind)
);

CREATE TABLE IF NOT EXISTS eav_entities (
    type_id bigint NOT NULL REFERENCES eav_entity_types (id) ON DELETE CASCADE,
    id bigint NOT NULL CHECK (id > 0),
    PRIMARY KEY (type_id, id)
);

CREATE TABLE IF NOT EXISTS eav_values_numeric (
    type_id bigint NOT NULL,
    entity_id bigint NOT NULL,
    attribute_name text NOT NULL,
    value numeric(20,6) NOT NULL CHECK (value <> 'NaN'::numeric),
    value_kind text GENERATED ALWAYS AS ('decimal'::text) STORED,
    PRIMARY KEY (type_id, entity_id, attribute_name),
    FOREIGN KEY (type_id, entity_id) REFERENCES eav_entities (type_id, id) ON DELETE CASCADE,
    FOREIGN KEY (type_id, attribute_name, value_kind)
        REFERENCES eav_attributes (type_id, name, value_kind) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS eav_values_numeric_range_idx
    ON eav_values_numeric (type_id, attribute_name, value, entity_id);

CREATE TABLE IF NOT EXISTS eav_values_geography (
    type_id bigint NOT NULL,
    entity_id bigint NOT NULL,
    attribute_name text NOT NULL,
    value geography(Point,4326) NOT NULL CHECK (NOT ST_IsEmpty(value::geometry)),
    value_kind text GENERATED ALWAYS AS ('point'::text) STORED,
    PRIMARY KEY (type_id, entity_id, attribute_name),
    FOREIGN KEY (type_id, entity_id) REFERENCES eav_entities (type_id, id) ON DELETE CASCADE,
    FOREIGN KEY (type_id, attribute_name, value_kind)
        REFERENCES eav_attributes (type_id, name, value_kind) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS eav_values_geography_gist_idx
    ON eav_values_geography USING GiST (value);
