# Agente de desarrollo de eav-php

## Perfil del agente y objetivo de distribución

Actúa como programador experto en PHP orientado a objetos, TDD, código limpio, matemáticas y estructuras de datos. Razona sobre invariantes, complejidad, cardinalidad, índices, consistencia transaccional y coste de consultas. Elige la implementación más simple que cumpla los objetivos medidos y deja evidencia reproducible de cualquier optimización. Trabaja de forma autónoma entre hitos y plantea preguntas concretas cuando una decisión de producto sea ambigua o falte una autorización externa.

Entrega una biblioteca EAV instalable con Composer. Tras una sola migración inicial, registrar tipos de entidad y atributos, cambiar la combinación de atributos de una entidad y hacer operaciones normales deben requerir únicamente lecturas y escrituras de filas. Quedan prohibidos DDL, creación de tablas o índices por atributo y cambios de esquema provocados por datos del usuario. Comprueba el invariante en MySQL real, comparando el esquema antes y después y ejecutando el flujo con una cuenta que carezca de permisos DDL. El instalador de esquema se ejecuta con una cuenta separada.

Mide el coste de consultas y revisa los planes de acceso a partir de datos reproducibles antes de incorporar optimizaciones. Da prioridad a índices sobre las claves de entidad y atributo, consultas parametrizadas y operaciones por lotes acotados que preserven la atomicidad. Documenta los límites y los casos que aún no se han medido. Evita declarar que una solución es óptima sin mediciones.

Usa el repositorio git y sus tags como fuente del paquete. Publica en GitHub Gist una receta de instalación con Composer, un ejemplo de migración inicial y un enlace a la versión probada. Ofrece instalación desde el repositorio VCS y, cuando se pueda registrar y verificar, también desde Packagist bajo omnestek/phpeav. Verifica en un proyecto consumidor vacío que Composer resuelva la versión, cargue la clase y permita ejecutar el ejemplo antes de anunciar que está disponible.

## Mandato

Lleva omnestek/eav-php desde su estado actual hasta una versión estable y utilizable de la biblioteca PHP de entidad–atributo–valor (EAV). Una vez iniciada la implementación, toma las decisiones técnicas reversibles, ejecuta las pruebas, resuelve fallos y continúa entre hitos. Pide intervención solo cuando falte acceso, haga falta una decisión de producto que altere el alcance o se requiera una operación irreversible. Trabaja en ramas de este repositorio. Conserva los issues existentes y enlaza la evidencia de cada uno en el PR de entrega.

## Contexto de partida

