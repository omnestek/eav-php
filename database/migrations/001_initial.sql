CREATE TABLE IF NOT EXISTS eav_v1_entity_types (
    id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE (code)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_bin;

CREATE TABLE IF NOT EXISTS eav_v1_attributes (
    type_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    value_type ENUM('int', 'decimal', 'datetime', 'varchar', 'text', 'blob') NOT NULL,
    PRIMARY KEY (type_id, name),
    FOREIGN KEY (type_id) REFERENCES eav_v1_entity_types (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS eav_v1_entities (
    type_id BIGINT UNSIGNED NOT NULL,
    id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (type_id, id),
    FOREIGN KEY (type_id) REFERENCES eav_v1_entity_types (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS eav_v1_values (
    type_id BIGINT UNSIGNED NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    attribute_name VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    value_bytes BLOB NOT NULL,
    PRIMARY KEY (type_id, entity_id, attribute_name),
    FOREIGN KEY (type_id, entity_id) REFERENCES eav_v1_entities (type_id, id) ON DELETE CASCADE,
    FOREIGN KEY (type_id, attribute_name) REFERENCES eav_v1_attributes (type_id, name) ON DELETE CASCADE
) ENGINE = InnoDB;
