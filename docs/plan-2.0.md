# Plan 2.0 · EAV tipado, espacial y auditable

## Objetivo y límites

PostgreSQL 18 con PostGIS es el candidato principal para 2.0. El modelo debe permitir añadir tipos de entidad y atributos escribiendo filas después de la instalación. PostgreSQL y MySQL 1.x se compararán antes de elegir índices y políticas de particionado. La versión 1.x sigue disponible en su tag y el piloto no cambia su API ni amplía sus dependencias de ejecución.

## Primera entrega · Piloto PostgreSQL

1. Crear una migración inicial que instale PostGIS y un conjunto fijo de tablas. Usar nombres sin sufijo de versión, integridad referencial y tipos nativos para decimal y punto geográfico. Una segunda ejecución preserva los datos.
2. Entregar una API PHP de lectura para un rango decimal ordenado y para proximidad en metros. Probar resultados, empates, límites, aislamiento de atributos y validación de parámetros con PostgreSQL y PostGIS reales. En esta etapa los datos se cargan mediante fixtures SQL.
3. Añadir un benchmark SQL determinista para rango decimal, proximidad y lectura de una entidad. Usar EXPLAIN (ANALYZE, BUFFERS) y registrar filas, plan e índices. Comparar con las consultas equivalentes sin índice en una base desechable. Las latencias locales son una línea base del entorno, no un objetivo de producción.
4. Verificar que una cuenta de ejecución pueda leer y escribir filas y que registrar un atributo no cambie el esquema. Aislar las pruebas PostgreSQL de las suites MySQL existentes.

### Contrato del piloto

- Tablas públicas: eav_entity_types (id, code), eav_attributes (type_id, name, value_kind), eav_entities (type_id, id), eav_values_numeric (type_id, entity_id, attribute_name, value) y eav_values_geography (type_id, entity_id, attribute_name, value). Las claves identificadoras son bigint positivos. Los valores deben corresponder a la entidad, al atributo y a su clase declarada. Las clases del piloto son decimal y point.
- Decimal usa numeric(20,6); geografía usa geography(Point,4326), con longitud antes que latitud. Los índices iniciales cubren rango y orden por (type_id, attribute_name, value, entity_id), y distancia mediante GiST sobre el punto.
- Omnestek\Phpeav\Persistence\PostgreSql\Queries recibe un PDO PostgreSQL. findDecimalRange(int $typeId, string $attribute, string $minimum, string $maximum, int $limit = 100): array devuelve IDs de entidad ordenados por valor ascendente y luego ID ascendente, con extremos incluidos. findWithinDistance(int $typeId, string $attribute, float $longitude, float $latitude, float $meters, int $limit = 100): array devuelve IDs ordenados por distancia ascendente y luego ID. Ambas devuelven list<int>, validan alcance y límite de 1 a 1000, y usan parámetros SQL. El rango decimal usa la precisión del paquete y la distancia exige coordenadas y radio finitos.
- Un solo entorno local aislado ejecuta las pruebas reales. Los agentes responsables del esquema y las consultas trabajan en ramas separadas. El coordinador integra sus resultados y posee el benchmark y la verificación de una cuenta con privilegios restringidos.

## Reproducir el piloto

Usa un PostgreSQL 18 desechable con PostGIS instalado en el servidor, una cuenta de prueba que pueda crear la extensión y roles temporales, y PHP con pdo_pgsql y pdo_mysql. Composer aún requiere pdo_mysql para conservar la ruta de 1.x. En el piloto, instalación y ejecución comparten el esquema public como esquema activo y visible en search_path. PostGIS debe estar instalado en public o en otro esquema confiable que ambas conexiones puedan resolver.

```sh
composer install
export EAV_PG_DSN='pgsql:host=127.0.0.1;port=5432;dbname=eav_pilot'
export EAV_PG_USER=eav_pilot
export EAV_PG_PASSWORD='replace-test-password'
composer test:postgresql
```

Para reproducir la medición configura la conexión de psql a una base desechable y ejecuta estos archivos. El benchmark carga sus datos en una transacción que termina en ROLLBACK.

```sh
psql -X -v ON_ERROR_STOP=1 -f database/postgresql/001_initial.sql -f benchmarks/postgresql-pilot.sql
```

Una ejecución local con PostgreSQL 18.6, PostGIS 3.6.2 y 100.000 entidades dio estos tiempos de servidor:

| Consulta | Con los índices | Con exploración secuencial forzada |
| --- | ---: | ---: |
| Rango decimal ordenado | 0,042 ms, 10 filas por B-tree | 8,211 ms, 99.990 filas descartadas |
| Proximidad a 400 m | 6,365 ms, 11 candidatos por GiST | 64,401 ms, exploración paralela |
| Leer entidad y dos atributos | 0,067 ms, tres accesos por clave primaria | 13,495 ms, tres exploraciones |

Son mediciones de una sola ejecución y dependen de caché, distribución, selectividad y equipo. Comprueban el acceso por índice en este conjunto de datos. Falta medir concurrencia, costo de escritura y comportamiento con cardinalidades de producción antes de añadir particiones o comprometer objetivos de latencia.

## Entregas posteriores

| Entrega | Alcance y condición de aceptación |
| --- | --- |
| Persistencia y migración | CRUD transaccional de todos los tipos físicos, índices de consulta y CLI de importación MySQL 1.x. Ensayar reanudación, reconciliar cantidades y comprobar IDs, decimales, fechas y binarios con muestras conocidas. |
| Historial y restauración | Eventos inmutables por revisión en la misma transacción del cambio. Leer y restaurar entidad y metadatos históricos. Medir particionado temporal para retención y descartar particionado del almacenamiento activo si la carga no se beneficia. |
| API HTTP y operación | Adaptador opcional con OpenAPI, autorización, paginación estable, escrituras con revisión esperada y CLI de inspección. Demostrar instalación, importación, búsqueda y restauración en un consumidor limpio. |
| Evidencia criptográfica | Firmar lotes de auditoría fuera de la base. Demostrar verificación independiente de inclusión y detectar un evento alterado. Considerar anclaje externo de la raíz solo si hay un requisito verificable de terceros. |
| Candidato 2.0 | Suite verde, revisión independiente, plan de migración y reversión, datos de benchmark y ejemplo Composer. Publicar una versión estable solo al cumplir el plan y contar con autorización de publicación. |
