# AduanaSim

AduanaSim es un simulador web académico para practicar la preparación y revisión de documentos de despacho aduanero. Permite que capturistas elaboren documentos, agentes organicen y revisen el trabajo de sus departamentos, y administradores gestionen el acceso al sistema.

## Funcionalidades principales

- **Pedimentos:** captura de pedimentos tradicionales y simplificados, con partidas, datos de operación y generación de documentos PDF.
- **COVE:** captura de comprobantes de valor, facturas y mercancías, con opción de relacionarlos con un pedimento.
- **DODA:** registro de información de despacho y generación de representaciones académicas con identificadores QR o de barras.
- **Revisión:** envío de documentos para su revisión, aprobación o devolución con observaciones e historial de eventos.
- **Organización:** departamentos y capturistas asociados a un agente, con aislamiento de documentos entre agentes. El administrador conserva acceso global.
- **Validación asistida por IA:** desde el panel del agente, analiza Pedimentos, COVE y DODA enviados a revisión. Gemini identifica posibles omisiones, inconsistencias y problemas de redacción; los resultados son recomendaciones y no modifican el documento ni sustituyen la decisión del agente.
- **Integración con Gemini:** la llamada se realiza en el servidor mediante el endpoint Chat Completions compatible con OpenAI y el SDK ya instalado. Requiere una clave de Gemini API; consulta [API-IA-ChatGPT.md](API-IA-ChatGPT.md) para configurar las variables `GEMINI_*`. La clave no se incluye en el repositorio.

## Roles y flujo de trabajo

| Rol | Responsabilidades |
| --- | --- |
| **Capturista** | Prepara pedimentos, COVE y DODA; guarda borradores y envía documentos a revisión. Consulta sus documentos y el estado de cada uno. |
| **Agente** | Administra sus departamentos y capturistas; revisa los documentos recibidos, los valida o los devuelve con observaciones. También puede solicitar sugerencias de IA para documentos enviados, sin que estas cambien su estado. |
| **Administrador** | Gestiona usuarios y tiene acceso global a la información del sistema. |

El flujo documental habitual es `borrador → enviado → validado` o `borrador → enviado → devuelto`. Un documento devuelto puede corregirse y volver a enviarse. Las acciones de revisión guardan su estado, usuario y observaciones.

## Tecnologías

- PHP 8.3 y Laravel 13
- MySQL/MariaDB o SQLite
- Node.js y npm para compilar los recursos de frontend
- Blade y Alpine.js para la interfaz
- Dompdf para generación de PDF; bibliotecas QR y de códigos de barras para las representaciones documentales

## Instalación local

Requisitos: PHP 8.3 con las extensiones requeridas por Laravel y el controlador de base de datos elegido, Composer, Node.js/npm y una base de datos disponible.

```bash
git clone https://github.com/xX0Zero0Xx/AduanaSim.git
cd AduanaSim

composer install
npm install
```

Configura un archivo `.env` en la raíz con los datos de tu entorno. Por ejemplo, para MySQL:

```dotenv
APP_NAME=AduanaSim
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=aduanasim
DB_USERNAME=root
DB_PASSWORD=
```

Crea previamente la base de datos indicada y luego ejecuta:

```bash
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Abre `http://127.0.0.1:8000`. Para trabajar con Vite en modo desarrollo, usa `npm run serve`, que inicia Laravel y Vite en conjunto, o ejecuta `npm run dev` en otra terminal junto con `php artisan serve`.

El seeder crea cuentas iniciales para el administrador y los agentes, además de cargar los catálogos base. Las cuentas sembradas son para desarrollo: establece credenciales seguras y revisa la configuración antes de desplegar el sistema.

## Pruebas

Ejecuta la suite de pruebas con:

```bash
php artisan test --compact
```

Para validar la compilación de frontend:

```bash
npm run build
```