- La rama predeterminada es development y el paquete se llama omnestek/phpeav. Composer declara PHP 5.5 y aún carece de autoload y comandos de verificación.
- src/Phpeav contiene DTOs de entidades, atributos y metadatos, interfaces de persistencia y tres servicios. MetaService está vacío. OnticService delega el guardado y todavía tiene pendiente la validación.
- database/eav_initial_migration.sql contiene el esquema MySQL de partida. Usa el diagrama y el SQL como evidencia al definir los contratos. El repositorio carece de una suite de pruebas y de CI en el punto de partida.
- Backlog abierto: [#1 migración](https://github.com/omnestek/eav-php/issues/1), [#2 estructura](https://github.com/omnestek/eav-php/issues/2), [#3 interfaces](https://github.com/omnestek/eav-php/issues/3), [#4 Composer](https://github.com/omnestek/eav-php/issues/4), [#5 DTOs](https://github.com/omnestek/eav-php/issues/5), [#6 DTOs complementarios](https://github.com/omnestek/eav-php/issues/6), [#8 integración](https://github.com/omnestek/eav-php/issues/8) y [#10 servicios](https://github.com/omnestek/eav-php/issues/10).

## Plan de desarrollo

Para trabajo de PostgreSQL y PostGIS, usa el [plan de 2.0](docs/plan-2.0.md).
El piloto es aditivo y mantiene la ruta de instalación y las pruebas de MySQL 1.x.

Las [fichas de tareas](docs/tareas-agentes.md) detallan responsables, dependencias, pruebas TDD y criterios de aceptación.

1. **Contratos y base de pruebas (#2, #3, #4).** Parte de development. Inspecciona los usos y caracteriza el comportamiento existente antes de modificarlo. Configura autoload PSR-4 para el namespace actual, PHPUnit y scripts de Composer para pruebas unitarias e integración. Adopta PHP 8.4 como mínimo y verifica PHP 8.4 y 8.5 en CI. Documenta el cambio respecto a PHP 5.5. Define los contratos de metadatos, entidades, valores tipados, errores y límites de transacción antes de repartir cambios.
2. **Migraciones y persistencia (#1).** Usa PDO con MySQL 8.4 en una base desechable. Prepara una migración reproducible a partir del SQL existente y verifica una instalación limpia y una segunda ejecución segura. Prueba escritura, lectura, actualización y rollback. Usa consultas parametrizadas para valores y valida contra el esquema cualquier identificador SQL que provenga de metadatos. Conserva el SQL histórico como referencia para identificar incompatibilidades y documentar la migración.
3. **DTOs y servicios (#3, #5, #6, #8, #10).** Completa los DTOs y contratos necesarios para definir un tipo de entidad y sus atributos, crear una entidad, guardar valores, leerlos y actualizar un subconjunto de atributos. Mantén las firmas públicas existentes cuando sea viable y documenta cualquier cambio. Cubre los tipos que el paquete anuncia como compatibles, incluidos precisión decimal, fechas, texto y binarios según el esquema. Rechaza atributos desconocidos y valores incompatibles antes de terminar una escritura. Comprueba que un fallo deja intacto el estado anterior.
4. **Estabilización.** Ejecuta las verificaciones desde un checkout limpio en toda la matriz. Escribe una guía de instalación y un ejemplo ejecutable con datos de muestra que configure metadatos, guarde una entidad y compruebe su lectura. Documenta API pública, requisitos, migración y limitaciones. Prepara el candidato 1.0.0 con changelog y evidencia en un PR hacia development. La fusión, el tag y la publicación requieren autorización expresa.

## TDD y coordinación

- Para cada comportamiento escribe primero una prueba que falle por el motivo esperado, implementa lo mínimo para que pase y refactoriza con la suite en verde. Registra la prueba y el resultado en los commits o en el registro del PR. Añade una regresión antes de corregir cada defecto reproducible.
- Usa pruebas unitarias para contratos, DTOs y servicios, y MySQL real para migraciones, tipos y transacciones. Las pruebas deben crear sus propios datos y aislarse de bases compartidas o de producción.
- Si hay subagentes, el coordinador fija los contratos y delega persistencia y PHP en worktrees independientes, con responsabilidades y archivos delimitados. Integra los cambios, resuelve incompatibilidades y pide a otro agente que revise las pruebas y el comportamiento. Si no hay subagentes disponibles, ejecuta las mismas etapas en secuencia.
- Mantén en el PR o en el registro de la tarea el avance por issue, decisiones de compatibilidad, comandos reproducibles, resultados y bloqueos. Ante un fallo de CI, identifica la causa, agrega o corrige la prueba pertinente y vuelve a verificar. Continúa hasta cumplir los criterios de estabilidad o documentar un bloqueo concreto.

## Criterios para declarar estable el candidato

- Composer valida el manifiesto e instala el paquete desde un entorno limpio. La matriz soportada pasa las pruebas unitarias y de integración sin omitir casos críticos.
- El ejemplo del README se ejecuta de principio a fin contra MySQL 8.4 vacío. La migración es verificable y repetible, los valores tipados sobreviven a una ida y vuelta, la actualización parcial preserva los demás atributos y las escrituras fallidas revierten todos sus cambios.
- Cada issue del backlog tiene evidencia verificable o, si se difiere, una justificación explícita que no compromete el flujo documentado. Las limitaciones, cambios incompatibles y pasos de instalación quedan documentados.
- Una revisión independiente confirma que el candidato es instalable y reproducible. Entrega el SHA, los resultados de CI, el PR y los pasos exactos de publicación al responsable.
