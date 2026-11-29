# Informe final AduanaSim

## A. Cambios realizados

- Se agrego relacion persistente entre Agente, Departamento y Capturista.
- Se agregaron snapshots de Agente y Departamento en Pedimentos, COVE y DODA.
- Se aislo el listado y acceso de documentos, departamentos y capturistas por Agente.
- Se conservó el acceso global del Administrador.
- Se separo el guardado de borrador de la validacion al enviar.
- Se agregaron botones `Guardar borrador` y `Mandar a validar` en creacion y edicion.
- Se agregaron validaciones estrictas al enviar los tres tipos documentales.
- Se registro trazabilidad en `document_events`.
- Se agregaron aprobacion y devolucion con eventos y observaciones.
- Se retiraron rutas, controladores, modelos, vistas y enlaces funcionales de Equipos.
- Se actualizaron seeders para no crear Equipos.
- El seeder principal crea únicamente un Administrador y dos Agentes, además de los catálogos base; no crea Departamentos ni documentos de muestra.
- La carga de catálogos puede repetirse sin duplicar registros ni eliminar los existentes.
- Se ampliaron filtros del historial general del Agente.

## B. Archivos modificados

Los principales archivos modificados son:

- `routes/web.php`: rutas aisladas y retiro de rutas de Equipos.
- `app/Models/User.php`, `Departamento.php`, `Pedimento.php`, `Cove.php`, `Doda.php`: relaciones y scopes.
- `app/Http/Controllers/Agente/RevisionController.php`: revision aislada, filtros y trazabilidad.
- `app/Http/Controllers/Agente/UsuarioController.php`: capturistas asociados al Agente.
- `app/Http/Controllers/Agente/DepartamentoController.php`: departamentos asociados al Agente.
- `app/Http/Controllers/Capturista/PedimentoController.php`: borrador y envio estricto.
- `app/Http/Controllers/Capturista/CoveController.php`: borrador y envio estricto.
- `app/Http/Controllers/Capturista/DodaController.php`: borrador y envio estricto.
- Formularios y vistas de los tres modulos documentales: botones y retiro de campos de Equipos.
- `resources/views/dashboard.blade.php` y parciales: retiro visual del modulo Equipos.
- `tests/Feature/DocumentHierarchyTest.php`: cobertura de aislamiento y borradores.

## C. Archivos eliminados

- `app/Models/Equipo.php`.
- `app/Http/Controllers/Agente/EquipoGestionController.php`.
- `app/Http/Controllers/Capturista/EquipoController.php`.
- Vistas de gestion y consulta de Equipos en `resources/views/agente/equipos/` y `resources/views/capturista/equipo/`.

Los archivos historicos de migracion de Equipos se conservan para preservar el orden de migraciones existentes.

## D. Migraciones

Ejecutadas de forma segura:

- `2026_11_29_210638_add_agent_and_document_snapshot_columns.php`: agrega `agente_id`, `departamento_id` y `enviado_por`.
- `2026_11_29_210639_create_document_events_table.php`: crea el historial estructurado.

Pendiente por autorizacion:

- `2026_11_29_210640_remove_teams_module_schema.php`: elimina `equipo_id`, `equipo_user` y `equipos`.

No se ejecuto esta migracion porque puede retirar asignaciones y estructura historica de Equipos. No se perdieron documentos ni registros existentes.

## E. Seguridad

- El Administrador conserva consultas globales mediante scopes que no restringen a Admin.
- El Agente solo puede consultar documentos cuyo `agente_id` coincide con su cuenta.
- Los departamentos se limitan por `agente_id`.
- Los capturistas se limitan por `agente_id` y departamento.
- Los documentos revisados se resuelven con scopes de servidor.
- Los IDs manipulados de documento ajeno devuelven 404.
- COVE y DODA impiden asociar Pedimentos ajenos.

## F. Flujo documental

