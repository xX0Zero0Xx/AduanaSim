# Auditoria de cambios AduanaSim

## Estado de la auditoria

- Ruta raiz confirmada: `/home/lozada/AduanaSim`.
- Repositorio confirmado: `AduanaSim`.
- Laravel: 13.43.0.
- PHP: 8.3.36.
- Base de datos local: SQLite.
- Archivo de base de datos: `AduanaSim-Beta`.
- Migraciones existentes: 9, todas ejecutadas.
- Existencia actual: 9 usuarios, 2 departamentos, 2 pedimentos, 2 COVE, 1 DODA, 2 equipos y 4 asignaciones equipo-usuario.

## Arquitectura actual

El proyecto usa Laravel con vistas Blade. Los roles existentes son `admin`, `agente` y `capturista`. Los documentos tienen propietario mediante `user_id`, estado de borrador/enviado/validado/devuelto y revisor mediante `revisado_por`.

Departamentos existen y los capturistas tienen `departamento_id`, pero no existe una relacion efectiva completa entre departamento y Agente ni un aislamiento consistente en todas las consultas.

Los documentos Pedimento, COVE y DODA permiten borrador, pero los formularios todavia contienen referencias al modulo Equipos. COVE y DODA permiten tambien seleccionar Pedimentos ajenos en algunas consultas, y varios accesos globales permiten a un Agente consultar organizaciones ajenas.

## Arquitectura objetivo

- Administrador: acceso global sin restricciones de Agente.
- Agente: propietario de departamentos, capturistas y documentos.
- Departamento: pertenece a un Agente y contiene capturistas.
- Capturista: pertenece a un Departamento y a su Agente.
- Documentos: conservan propietario, Agente y Departamento de origen para trazabilidad.
- Equipos: eliminado funcional y estructuralmente.

## Archivos identificados

### Backend

- `routes/web.php`: contiene rutas del modulo Equipos y rutas de revision sin aislamiento completo.
- `app/Models/User.php`: contiene relacion comentada a Equipos y debe mantener pertenencia de Agente/Departamento.
- `app/Models/Departamento.php`: debe incorporar relacion con su Agente.
- `app/Models/Pedimento.php`, `Cove.php`, `Doda.php`: deben usar scopes organizacionales y conservar snapshots.
- `app/Http/Controllers/Agente/RevisionController.php`: actualmente consulta documentos globalmente.
- `app/Http/Controllers/Agente/UsuarioController.php`: no limita capturistas ni departamentos al Agente.
- `app/Http/Controllers/Agente/DepartamentoController.php`: no valida propiedad del departamento.
- `app/Http/Controllers/Capturista/*.php`: contienen referencias a equipos y requieren separacion borrador/envio.
- `app/Http/Controllers/Agente/EquipoGestionController.php`: programacion exclusiva del modulo Equipos.
- `app/Http/Controllers/Capturista/EquipoController.php`: vista exclusiva del modulo Equipos.
- `app/Models/Equipo.php`: modelo exclusivo de Equipos.

### Base de datos

- `database/migrations/2026_11_15_213241_equipos.php`: crea `equipos` y `equipo_user`.
- `database/migrations/2026_11_20_000001_create_documentos_capturista_tables.php`: agrega `equipo_id` a los tres documentos.
- `database/migrations/2026_11_23_231717_departamentos.php`: agrega departamentos y `departamento_id` a usuarios.
- `database/migrations/2026_11_29_210638_add_agent_and_document_snapshot_columns.php`: agrega jerarquia y snapshots documentales.
- `database/migrations/2026_11_29_210639_create_document_events_table.php`: crea trazabilidad documental.
- `database/migrations/2026_11_29_210640_remove_teams_module_schema.php`: preparara la retirada segura de Equipos, pero no se ejecutara automaticamente.

### Interfaces

- Formularios Pedimento, COVE y DODA contienen campos `equipo_id`.
- Vistas del panel, navegacion y dashboard contienen accesos o textos de Equipos.
- Las vistas de revision requieren aislamiento visual y de servidor.

### Pruebas

- No existen pruebas funcionales especificas de aislamiento, borradores ni revision.
- Solo existen pruebas base de usuario y perfiles.

## Dependencias encontradas

