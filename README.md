# API E-commerce Segura con Swagger Completo

API REST construida con **Laravel 12** para gestionar clientes, catálogo de productos y compras con pago en línea mediante **Stripe**. Incluye autenticación con tokens (Laravel Sanctum), documentación interactiva con **Swagger/OpenAPI** y manejo consistente de errores en formato JSON.

## Stack técnico

- PHP 8.2+
- Laravel 12
- MySQL / MariaDB
- Laravel Sanctum (autenticación por token)
- `darkaonline/l5-swagger` (documentación OpenAPI 3)
- `stripe/stripe-php` (pasarela de pago)

## Requisitos previos

- PHP >= 8.2 con las extensiones `pdo_mysql`, `openssl`, `mbstring`, `zip`, `fileinfo`
- Composer 2
- MySQL / MariaDB (por ejemplo, el servidor incluido en XAMPP)
- Una cuenta de Stripe en modo test (opcional para probar el flujo de pago, no requerida para el resto de la API)

## Instalación

1. Clonar el repositorio e instalar dependencias:

   ```bash
   git clone <URL_DEL_REPOSITORIO>
   cd ecommerce-api
   composer install
   ```

2. Copiar el archivo de entorno y generar la clave de la aplicación:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Configurar la base de datos en `.env`:

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ecommerce_api
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Crear la base de datos (por ejemplo, con el cliente de MySQL):

   ```bash
   mysql -u root -e "CREATE DATABASE ecommerce_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

4. Configurar las credenciales de Stripe en `.env` (obtenerlas en el [Dashboard de Stripe](https://dashboard.stripe.com/test/apikeys)):

   ```env
   STRIPE_KEY=pk_test_...
   STRIPE_SECRET=sk_test_...
   STRIPE_WEBHOOK_SECRET=whsec_...
   ```

5. Ejecutar migraciones y seeders (crea un usuario de prueba y un catálogo de productos de ejemplo):

   ```bash
   php artisan migrate --seed
   ```

   Usuario de prueba creado por el seeder:
   - **email:** `test@example.com`
   - **password:** `password`

   El seeder carga **27 productos** (tres páginas de 9 en el frontend), cada uno con su
   fotografía en `public/images/products/`. Las imágenes las sirve esta misma API, de modo
   que el catálogo no depende de ningún servicio externo: antes apuntaban a
   `picsum.photos`, que devuelve fotos aleatorias sin relación con el producto, y a
   `via.placeholder.com`, que dejó de existir y dejaba las imágenes rotas.

   Son fotografías de Wikimedia Commons con licencia libre. Las licencias CC BY y CC BY-SA
   **exigen atribuir al autor**, y esa atribución está en
   [`public/images/products/CREDITS.md`](public/images/products/CREDITS.md).

6. Generar la documentación de Swagger:

   ```bash
   php artisan l5-swagger:generate
   ```

7. Levantar el servidor de desarrollo:

   ```bash
   php artisan serve
   ```

   La API quedará disponible en `http://127.0.0.1:8000/api` y la documentación interactiva en `http://127.0.0.1:8000/api/documentation`.

## Documentación de la API (Swagger / OpenAPI)

La documentación se genera automáticamente a partir de anotaciones (`#[OA\...]`) en los controladores ubicados en `app/Http/Controllers/Api`. Con `L5_SWAGGER_GENERATE_ALWAYS=true` (valor por defecto en `.env.example`) la documentación se regenera en cada request durante desarrollo.

- **Swagger UI:** `GET /api/documentation`
- **Especificación JSON:** `GET /docs/api-docs.json`

Para autenticar los endpoints protegidos desde Swagger UI, hacer clic en **Authorize** e ingresar `Bearer {token}` obtenido de `/api/login` o `/api/register`.

## Autenticación

La API utiliza tokens personales de **Laravel Sanctum**. Tras registrarse o iniciar sesión, se recibe un token que debe enviarse en cada request protegida:

```
Authorization: Bearer {token}
```

## Endpoints principales

