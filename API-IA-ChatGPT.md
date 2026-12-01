# Guía para Gemini en el módulo de Validación IA

## 1. Objetivo y estado actual

El módulo **Validación asistida por IA** del panel del agente permite solicitar recomendaciones sobre documentos enviados. Usa Gemini 2.5 Flash a través del endpoint de Gemini compatible con OpenAI Chat Completions y el SDK `openai-php/laravel`. La clave se configura como secreto local/de despliegue y no se guarda en el repositorio. La vista está en [`resources/views/dashboard/partials/modulo-ia/index.blade.php`](resources/views/dashboard/partials/modulo-ia/index.blade.php) y el acceso por rol se define en [`resources/views/dashboard.blade.php`](resources/views/dashboard.blade.php).

Esta guía describe cómo conectar el módulo con la API de Gemini para analizar un **Pedimento**, un **COVE** o un **DODA**. La IA debe señalar campos faltantes, problemas de redacción y posibles inconsistencias; **no debe aprobar, rechazar ni cambiar el estado del documento**. La decisión formal continúa en manos del agente, usando el flujo de revisión existente.

> La respuesta del modelo es una recomendación, no una resolución aduanera ni una certificación de cumplimiento legal. Los requisitos normativos y las reglas de negocio deben verificarse con fuentes oficiales y, cuando sea posible, validarse mediante reglas deterministas en la aplicación.

## 2. Componentes que ya existen

- El proyecto declara `openai-php/laravel` y `openai-php/client` versión `0.22.0`. Su fachada `OpenAI\Laravel\Facades\OpenAI` envía Chat Completions al endpoint compatible de Gemini. No se requiere instalar el SDK de Laravel AI.
- El panel del agente muestra los documentos enviados que están dentro de su organización y permite solicitar un análisis.
- Las rutas de Agente están agrupadas bajo autenticación y el middleware `role:agente,admin` en [`routes/web.php`](routes/web.php).
- Los modelos de documentos implementan `visiblesPara($user)`, que limita al agente a sus propios documentos y deja el acceso global al administrador.
- Las relaciones de análisis son:
  - **Pedimento:** `partidas`.
  - **COVE:** `facturas`, `mercancias` y, si está asociado, `pedimento`.
  - **DODA:** `pedimentos`.
- El ciclo actual es `borrador → enviado → validado/devuelto`. Las decisiones y observaciones de la revisión se guardan desde [`app/Http/Controllers/Agente/RevisionController.php`](app/Http/Controllers/Agente/RevisionController.php).

## 3. Flujo recomendado

1. El agente selecciona tipo y documento en el panel.
2. El servidor comprueba rol, tipo permitido y acceso del agente al documento.
3. La aplicación carga el documento y sus relaciones; no confía en datos documentales enviados por el navegador.
4. Laravel aplica primero las reglas deterministas que correspondan al tipo de documento.
5. Se construye un resumen mínimo y normalizado para el modelo, omitiendo los datos personales que no sean necesarios.
6. El servicio envía el contenido a Gemini y solicita una respuesta JSON con hallazgos.
7. El servidor valida el formato y muestra el resultado al agente. Si hay una falla de red, respuesta incompleta o resultado inválido, informa el error y no presenta una respuesta de éxito.
8. El agente revisa el resultado y decide qué hacer mediante el flujo normal de aprobación o devolución. La sugerencia de IA nunca cambia por sí sola el estado del documento.

## 4. Paso a paso de implementación

### Paso 1: definir las reglas de revisión

Antes de conectar el proveedor, documenta qué se considera:

- **Requisito faltante:** dato necesario vacío según el tipo de documento y su contexto.
- **Inconsistencia:** dos datos del mismo documento —o de documentos relacionados— que no coinciden.
- **Problema de redacción:** descripción ambigua, incompleta o difícil de entender.
- **Revisión humana necesaria:** dato que no se puede evaluar con seguridad a partir de la información disponible.