- `pedimentos.equipo_id`, `coves.equipo_id`, `dodas.equipo_id`.
- Tabla pivote `equipo_user`.
- Relacion indirecta por `User::equipos()`.
- Consultas por `equipo_id` en controladores y dashboard.
- Menus y tarjetas de Equipos en vistas.
- Seeders que crean equipos y asignan capturistas.
- Rutas de gestion y consulta de equipos.

## Riesgos

- Eliminar `equipos` o `equipo_user` podria perder asignaciones historicas.
- Los documentos tienen actualmente `equipo_id` opcional y pueden haber sido creados bajo contextos colaborativos.
- Cambiar departamentos no debe modificar `departamento_id` historico de documentos.
- Ejecutar migraciones de SQLite requiere preservar el archivo de base de datos.
- Las referencias existentes a departamentos globales pueden revelar informacion ajena.

## Decision segura

No se ejecutara la migracion de eliminacion de Equipos hasta que el usuario autorice expresamente una operacion que elimina estructura. Los documentos se mantienen y no se eliminan registros. Se crea una migracion reversible que elimina las estructuras exclusivas sin tocar documentos.

## Migraciones necesarias

1. Agregar `agente_id` a departamentos y usuarios.
2. Agregar `agente_id`, `departamento_id` y `enviado_por` a documentos.
3. Crear `document_events`.
4. Retirar `equipo_id`, `equipo_user` y `equipos`.

## Pruebas necesarias

- Administrador conserva acceso global.
- Agente solo consulta sus departamentos, capturistas y documentos.
- Manipulacion de IDs devuelve 403/404.
- Capturista solo crea/consulta sus documentos.
- Borradores parciales en Pedimento, COVE y DODA.
- Validacion estricta al enviar.
- Revision, aprobacion y devolucion.
- Historial de eventos.
- Ausencia de rutas y vistas funcionales de Equipos.

## Estado posterior a la implementacion

- Jerarquia segura aplicada con `agente_id` en departamentos, usuarios y documentos.
- Rutas y vistas de Equipos retiradas.
- Migracion de retiro estructural creada, pero no ejecutada.
- Borradores y envio estricto implementados en Pedimento, COVE y DODA.
- Revision aislada y eventos documentales implementados.

## Auditoria tecnica posterior

### Pruebas HTTP ampliadas

- Las pruebas reales del framework HTTP cubren ambos sentidos de aislamiento entre Agentes.
- Se comprobó manipulación de departamento, capturista, documento, aprobación y devolución.
- El Administrador pudo abrir documentos y consultar capturistas globalmente.
- Pedimento, COVE y DODA fueron probados como borradores vacíos, parciales y enviados.
- Los tres flujos de envío, devolución, reenvío y aprobación quedaron cubiertos.

### Datos históricos actuales

En la base SQLite real:

- Se conservaron 2 Pedimentos, 2 COVE y 1 DODA.
- Los 5 documentos conservan `user_id`, `created_at`, `updated_at`, estado y revisión cuando existe.
- Los documentos creados por el Capturista con ID 3 tienen `departamento_id` y `agente_id` nulos porque ese usuario no tiene asignación organizacional actual.
- El Pedimento con ID 2 conserva `equipo_id = 1` y perdería ese contexto al ejecutar la migración pendiente.

### Referencias residuales

Las referencias activas a Equipos quedaron eliminadas de aplicación, rutas y vistas. Persisten solo en:

- Migraciones históricas y migración pendiente.
- El campo semántico de PDF DODA “contenedores / equipo / N° económico”, que no representa el módulo de gestión eliminado.
- Pruebas HTTP nuevas que verifican explícitamente que las rutas de Equipos no existen.

Las vistas compiladas obsoletas fueron limpiadas.

### Auditoria de la migracion pendiente

La migración elimina:

- `pedimentos.equipo_id`
- `coves.equipo_id`
- `dodas.equipo_id`
- Tabla `equipo_user`
- Tabla `equipos`

Pierde en la base actual:

- 2 registros de Equipos.
- 4 asignaciones capturista-equipo.
- El contexto `equipo_id` del Pedimento ID 2.
- La capacidad de rollback de datos históricos.

La función `down()` recrea tablas y columnas vacías con estructura aproximada. No restaura equipos, roles, miembros, IDs ni valores históricos. Por ello el rollback es estructural, no de datos.

SQLite admite la operación, pero no es segura hasta preservar o transformar primero el contexto histórico.
