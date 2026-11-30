\set ON_ERROR_STOP on
\if :{?rows}
\else
    \set rows 100000
\endif

BEGIN;
SET LOCAL jit = off;

INSERT INTO eav_entity_types (id, code) VALUES (9001, 'pilot_benchmark');
INSERT INTO eav_attributes (type_id, name, value_kind)
VALUES (9001, 'price', 'decimal'), (9001, 'location', 'point');

INSERT INTO eav_entities (type_id, id)
SELECT 9001, id FROM generate_series(1, :rows) AS series(id);

INSERT INTO eav_values_numeric (type_id, entity_id, attribute_name, value)
SELECT 9001, id, 'price', (id % 100000)::numeric / 100
FROM generate_series(1, :rows) AS series(id);

INSERT INTO eav_values_geography (type_id, entity_id, attribute_name, value)
SELECT 9001, id, 'location',
       ST_SetSRID(ST_MakePoint(-100.0 + (id % 1000) * 0.002,
                               19.0 + ((id / 1000) % 1000) * 0.002), 4326)::geography
FROM generate_series(1, :rows) AS series(id);

ANALYZE eav_entities;
ANALYZE eav_values_numeric;
ANALYZE eav_values_geography;

\echo decimal_indexed
EXPLAIN (ANALYZE, BUFFERS)
SELECT entity_id FROM eav_values_numeric
WHERE type_id = 9001 AND attribute_name = 'price' AND value BETWEEN 25.00 AND 25.09
ORDER BY value, entity_id LIMIT 100;

\echo spatial_indexed
EXPLAIN (ANALYZE, BUFFERS)
SELECT entity_id FROM eav_values_geography
WHERE type_id = 9001 AND attribute_name = 'location'
  AND ST_DWithin(value, 'SRID=4326;POINT(-99.5 19.1)'::geography, 400)
ORDER BY ST_Distance(value, 'SRID=4326;POINT(-99.5 19.1)'::geography), entity_id LIMIT 100;

\echo entity_indexed
EXPLAIN (ANALYZE, BUFFERS)
SELECT entity.id, price.value, ST_AsText(location.value::geometry)
FROM eav_entities AS entity
JOIN eav_values_numeric AS price
  ON (price.type_id, price.entity_id) = (entity.type_id, entity.id) AND price.attribute_name = 'price'
JOIN eav_values_geography AS location
  ON (location.type_id, location.entity_id) = (entity.type_id, entity.id) AND location.attribute_name = 'location'
WHERE entity.type_id = 9001 AND entity.id = 50000;

SET LOCAL enable_indexscan = off;
SET LOCAL enable_indexonlyscan = off;
SET LOCAL enable_bitmapscan = off;

\echo decimal_sequential
EXPLAIN (ANALYZE, BUFFERS)
SELECT entity_id FROM eav_values_numeric
WHERE type_id = 9001 AND attribute_name = 'price' AND value BETWEEN 25.00 AND 25.09
ORDER BY value, entity_id LIMIT 100;

\echo spatial_sequential
EXPLAIN (ANALYZE, BUFFERS)
SELECT entity_id FROM eav_values_geography
WHERE type_id = 9001 AND attribute_name = 'location'
  AND ST_DWithin(value, 'SRID=4326;POINT(-99.5 19.1)'::geography, 400)
ORDER BY ST_Distance(value, 'SRID=4326;POINT(-99.5 19.1)'::geography), entity_id LIMIT 100;

\echo entity_sequential
EXPLAIN (ANALYZE, BUFFERS)
SELECT entity.id, price.value, ST_AsText(location.value::geometry)
FROM eav_entities AS entity
JOIN eav_values_numeric AS price
  ON (price.type_id, price.entity_id) = (entity.type_id, entity.id) AND price.attribute_name = 'price'
JOIN eav_values_geography AS location
  ON (location.type_id, location.entity_id) = (entity.type_id, entity.id) AND location.attribute_name = 'location'
WHERE entity.type_id = 9001 AND entity.id = 50000;

ROLLBACK;