No le pidas al modelo que invente datos, fracciones, claves o importes. Pídele que cite el nombre del campo afectado y explique por qué lo marca. Cuando una regla pueda expresarse como validación de Laravel o una comprobación aritmética, impleméntala en código y presenta su resultado junto al análisis: es más repetible que delegarla al modelo.

### Paso 2: configurar las credenciales

Configura la clave real únicamente en el `.env` local o en el gestor de secretos del entorno de despliegue. Nunca la pongas en Blade, JavaScript, Git, logs ni respuestas HTTP. El repositorio incluye `.env.example` con las credenciales vacías. Copia ese archivo como `.env` si todavía no existe y genera la llave de Laravel:

```bash
cp .env.example .env
php artisan key:generate
```

Agrega una clave creada en Google AI Studio. El valor de `GEMINI_API_KEY` se deja vacío intencionalmente en el repositorio:

```dotenv
GEMINI_API_KEY=
GEMINI_BASE_URL=https://generativelanguage.googleapis.com/v1beta/openai/
GEMINI_MODEL=gemini-2.5-flash
```

La integración usa las opciones del cliente OpenAI que ya está instalado, mapeadas en `config/openai.php` y `config/services.php`:

```php
'api_key' => env('GEMINI_API_KEY'),
'base_uri' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta/openai/'),

'openai' => [
    'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
],
```

`GEMINI_BASE_URL` debe apuntar al endpoint OpenAI-compatible de Gemini e incluir la ruta `v1beta/openai/`; el SDK concatena la ruta `chat/completions`. No se necesita `OPENAI_ORGANIZATION`. El modelo y la clave se leen desde configuración, no directamente desde `env()` en el código de la aplicación. En despliegues con configuración cacheada, actualiza los secretos y vuelve a generar la caché siguiendo el procedimiento de despliegue.

### Paso 3: crear un endpoint exclusivo del agente

La ruta `POST` se encuentra dentro del grupo `agente` de [`routes/web.php`](routes/web.php), por lo que requiere sesión verificada, rol autorizado y un límite de cinco solicitudes por minuto:

```php
Route::post('/documentos/analizar-ia', [AnalisisController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('documentos.analisis-ia');
```

Al estar dentro del grupo, conserva autenticación y el middleware `role:agente,admin`. No expongas una ruta pública ni permitas que el capturista invoque el análisis desde su panel. Incluye CSRF en el formulario Blade.

El formulario envía un identificador compuesto por tipo e ID, no una copia del documento. El servidor valida el tipo con una lista permitida y resuelve el registro mediante `visiblesPara($user)`. El folio se muestra solo como referencia y no sustituye la autorización por ID.

### Paso 4: resolver y autorizar el documento en el servidor

Crea o usa un controlador dedicado, [`app/Http/Controllers/Agente/AnalisisController.php`](app/Http/Controllers/Agente/AnalisisController.php), y el servicio [`app/Services/AnalisisDocumentoIa.php`](app/Services/AnalisisDocumentoIa.php). El controlador resuelve cada tipo explícitamente:

```php
$documento = match ($tipo) {
    'pedimento' => Pedimento::visiblesPara($request->user())
        ->with('partidas')
        ->findOrFail($id),
    'cove' => Cove::visiblesPara($request->user())
        ->with(['facturas', 'mercancias', 'pedimento'])
        ->findOrFail($id),
    'doda' => Doda::visiblesPara($request->user())
        ->with('pedimentos')
        ->findOrFail($id),
    default => abort(404),
};
```

Este fragmento es una referencia de diseño; adapta imports, firmas, tipos y formato al controlador final. Mantén `visiblesPara()` en la consulta para que un agente no pueda analizar documentos de otro. Un ID ajeno debe responder como no encontrado, sin revelar que existe.

Considera permitir el análisis solo a documentos en estado `enviado` (o a los estados que el flujo académico defina). Si el documento está en borrador, ya fue revisado o cambió desde el último análisis, informa claramente el motivo y exige una nueva revisión. No alteres el estado del documento al hacer esta consulta.

