# Tareas para el desarrollo de eav-php con TDD

El coordinador lleva el registro de avance por tarea y issue. Cada agente entrega su rama o SHA, los comandos para reproducir las pruebas, evidencia del fallo inicial y del resultado final, y decisiones o bloqueos. Para cada comportamiento, sigue el ciclo rojo → verde → refactor. Ejecuta las pruebas de integración en una base MySQL 8.4 desechable. Las tareas compatibles pueden ejecutarse en paralelo en worktrees distintos. Si el entorno solo permite un agente, conserva el orden y ejecuta las tareas en secuencia.

| Tarea | Responsable | Depende de | Issues |
|---|---|---|---|
| EAV-01 | Coordinación y base de pruebas | — | #2, #3, #4 |
| EAV-02 | Migraciones y persistencia | EAV-01 | #1 |
| EAV-03 | DTOs y contratos PHP | EAV-01 | #3, #5, #6 |
| EAV-04 | Servicios e integración | EAV-02, EAV-03 | #8, #10 |
| EAV-05 | Estabilización y revisión independiente | EAV-04 | Evidencia para los ocho issues |

## EAV-01 · Coordinación y base de pruebas

- **Descripción.** Contrasta los issues con el SQL, el diagrama y las firmas públicas. Documenta el contrato mínimo que compartirán los agentes: creación de metadatos, identidad de entidad, tipos soportados, actualización parcial, errores y responsabilidad sobre la transacción. Configura Composer con el namespace existente, PHPUnit y CI para PHP 8.4 y 8.5.
- **Pruebas primero.** Desde una instalación limpia, caracteriza las firmas y métodos existentes. Escribe una prueba que cargue un DTO y una interfaz mediante Composer y verifica que inicialmente falle sin autoload. Añade una prueba de arranque de la suite de integración que detecte una configuración MySQL incompleta.
- **Aceptación.** Composer valida e instala el paquete; el autoload carga clases públicas sin inclusiones manuales. Hay comandos reproducibles para pruebas unitarias y de integración, CI los ejecuta y el contrato compartido deja claro qué resultados esperan EAV-02 y EAV-03.
- **Responsabilidad de archivos.** Configuración de Composer, CI, configuración de pruebas y documento de contratos.

## EAV-02 · Migraciones y persistencia

- **Descripción.** Convierte el esquema histórico en una migración reproducible y construye el adaptador PDO para persistir metadatos, entidades y valores con los contratos de EAV-01. Usa consultas parametrizadas y transacciones de MySQL.
- **Pruebas primero.** Ejecuta la migración en una base vacía y vuelve a ejecutarla sin perder filas. Crea y lee metadatos y una entidad. Comprueba el rechazo de una referencia inválida y fuerza un fallo después de una escritura parcial para verificar que no queden filas huérfanas ni cambios parciales.
- **Aceptación.** Las pruebas pasan en MySQL 8.4 real; el esquema y las claves esperados existen; el adaptador cumple los contratos y la reversión restaura el estado anterior.
- **Responsabilidad de archivos.** Migraciones, adaptador PDO y pruebas de integración de persistencia.

## EAV-03 · DTOs y contratos PHP

- **Descripción.** Completa y alinea los DTOs de entidades, valores y metadatos con las interfaces acordadas. Conserva las firmas públicas existentes cuando sea viable y registra incompatibilidades.
- **Pruebas primero.** Parametriza valores válidos e inválidos para entero, decimal, fecha, varchar, texto y binario según el contrato. Cubre cero, cadenas vacías, precisión decimal, fechas inválidas y bytes binarios. Verifica cómo se distingue un atributo ausente de un valor nulo en el contrato.
- **Aceptación.** Cada tipo compatible tiene casos positivos y negativos; el decimal preserva la precisión acordada; los errores son comprobables por su tipo; Composer carga los DTOs e interfaces y la suite unitaria pasa en ambas versiones de PHP.
- **Responsabilidad de archivos.** DTOs, interfaces PHP y sus pruebas unitarias. Coordina cualquier cambio de contrato con EAV-02 antes de integrarlo.

## EAV-04 · Servicios e integración

- **Descripción.** Integra las dos ramas y completa MetaService y OnticService. Expón el flujo mínimo mediante la API pública: registrar un tipo y sus atributos, crear una entidad, leerla y actualizar un subconjunto de valores.
- **Pruebas primero.** Escribe un recorrido completo con MySQL y casos de atributos desconocidos, valores incompatibles, actualización parcial y fallo de escritura. Verifica que la actualización parcial preserve los otros atributos y que, ante un error, la entidad mantenga el estado anterior.
- **Aceptación.** El flujo funciona desde la API pública sin escribir SQL en el código consumidor. Los datos leídos respetan el contrato de tipos, las escrituras son transaccionales y se ejecutan todas las pruebas previas más las de servicios.
- **Responsabilidad de archivos.** Servicios, pruebas de extremo a extremo y correcciones de integración acordadas con los agentes dueños del código.

## EAV-05 · Estabilización y revisión independiente

- **Descripción.** Prepara el candidato 1.0.0. Documenta instalación, configuración, API, compatibilidad, migración y limitaciones. Escribe un ejemplo ejecutable y prepara el changelog y el PR de entrega.
- **Pruebas primero.** Automatiza una prueba de humo de instalación limpia que ejecute el ejemplo tal como lo describe el README. Debe detectar una instrucción incompleta, un fallo de conexión o cualquier diferencia entre el valor escrito y el leído.
- **Aceptación.** Desde un checkout limpio pasan Composer, pruebas unitarias, integración y el ejemplo en la matriz acordada. Un revisor independiente reproduce la prueba y revisa los errores y transacciones. El PR identifica el SHA probado, los resultados de CI y la evidencia o justificación para cada uno de los ocho issues. Entrega el candidato listo para autorización de fusión y publicación.
- **Responsabilidad de archivos.** README, ejemplo, changelog y prueba de humo. Devuelve los defectos encontrados a la tarea correspondiente y continúa la revisión después de la corrección.
