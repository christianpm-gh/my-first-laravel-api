# Estado y cambios de la API de Usuarios (Demo)

Fecha: 2025-09-27

## Objetivo

Reestructurar la demo de API para Usuarios alineándola con el modelo `App\Models\User` pero usando persistencia en archivo JSON privado para simplificar localmente.

## Cambios principales

1. BackendController

    - Eliminado arreglo hardcodeado de usuarios.
    - Persistencia en `storage/app/private/users.json` usando `Storage`.
    - Estructura de entidad alineada con `User`:
        - id, name, email, email_verified_at (nullable), password (hash), remember_token (nullable), created_at, updated_at.
    - Campos sensibles (`password`, `remember_token`) no se devuelven en responses (sanitización).
    - Validaciones y reglas:
        - create: requiere `name`, `email` válido y `password` >= 6.
        - email único (409 si está usado).
        - update: permite `name`, `email`, `password`, `email_verified_at`, `remember_token`.
        - password se hashea si se actualiza.
    - Nuevos helpers: `loadUsers`, `saveUsers`, `sanitizeUser`, `isEmailUnique`.
    - Nuevo endpoint: `DELETE /api/backend/{id}` para eliminar usuarios.

2. Rutas (`routes/api.php`)

    - GET /api/backend → getAll
    - GET /api/backend/{id} → get
    - POST /api/backend → create
    - PUT /api/backend/{id} → update
    - DELETE /api/backend/{id} → delete

3. Postman
    - Colección actualizada en `postman/backend-collection.postman_collection.json`.
    - Environment `postman/Local.postman_environment.json` con variables: `baseUrl`, `id`.
    - Requests incluyen descripciones y tests mínimos.

## Estado final de consistencia

-   Datos iniciales: `users.json` comienza vacío; se crea al primer acceso.
-   IDs autoincrementales basados en la mayor clave existente + 1.
-   Unicidad por `email` asegurada en create/update.
-   Campos sensibles no salen por API.
-   Timestamps en ISO8601 (`created_at`, `updated_at`).
-   Almacenamiento en carpeta privada (`storage/app/private/`).

## Consideraciones

-   Esta demo no usa base de datos; no hay migraciones ni Eloquent en runtime.
-   Si `users.json` se corrompe, el controlador intenta recuperarse usando array vacío.
-   Para producción, usar Eloquent + migraciones + políticas, y mover validaciones a Form Requests.

## Cómo probar (rápido)

1. Arranca el servidor (baseUrl por defecto: http://localhost:8000)
2. Importa colección y environment en Postman y selecciona `Local`.
3. Ejecuta en orden:
    - Get All Users → debería devolver `[]` en la primera vez.
    - Create User (edita email) → 201.
    - Get All Users → ahora verás el usuario creado.
    - Update User (usa id creado) → 200/404 según exista.
    - Delete User → 200/404.

## Próximos pasos sugeridos

-   Migrar a Eloquent y MySQL/SQLite.
-   Añadir paginación y búsqueda.
-   Autenticación (Laravel Sanctum) y autorización.
-   Tests de Pest/Feature para el CRUD.