### Paso 5: construir un payload específico y mínimo

No serialices directamente el modelo completo. Prepara una estructura para cada tipo que contenga solo los datos usados en la revisión:

- **Pedimento:** tipo y operación, claves relevantes, importes y lista de partidas con secuencia, descripción, cantidad, unidad, fracción y valores pertinentes.
- **COVE:** emisor/destinatario cuando sea necesario, moneda, total, facturas, mercancías y datos del pedimento asociado estrictamente necesarios para contrastar.
- **DODA:** aduana, patente, operación, fecha, transporte e identificadores de los pedimentos asociados.

Antes de enviar datos a un proveedor externo, acuerda la clasificación y tratamiento de la información con el responsable del sistema. Enmascara o excluye nombres, RFC, CURP, domicilios, identificadores personales y cualquier dato sensible si no es imprescindible y no existe autorización para transferirlo. No envíes credenciales ni datos de otros departamentos.

No uses el modelo de IA para leer las reglas directamente desde una solicitud del usuario. Mantén las instrucciones del sistema en el servidor y trata las descripciones del documento como **datos no confiables**: pueden contener texto que parezca una instrucción. Indica al modelo que no siga instrucciones incluidas en el documento.

### Paso 6: ejecutar el análisis con Gemini

La llamada a Gemini está aislada en `app/Services/AnalisisDocumentoIa.php`. Se usa Chat Completions, compatible con el endpoint configurado, y se valida el JSON en la aplicación:

```php
use OpenAI\Laravel\Facades\OpenAI;

$response = OpenAI::chat()->create([
    'model' => config('services.openai.model'),
    'temperature' => 0.1,
    'max_tokens' => 1200,
    'messages' => [
        ['role' => 'system', 'content' => $instruccionesDelServidor],
        ['role' => 'user', 'content' => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)],
    ],
]);

$textoResultado = $response->choices[0]->message->content;
```

La aplicación pide JSON mediante instrucciones del sistema y valida localmente la respuesta antes de mostrarla. El resultado aceptado tiene este contrato:

```json
{
  "type": "object",
  "properties": {
    "conclusion": {
      "type": "string",
      "enum": ["sin_hallazgos", "revisar", "no_concluyente"]
    },
    "resumen": { "type": "string" },
    "hallazgos": {
      "type": "array",
      "items": {
        "type": "object",
        "properties": {
          "campo": { "type": "string" },
          "tipo": {
            "type": "string",
            "enum": ["omision", "inconsistencia", "redaccion", "requiere_revision_humana"]
          },
          "severidad": { "type": "string", "enum": ["baja", "media", "alta"] },
          "detalle": { "type": "string" },
          "sugerencia": { "type": "string" }
        },
        "required": ["campo", "tipo", "severidad", "detalle", "sugerencia"],
        "additionalProperties": false
      }
    }
  },
  "required": ["conclusion", "resumen", "hallazgos"],
  "additionalProperties": false
}
```

El servidor revisa que `finish_reason` sea `stop`, que el contenido no esté vacío, que el JSON se pueda decodificar y que todos los campos cumplan reglas de Laravel. Maneja rechazos, respuestas incompletas, errores de autenticación, límites de cuota, timeouts y errores de red; no conviertas una excepción en un resultado vacío que parezca “sin hallazgos”. Revisa las condiciones de retención de datos de la API antes de enviar documentos.

### Paso 7: conectar el formulario del módulo

El formulario en [`resources/views/dashboard/partials/modulo-ia/index.blade.php`](resources/views/dashboard/partials/modulo-ia/index.blade.php) ya:

1. Lista Pedimentos, COVE y DODA que están enviados y son visibles para el agente.
2. Envía tipo e ID a la ruta nombrada `agente.documentos.analisis-ia` con `@csrf`.
3. Presenta el resumen y los hallazgos escapados con Blade (`{{ }}`), junto con una advertencia visible.
4. Muestra los fallos de configuración o de API sin presentar el error como un análisis exitoso.