| Método | Endpoint | Auth | Descripción |
|---|---|---|---|
| POST | `/api/register` | No | Registrar un nuevo cliente |
| POST | `/api/login` | No | Iniciar sesión y obtener token |
| POST | `/api/logout` | Sí | Cerrar sesión (revoca el token actual) |
| GET | `/api/me` | Sí | Usuario autenticado |
| GET | `/api/products` | No | Listado público de productos (filtro `search`, paginado) |
| GET | `/api/products/{product}` | No | Detalle de un producto |
| POST | `/api/products` | Sí | Crear producto |
| PUT | `/api/products/{product}` | Sí | Actualizar producto |
| DELETE | `/api/products/{product}` | Sí | Eliminar producto |
| GET | `/api/orders` | Sí | Historial de compras del usuario autenticado |
| POST | `/api/orders` | Sí | Crear una orden y una intención de pago en Stripe |
| GET | `/api/orders/{order}` | Sí | Detalle de una orden propia |
| POST | `/api/orders/{order}/confirm-payment` | Sí | Sincronizar el estado del pago con Stripe |
| POST | `/api/stripe/webhook` | No (firma verificada) | Webhook de Stripe para actualizar pagos automáticamente |

## Flujo de compra con Stripe

1. El cliente se registra/inicia sesión y obtiene un token (`/api/register`, `/api/login`).
2. El cliente consulta el catálogo (`GET /api/products`).
3. El cliente crea una orden enviando los productos y cantidades deseadas:

   ```json
   POST /api/orders
   {
     "items": [
       { "product_id": 1, "quantity": 2 },
       { "product_id": 3, "quantity": 1 }
     ]
   }
   ```

   El servidor valida el stock disponible, crea la orden y sus ítems dentro de una transacción de base de datos, descuenta el stock, y crea un `PaymentIntent` en Stripe por el total de la orden. La respuesta incluye la orden creada y el `client_secret` necesario para confirmar el pago desde el frontend (Stripe.js / Elements / mobile SDK).
4. El frontend confirma el pago con Stripe usando el `client_secret`.
5. El estado del pago se sincroniza de dos formas (cualquiera de las dos es suficiente):
   - **Webhook (recomendado en producción):** configurar un endpoint de Stripe apuntando a `POST /api/stripe/webhook`. Este verifica la firma (`Stripe-Signature`) usando `STRIPE_WEBHOOK_SECRET` y actualiza automáticamente el estado del pago y de la orden.
   - **Sincronización manual:** `POST /api/orders/{order}/confirm-payment`, útil en entornos de desarrollo local sin un webhook público (se puede usar el [Stripe CLI](https://stripe.com/docs/stripe-cli) con `stripe listen --forward-to localhost:8000/api/stripe/webhook` para probar webhooks localmente).

## Manejo de errores

Todas las respuestas de error de la API siguen un formato JSON consistente:

```json
{ "message": "The given data was invalid.", "errors": { "email": ["The email field is required."] } }
```

| Código | Caso |
|---|---|
| 401 | No autenticado |
| 403 | Acción no autorizada (por ejemplo, ver la orden de otro usuario) |
| 404 | Recurso no encontrado |
| 422 | Error de validación / stock insuficiente |
| 502 | Error al comunicarse con Stripe |
| 500 | Error interno del servidor |

## Base de datos

| Tabla | Descripción |
|---|---|
| `users` | Clientes registrados |
| `products` | Catálogo de productos |
| `orders` | Órdenes de compra (estado: `pending`, `paid`, `failed`, `cancelled`) |
| `order_items` | Detalle de productos por orden (con snapshot de nombre y precio) |
| `payments` | Registro de transacciones de Stripe asociadas a cada orden |

## Pruebas manuales rápidas

```bash
# Registro
curl -X POST http://127.0.0.1:8000/api/register \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"name":"Jane Doe","email":"jane@example.com","password":"secret123","password_confirmation":"secret123"}'

# Listar productos
curl http://127.0.0.1:8000/api/products

# Crear una orden (reemplazar TOKEN por el token recibido al registrarse/iniciar sesión)
curl -X POST http://127.0.0.1:8000/api/orders \
  -H "Authorization: Bearer TOKEN" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"items":[{"product_id":1,"quantity":2}]}'
```

## Estructura relevante del proyecto

```
app/
  Http/
    Controllers/Api/    # AuthController, ProductController, OrderController, StripeWebhookController
    Requests/            # Form Requests con las reglas de validación
  Models/                # User, Product, Order, OrderItem, Payment
database/
  migrations/
  seeders/               # ProductSeeder con catálogo de ejemplo
routes/
  api.php                # Rutas de la API
bootstrap/
  app.php                # Middleware, rutas y manejo de excepciones en JSON
```