1. El Capturista guarda borradores parciales o vacios.
2. El borrador conserva propietario, Agente y Departamento de origen.
3. Al seleccionar `Mandar a validar`, se ejecuta validacion estricta.
4. Si falta informacion, se muestran errores y no cambia el estado.
5. Si es valido, se registra `enviado_at`, `enviado_por`, estado `enviado` y evento historico.
6. El Agente revisa, aprueba o devuelve documentos de su organizacion.
7. Las aprobaciones y devoluciones quedan registradas con usuario, fecha, estados y observaciones.

## G. Pruebas

- `IMPLEMENTADA Y VERIFICADA`: aislamiento basico entre Agentes.
- `IMPLEMENTADA Y VERIFICADA`: borradores vacios para Pedimento, COVE y DODA.
- `IMPLEMENTADA Y VERIFICADA`: rechazo estricto de envios incompletos.
- `IMPLEMENTADA Y VERIFICADA`: ausencia de rutas de Equipos.
- `IMPLEMENTADA Y VERIFICADA`: suite completa de PHPUnit.
- Comando: `php artisan test --compact`.
- Resultado: 39 pruebas aprobadas, 135 aserciones.
- Comando frontend: `npm run build`.
- Resultado: compilacion Vite correcta.
- Comandos PHP: sintaxis validada en archivos modificados y vistas.
- Estado rutas: verificado sin rutas funcionales de Equipos.

## H. Problemas pendientes

- Falta autorizacion expresa para ejecutar la migracion destructiva que elimina las tablas y columnas de Equipos.
- La base de datos real conserva esos datos hasta ejecutar la migracion aprobada.

## I. Resultado de compilacion

La aplicacion PHP, las pruebas y la compilacion Vite verificadas finalizan correctamente. La migracion de Equipos permanece pendiente y no afecta documentos existentes.

## J. Auditoria tecnica posterior

### Estados finales

- `IMPLEMENTADA Y VERIFICADA`: jerarquia de Administrador, Agente, Departamento y Capturista en pruebas HTTP.
- `IMPLEMENTADA Y VERIFICADA`: aislamiento bidireccional entre Agentes y manipulación de filtros/POST.
- `IMPLEMENTADA Y VERIFICADA`: acceso global del Administrador.
- `IMPLEMENTADA Y VERIFICADA`: borradores vacíos y parciales de Pedimento, COVE y DODA.
- `IMPLEMENTADA Y VERIFICADA`: recuperación, edición, envío incompleto y envío completo.
- `IMPLEMENTADA Y VERIFICADA`: aprobación, devolución, observaciones y reenvío.
- `IMPLEMENTADA Y VERIFICADA`: suite completa y compilación Vite.
- `PARCIAL`: trazabilidad histórica antigua de Departamento/Agente, porque registros anteriores sin usuario organizacional conservan campos nulos.
- `BLOQUEADA`: ejecución de la migración de retiro de Equipos.
- `PENDIENTE`: eliminación física de tablas/columnas hasta autorizar y respaldar datos.

### Resultados reales

- Suite completa: 43 pruebas, 186 aserciones.
- Pruebas ampliadas de DocumentHierarchy: 8 pruebas, 69 aserciones.
- Build: Vite 8.3.8, compilación exitosa.
- Migración destructiva: aún pendiente.
- Referencias activas residuales: ninguna al módulo funcional de Equipos.
- Documentos históricos: propiedad y fechas conservadas; contexto organizacional incompleto solo para registros antiguos sin asignación.

### Seguridad de la migracion

No se considera segura en su estado actual porque elimina registros históricos de Equipos y una asignación histórica de Pedimento sin respaldo o transformación previa. Su `down()` no puede restaurar datos.

## K. Preparacion de pruebas locales con seeders

- `DatabaseSeeder` ejecuta únicamente los usuarios de prueba y los catálogos; crea 1 Administrador y 2 Agentes.
- No genera Departamentos, Capturistas ni Pedimentos de muestra. Las cuentas nuevas usan `Panecito123`; las existentes conservan sus contraseñas.
- Validación de seeding en base SQLite en memoria: ejecución duplicada sin cambios en conteos.
- No se ejecutó `migrate:fresh`, ningún seeder contra la base local, ni se alteraron sus datos. La migración de eliminación de Equipos sigue pendiente.