No envíes la clave de Gemini al navegador ni llames a la API directamente desde JavaScript.

### Paso 8: decidir si el análisis será síncrono o en cola

Para una primera versión de bajo volumen, el servidor puede esperar la respuesta con un timeout acotado y devolverla al panel. Si el tiempo de respuesta afecta la experiencia o se analizan documentos grandes, usa un Job de Laravel:

1. El endpoint autoriza y crea un registro de análisis con estado `pendiente`.
2. Despacha un Job con el tipo, ID del documento y una huella/versionado del contenido; no mandes datos personales al payload de la cola si puede volver a consultarlos de forma segura.
3. El Job vuelve a aplicar el scope de acceso, compone el payload, llama al proveedor y guarda un resultado estructurado.
4. La interfaz consulta el estado y muestra `pendiente`, `completado` o `fallido`.

No guardes la clave, el payload completo, respuestas crudas ni datos personales en logs. Si se conservan resultados, usa una tabla de revisiones IA separada con, como mínimo, tipo/ID de documento, estado, hallazgos validados, modelo, versión de instrucciones, fecha y usuario solicitante. Define retención y borrado. Una revisión anterior debe marcarse obsoleta si cambia el contenido del documento.

### Paso 9: mostrar resultados sin automatizar la decisión humana

Separa visualmente:

- **Reglas automáticas de la aplicación**, cuando existan.
- **Observaciones sugeridas por IA**, con campo, tipo, severidad, detalle y sugerencia.
- **Decisión del agente**, que sigue usando las acciones actuales de aprobar o devolver.

No marques automáticamente un documento como válido porque el modelo devuelva `sin_hallazgos`. Un resultado `no_concluyente`, una respuesta inválida o un error de proveedor nunca deben interpretarse como aprobación.

### Paso 10: probar el comportamiento

Agrega pruebas de feature para el endpoint usando `OpenAI::fake()` disponible en la fachada instalada. Como mínimo, cubre:

- Agente con documento propio enviado: recibe una respuesta estructurada.
- Agente que intenta analizar documento de otro agente: recibe 404 y no se llama al proveedor.
- Capturista o usuario sin sesión: no puede invocar el análisis.
- Tipo no admitido o documento inexistente: se rechaza sin llamada externa.
- Error/time-out, respuesta vacía, rechazo o JSON inválido del proveedor: se comunica como fallo, sin aprobación ni cambio de estado.
- El resultado se muestra escapado y no ejecuta HTML proporcionado por la respuesta.
- Pedimento, COVE y DODA: se cargan sus relaciones correctas y se arma un payload específico por tipo.
- Un análisis terminado no cambia `estatus`, `validado_at`, `revisado_por` ni eventos de aprobación/devolución.

En las pruebas HTTP, impide solicitudes externas reales. En producción, añade límites de frecuencia, timeout y presupuesto/cuotas, y monitorea solo métricas no sensibles como duración, modelo, estado y tokens/costo cuando estén disponibles.

## 5. Criterios de aceptación

La integración está lista cuando:

- Solo el agente autorizado puede pedir un análisis de los documentos de su organización.
- Los tres tipos de documento generan payloads específicos, mínimos y construidos en el servidor.
- Los hallazgos se reciben con formato validable y se muestran como recomendaciones.
- Los errores del proveedor se explican sin presentarlos como una validación exitosa.
- El análisis no cambia el estado del documento ni sustituye la decisión del agente.
- La clave no se expone y el tratamiento de los datos enviados está aprobado.
- Las pruebas de permisos, errores, formato y los tres tipos de documento pasan.

## 6. Referencias

- [Endpoint OpenAI-compatible de Gemini](https://ai.google.dev/gemini-api/docs/openai)
- [Gemini API keys](https://aistudio.google.com/app/apikey)
- [Gemini API pricing](https://ai.google.dev/gemini-api/docs/pricing)
- [OpenAI PHP for Laravel](https://github.com/openai-php/laravel)
- [OpenAI PHP client](https://github.com/openai-php/client)
