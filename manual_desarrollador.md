# Manual del Desarrollador - MIS Library

## 📋 Tabla de Contenidos

1. [Resumen del Proyecto](#-resumen-del-proyecto)
2. [Arquitectura General](#️-arquitectura-general)
3. [Stack Tecnológico](#-stack-tecnológico)
4. [Estructura del Proyecto](#-estructura-del-proyecto)
5. [Backend (Laravel)](#-backend-laravel)
6. [Frontend (Vue + TypeScript)](#-frontend-vue--typescript)
7. [Base de Datos](#-base-de-datos)
8. [Autenticación y Autorización](#-autenticación-y-autorización)
9. [Flujos de Trabajo Principales](#-flujos-de-trabajo-principales)
10. [Configuración y Despliegue](#️-configuración-y-despliegue)
11. [Convenciones de Código](#-convenciones-de-código)

---

## 📖 Resumen del Proyecto

**MIS Library** es un sistema moderno de gestión de bibliotecas desarrollado con Laravel 12 y Vue 3. El sistema permite:

- ✅ Gestión de catálogo de libros (físicos y digitales)
- ✅ Sistema de préstamos y devoluciones
- ✅ Reservas de libros
- ✅ Descargas de PDFs (con límites diarios)
- ✅ Gestión de usuarios con roles y permisos
- ✅ Panel administrativo completo
- ✅ Sistema de reclamos y contacto
- ✅ Autenticación con verificación de email y 2FA
- ✅ Temas claro/oscuro
- ✅ Multilenguaje

---

## 🏗️ Arquitectura General

```mermaid
flowchart TB
    subgraph Client["🌐 Cliente (Navegador)"]
        VUE["Vue 3 + TypeScript"]
        INERTIA_CLIENT["Inertia.js Cliente"]
    end

    subgraph Server["🖥️ Servidor (Laravel)"]
        ROUTES["Routes<br/>(web.php, admin.php)"]
        MIDDLEWARE["Middlewares<br/>(auth, roles, ensure_active)"]
        CONTROLLERS["Controllers"]
        MODELS["Models<br/>(Eloquent ORM)"]
        INERTIA_SERVER["Inertia.js Server"]
    end

    subgraph Database["💾 Base de Datos"]
        MYSQL["MySQL/SQLite"]
    end

    subgraph Storage["📦 Almacenamiento"]
        FILES["Archivos<br/>(PDFs, imágenes)"]
    end

    VUE <--> INERTIA_CLIENT
    INERTIA_CLIENT <--> INERTIA_SERVER
    INERTIA_SERVER --> ROUTES
    ROUTES --> MIDDLEWARE
    MIDDLEWARE --> CONTROLLERS
    CONTROLLERS --> MODELS
    MODELS <--> MYSQL
    CONTROLLERS --> FILES
```

### Flujo de Solicitud

1. **Usuario** interactúa con la UI de Vue
2. **Inertia.js** intercepta navegación y envía peticiones AJAX
3. **Laravel** procesa la solicitud a través de rutas y middlewares
4. **Controladores** ejecutan lógica de negocio usando modelos
5. **Respuesta Inertia** devuelve datos JSON + nombre del componente Vue
6. **Vue** renderiza el componente con los datos recibidos

### ¿Cómo Funciona Inertia.js Internamente?

**Inertia.js** es el puente que permite crear SPAs sin necesidad de construir una API REST. Funciona interceptando la navegación del navegador y transformándola en peticiones AJAX.

#### Ciclo de Request/Response

**1. Primera Carga (SSR-like)**:

Cuando el usuario accede por primera vez a una página:

```
Navegador ---[GET /books]---> Laravel
                               ↓
                         BookController::index()
                               ↓
                    Inertia::render('Books/Index', $data)
                               ↓
                    Genera HTML completo con:
                    - <div id="app" data-page="{...}"></div>
                    - Scripts de Vue/Inertia
                               ↓
Navegador <---[HTML]--- Laravel
    ↓
Vue monta la app y "hidrata" con los datos
```

**2. Navegación Subsecuente (SPA)**:

Cuando el usuario navega a otra página (ej: hace clic en un libro):

```
Usuario hace clic en <Link href="/books/1">
    ↓
Inertia.js intercepta el evento
    ↓
Envía petición AJAX:
GET /books/1
Headers: { 'X-Inertia': true, 'X-Inertia-Version': '...' }
    ↓
Laravel detecta header X-Inertia
    ↓
BookController::show()
    ↓
Inertia::render('Books/Show', $book)
    ↓
En lugar de HTML, devuelve JSON:
{
  "component": "Books/Show",
  "props": { "book": {...} },
  "url": "/books/1",
  "version": "..."
}
    ↓
Inertia.js recibe la respuesta
    ↓
Actualiza el historial del navegador (pushState)
    ↓
Vue desmonta el componente anterior
    ↓
Vue monta Books/Show.vue con las nuevas props
```

**3. Manejo de Formularios**:

```vue
<!-- En el componente Vue -->
<script setup>
import { router } from '@inertiajs/vue3';

const handleSubmit = () => {
    router.post(
        '/cart',
        { book_id: 1 },
        {
            preserveScroll: true,
            onSuccess: () => console.log('Agregado'),
            onError: (errors) => console.log(errors),
        },
    );
};
</script>
```

Flujo interno:

```
router.post() se ejecuta
    ↓
Inertia envía:
POST /cart
Headers: { 'X-Inertia': true }
Body: { book_id: 1 }
    ↓
Laravel procesa:
CartController::store()
    ↓
Validación y lógica de negocio
    ↓
Si tiene éxito:
  return back()->with('success', 'Agregado')
    ↓
Inertia devuelve JSON con:
  - Nueva versión de la página actual
  - Props actualizados
  - Flash messages
    ↓
Inertia.js actualiza la página reactivamente
    ↓
Se ejecuta callback onSuccess()
```

#### Shared Data (Props Globales)

En `app/Http/Middleware/HandleInertiaRequests.php`:

```php
public function share(Request $request): array
{
    return [
        // Disponible en TODAS las páginas
        'auth' => [
            'user' => $request->user(),
        ],
        'flash' => [
            'success' => $request->session()->get('success'),
            'error' => $request->session()->get('error'),
        ],
    ];
}
```

Estos datos se inyectan automáticamente en **cada respuesta de Inertia**, permitiendo acceso global desde Vue:

```vue
<script setup>
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>
```

#### Asset Versioning

Inertia detecta cambios en los assets compilados:

```php
// En HandleInertiaRequests.php
public function version(Request $request): ?string
{
    return parent::version($request);
    // Por defecto: hash del archivo mix-manifest.json o vite-manifest.json
}
```

Si la versión cambia (ej: después de un deploy):

```
Inertia.js recibe respuesta con nueva version
    ↓
Detecta que version !== currentVersion
    ↓
Fuerza un hard reload de la página
    ↓
Usuario obtiene los nuevos assets automáticamente
```

---

## 💻 Stack Tecnológico

### Backend

| Tecnología            | Versión | Propósito                     |
| --------------------- | ------- | ----------------------------- |
| **PHP**               | 8.2+    | Lenguaje de programación      |
| **Laravel**           | 12.x    | Framework web                 |
| **Inertia.js**        | 2.0+    | Adaptador SPA sin API         |
| **Laravel Fortify**   | 1.30+   | Autenticación backend         |
| **Spatie Permission** | 6.21+   | Roles y permisos              |
| **Maatwebsite Excel** | 3.1+    | Importación/exportación Excel |
| **Pest**              | 4.1+    | Testing framework             |

### Frontend

| Tecnología       | Versión | Propósito                     |
| ---------------- | ------- | ----------------------------- |
| **Vue.js**       | 3.5+    | Framework JavaScript reactivo |
| **TypeScript**   | 5.2+    | Tipado estático               |
| **Vite**         | 7.0+    | Build tool y dev server       |
| **Tailwind CSS** | 4.1+    | Framework CSS utility-first   |
| **Lucide Vue**   | 0.468+  | Librería de iconos            |
| **Reka UI**      | 2.6+    | Componentes UI accesibles     |
| **Date-fns**     | 4.1+    | Manipulación de fechas        |
| **VueUse**       | 12.8+   | Utilidades composables        |

### Base de Datos

- **SQLite** (desarrollo)
- **MySQL** (producción recomendada)

---

## 📂 Estructura del Proyecto

```
MIS Library/
├── app/
│   ├── Actions/              # Lógica de negocio reutilizable (ej. Fortify: CreateNewUser, ResetUserPassword)
│   ├── Console/              # Comandos personalizados de Artisan (ej. tareas programadas)
│   ├── Http/
│   │   ├── Controllers/      # Controladores que manejan las peticiones HTTP
│   │   │   ├── Admin/        # Controladores protegidos para gestión administrativa (Libros, Usuarios, Préstamos)
│   │   │   ├── Auth/         # Controladores de autenticación (Login, Registro, Verificación)
│   │   │   └── Settings/     # Controladores para configuración de perfil de usuario
│   │   └── Middleware/       # Filtros de peticiones HTTP (ej. HandleInertiaRequests, EnsureUserIsActive)
│   ├── Imports/              # Clases para importar datos desde Excel (usando Maatwebsite)
│   ├── Models/               # Modelos Eloquent que representan tablas de la BD (User, Book, Loan)
│   └── Providers/            # Service Providers para registrar servicios (AppServiceProvider, FortifyServiceProvider)
│
├── database/
│   ├── factories/            # Definiciones para generar datos de prueba (faker)
│   ├── migrations/           # Archivos de control de versiones de esquema de base de datos
│   └── seeders/              # Scripts para poblar la base de datos con datos iniciales
│
├── resources/
│   ├── js/
│   │   ├── actions/          # Funciones auxiliares o lógica de negocio frontend
│   │   ├── components/       # Componentes Vue reutilizables (Botones, Modales, Tarjetas)
│   │   ├── composables/      # Hooks personalizados de Vue (lógica de estado reutilizable)
│   │   ├── layouts/          # Plantillas de diseño (AppLayout, GuestLayout)
│   │   ├── pages/            # Vistas principales de Inertia (coinciden con las rutas)
│   │   │   ├── admin/        # Vistas del panel de administración
│   │   │   ├── auth/         # Vistas de login, registro, recuperación de contraseña
│   │   │   ├── Books/        # Vistas del catálogo público
│   │   │   ├── Cart/         # Vista del carrito de préstamos
│   │   │   ├── legal/        # Términos y condiciones, política de privacidad
│   │   │   ├── Loans/        # Vista de historial de préstamos del usuario
│   │   │   ├── Reservations/ # Vista de reservas del usuario
│   │   │   ├── settings/     # Vistas de configuración de cuenta
│   │   │   └── user/         # Dashboard principal del usuario
│   │   ├── types/            # Definiciones de tipos TypeScript para props y modelos
│   │   └── app.ts            # Punto de entrada de la aplicación Vue (configuración de Inertia)
│   └── css/
│       └── app.css           # Estilos globales y configuración de Tailwind CSS
│
├── routes/
│   ├── web.php              # Definición de rutas principales de la aplicación
│   ├── admin.php            # Rutas específicas del panel de administración
│   └── settings.php         # Rutas para la configuración de usuario
│
├── public/
│   ├── images/              # Assets estáticos públicos (logos, iconos)
│   └── storage/             # Enlace simbólico a storage/app/public para acceso web
│
├── storage/
│   └── app/
│       └── public/          # Almacenamiento de archivos subidos (portadas de libros, PDFs)
│           ├── books/
│           │   ├── covers/  # Portadas de libros (JPG, PNG, WEBP)
│           │   └── pdfs/    # Archivos PDF de libros digitales
│           └── temp/         # Archivos temporales (importaciones)
│
├── tests/                   # Pruebas automatizadas (Unitarias y de Características con Pest)
├── .env.example             # Plantilla de variables de entorno
├── composer.json            # Dependencias y scripts de PHP
├── package.json             # Dependencias y scripts de Node.js
└── vite.config.ts           # Configuración de compilación de assets con Vite
```

---

## 🔧 Backend (Laravel)

### Modelos Principales

#### 1. **User** (app/Models/User.php)

El modelo `User` es el núcleo del sistema de autenticación y autorización.

**Campos principales:**

| Campo                   | Tipo      | Descripción                                  |
| ----------------------- | --------- | -------------------------------------------- |
| `name`                  | string    | Nombre del usuario                           |
| `last_name`             | string    | Apellido del usuario                         |
| `email`                 | string    | Email principal (único)                      |
| `password`              | string    | Contraseña encriptada (bcrypt)               |
| `user_type`             | enum      | student, teacher, external, staff, admin     |
| `institutional_id`      | string    | ID institucional (matrícula)                 |
| `institutional_email`   | string    | Email institucional (@institucion.edu)       |
| `microsoft_id`          | string    | ID de Microsoft (para SSO)                   |
| `is_active`             | boolean   | Usuario aprobado por admin (default: false)  |
| `max_concurrent_loans`  | integer   | Límite de préstamos simultáneos (default: 3) |
| `can_download`          | boolean   | Permiso para descargar PDFs (default: true)  |
| `downloads_today`       | integer   | Contador de descargas del día                |
| `last_download_reset`   | date      | Última vez que se reseteó el contador        |
| `membership_expires_at` | timestamp | Fecha de expiración de membresía (nullable)  |
| `email_verified_at`     | timestamp | Fecha de verificación de email               |
| `two_factor_secret`     | text      | Secreto para 2FA (encriptado)                |
| `two_factor_enabled`    | boolean   | 2FA activado                                 |

**Relaciones:**

```php
// Préstamos del usuario
public function loans(): HasMany
{
    return $this->hasMany(BookLoan::class);
}

// Préstamos activos
public function activeLoans(): HasMany
{
    return $this->loans()->where('status', 'active');
}

// Reservas del usuario
public function reservations(): HasMany
{
    return $this->hasMany(BookReservation::class);
}

// Descargas realizadas
public function downloads(): HasMany
{
    return $this->hasMany(UserDownload::class);
}

// Roles asignados (via Spatie Permission)
public function roles(): BelongsToMany
{
    return $this->belongsToMany(Role::class, 'model_has_roles');
}
```

**Métodos importantes:**

```php
/**
 * Verifica si el usuario puede solicitar más préstamos
 */
public function canBorrowMoreBooks(): bool
{
    $activeLoans = $this->activeLoans()->count();
    return $activeLoans < $this->max_concurrent_loans;
}

/**
 * Verifica si alcanzó el límite diario de descargas
 */
public function hasReachedDownloadLimit(): bool
{
    // Resetear contador si es un nuevo día
    if ($this->last_download_reset?->isToday() === false) {
        $this->update([
            'downloads_today' => 0,
            'last_download_reset' => now(),
        ]);
    }

    return $this->downloads_today >= 5; // Límite: 5 descargas diarias
}

/**
 * Verifica si la membresía ha expirado
 */
public function hasMembershipExpired(): bool
{
    return $this->membership_expires_at
        && $this->membership_expires_at->isPast();
}

/**
 * Incrementa contador de descargas
 */
public function incrementDownloadCount(): void
{
    $this->increment('downloads_today');
}

/**
 * Obtiene nombre completo del usuario
 */
public function getFullNameAttribute(): string
{
    return "{$this->name} {$this->last_name}";
}
```

**Scopes útiles:**

```php
// Solo usuarios activos
public function scopeActive($query)
{
    return $query->where('is_active', true);
}

// Solo usuarios inactivos (pendientes de aprobación)
public function scopeInactive($query)
{
    return $query->where('is_active', false);
}

// Filtrar por tipo de usuario
public function scopeOfType($query, string $type)
{
    return $query->where('user_type', $type);
}
```

**Ejemplo de uso:**

```php
// Crear usuario con validaciones
$user = User::create([
    'name' => 'Juan',
    'last_name' => 'Pérez',
    'email' => 'juan@example.com',
    'password' => bcrypt('password'),
    'user_type' => 'student',
    'institutional_id' => '2024001',
    'max_concurrent_loans' => 3,
]);

// Asignar rol
$user->assignRole('user');

// Verificar permisos
if ($user->canBorrowMoreBooks()) {
    // Permitir préstamo
}

// Obtener préstamos activos con libros
$activeLoans = $user->activeLoans()->with('physicalCopy.book')->get();
```

#### 2. **Book** (app/Models/Book.php)

El modelo `Book` representa el catálogo de libros (físicos y/o digitales).

**Campos principales:**

| Campo                       | Tipo    | Descripción                               |
| --------------------------- | ------- | ----------------------------------------- |
| `title`                     | string  | Título del libro                          |
| `isbn`                      | string  | ISBN único (único en BD)                  |
| `publication_year`          | year    | Año de publicación                        |
| `pages`                     | integer | Número de páginas                         |
| `book_type`                 | enum    | **physical**, **digital**, **both**       |
| `cover_image`               | string  | Ruta de la portada (storage/books/covers) |
| `pdf_file`                  | string  | Ruta del PDF (storage/books/pdfs)         |
| `total_physical_copies`     | integer | Total copias físicas disponibles          |
| `available_physical_copies` | integer | Copias actualmente disponibles            |
| `downloadable`              | boolean | Permite descarga del PDF                  |
| `featured`                  | boolean | Destacado en portada                      |
| `is_active`                 | boolean | Visible en catálogo público               |
| `publisher_id`              | bigint  | FK a publishers                           |
| `language_code`             | string  | FK a languages (codigo ISO)               |
| `views_count`               | integer | Contador de vistas                        |
| `downloads_count`           | integer | Contador de descargas                     |
| `description`               | text    | Descripción/sinopsis                      |

**Relaciones:**

```php
// Editorial del libro
public function publisher(): BelongsTo
{
    return $this->belongsTo(Publisher::class);
}

// Idioma del libro
public function language(): BelongsTo
{
    return $this->belongsTo(Language::class, 'language_code', 'code');
}

// Categorías (many-to-many)
public function categories(): BelongsToMany
{
    return $this->belongsToMany(Category::class, 'book_category')
                ->withTimestamps();
}

// Autores, editores, ilustradores, etc.
public function contributors(): HasMany
{
    return $this->hasMany(BookContributor::class);
}

// Solo autores
public function authors(): HasMany
{
    return $this->contributors()->where('role', 'author');
}

// Copias físicas individuales
public function physicalCopies(): HasMany
{
    return $this->hasMany(PhysicalCopy::class);
}

// Copias disponibles para préstamo
public function availablePhysicalCopies(): HasMany
{
    return $this->physicalCopies()->where('status', 'available');
}

// Préstamos (through PhysicalCopy)
public function loans(): HasManyThrough
{
    return $this->hasManyThrough(
        BookLoan::class,
        PhysicalCopy::class,
        'book_id',
        'physical_copy_id'
    );
}

// Reservas activas
public function reservations(): HasMany
{
    return $this->hasMany(BookReservation::class);
}

// Reservas pendientes
public function pendingReservations(): HasMany
{
    return $this->reservations()
                ->whereIn('status', ['pending', 'ready']);
}

// Registro de descargas
public function downloads(): HasMany
{
    return $this->hasMany(UserDownload::class);
}

// Detalles adicionales
public function details(): HasOne
{
    return $this->hasOne(BookDetail::class);
}
```

**Métodos importantes:**

```php
/**
 * Verifica si el libro está disponible para préstamo
 */
public function isAvailableForLoan(): bool
{
    // Debe ser libro físico o ambos
    if ($this->book_type === 'digital') {
        return false;
    }

    // Debe estar activo
    if (!$this->is_active) {
        return false;
    }

    // Debe tener copias disponibles
    return $this->available_physical_copies > 0;
}

/**
 * Verifica si el libro es descargable
 */
public function isDownloadable(): bool
{
    return $this->book_type !== 'physical'
        && $this->downloadable
        && $this->is_active
        && $this->pdf_file;
}

/**
 * Obtiene número de copias disponibles actualizadas
 */
public function getAvailablePhysicalCopies(): int
{
    return $this->availablePhysicalCopies()->count();
}

/**
 * Incrementa contador de vistas
 */
public function incrementViews(): void
{
    $this->increment('views_count');
}

/**
 * Incrementa contador de descargas
 */
public function incrementDownloads(): void
{
    $this->increment('downloads_count');
}

/**
 * Obtiene nombres de autores
 */
public function getAuthorsNamesAttribute(): string
{
    return $this->authors->pluck('name')->join(', ');
}

/**
 * Obtiene URL de portada
 */
public function getCoverUrlAttribute(): ?string
{
    return $this->cover_image
        ? Storage::url($this->cover_image)
        : null;
}
```

**Scopes útiles:**

```php
// Solo libros activos
public function scopeActive($query)
{
    return $query->where('is_active', true);
}

// Solo libros destacados
public function scopeFeatured($query)
{
    return $query->where('featured', true)->where('is_active', true);
}

// Filtrar por tipo de libro
public function scopeOfType($query, string $type)
{
    return $query->where('book_type', $type);
}

// Búsqueda por título, ISBN o autor
public function scopeSearch($query, string $search)
{
    return $query->where(function ($q) use ($search) {
        $q->where('title', 'like', "%{$search}%")
          ->orWhere('isbn', 'like', "%{$search}%")
          ->orWhereHas('contributors', function ($q) use ($search) {
              $q->where('name', 'like', "%{$search}%");
          });
    });
}

// Filtrar por categoría
public function scopeInCategory($query, int $categoryId)
{
    return $query->whereHas('categories', function ($q) use ($categoryId) {
        $q->where('categories.id', $categoryId);
    });
}

// Solo descargables
public function scopeDownloadable($query)
{
    return $query->where('downloadable', true)
                 ->whereIn('book_type', ['digital', 'both'])
                 ->whereNotNull('pdf_file');
}

// Solo con copias disponibles
public function scopeAvailable($query)
{
    return $query->where('available_physical_copies', '>', 0);
}
```

**Ejemplo de uso:**

```php
// Crear un libro completo
$book = Book::create([
    'title' => 'Clean Code',
    'isbn' => '978-0132350884',
    'publication_year' => 2008,
    'pages' => 464,
    'book_type' => 'both', // físico y digital
    'publisher_id' => 1,
    'language_code' => 'en',
    'description' => 'A handbook of agile software craftsmanship',
    'cover_image' => 'books/covers/clean-code.jpg',
    'pdf_file' => 'books/pdfs/clean-code.pdf',
    'total_physical_copies' => 5,
    'available_physical_copies' => 5,
    'downloadable' => true,
    'featured' => true,
    'is_active' => true,
]);

// Agregar autor
$book->contributors()->create([
    'name' => 'Robert C. Martin',
    'role' => 'author',
]);

// Agregar categorías
$book->categories()->attach([1, 5, 8]); // Programming, Software, Clean Code

// Crear copias físicas
for ($i = 1; $i <= 5; $i++) {
    $book->physicalCopies()->create([
        'barcode' => "CLEAN-CODE-{$i}",
        'status' => 'available',
    ]);
}

// Búsquedas complejas
$books = Book::active()
    ->featured()
    ->with(['publisher', 'authors', 'categories'])
    ->search('clean')
    ->paginate(20);

// Filtrar por categoría de programación
$programmingBooks = Book::active()
    ->inCategory(1) // ID categoría Programming
    ->downloadable()
    ->get();

// Verificar disponibilidad
if ($book->isAvailableForLoan()) {
    // Mostrar botón "Agregar al carrito"
} else {
    // Mostrar botón "Reservar"
}
```

#### 3. **BookLoan** (app/Models/BookLoan.php)

Representa un préstamo de libro físico.

**Estados posibles:**

| Estado             | Descripción                                  |
| ------------------ | -------------------------------------------- |
| `pending`          | Solicitud pendiente de aprobación            |
| `active`           | Préstamo activo (usuario tiene el libro)     |
| `returned_pending` | Usuario marcó como devuelto, falta confirmar |
| `returned`         | Devuelto y confirmado                        |
| `overdue`          | Vencido (pasó fecha de devolución)           |
| `cancelled`        | Cancelado por admin o usuario                |

**Campos principales:**

| Campo              | Tipo      | Descripción                      |
| ------------------ | --------- | -------------------------------- |
| `user_id`          | bigint    | FK a users                       |
| `physical_copy_id` | bigint    | FK a physical_copies             |
| `status`           | enum      | Estado del préstamo              |
| `borrowed_at`      | timestamp | Fecha de aprobación del préstamo |
| `due_date`         | date      | Fecha límite de devolución       |
| `returned_at`      | timestamp | Fecha de devolución confirmada   |
| `notes`            | text      | Notas del bibliotecario          |

**Relaciones:**

```php
public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}

public function physicalCopy(): BelongsTo
{
    return $this->belongsTo(PhysicalCopy::class);
}

// Libro asociado (through physical copy)
public function book(): HasOneThrough
{
    return $this->hasOneThrough(
        Book::class,
        PhysicalCopy::class,
        'id',
        'id',
        'physical_copy_id',
        'book_id'
    );
}
```

**Scopes útiles:**

```php
public function scopeActive($query)
{
    return $query->where('status', 'active');
}

public function scopeOverdue($query)
{
    return $query->where('status', 'active')
                 ->where('due_date', '<', now());
}

public function scopePending($query)
{
    return $query->where('status', 'pending');
}
```

#### 4. **BookReservation** (app/Models/BookReservation.php)

Representa una reserva de libro no disponible.

**Estados posibles:**

| Estado      | Descripción                            |
| ----------- | -------------------------------------- |
| `pending`   | Reserva en espera de disponibilidad    |
| `ready`     | Libro disponible, listo para recoger   |
| `picked_up` | Usuario recogió el libro               |
| `cancelled` | Reserva cancelada                      |
| `expired`   | Expiró el tiempo para recoger el libro |

**Campos principales:**

| Campo          | Tipo      | Descripción                     |
| -------------- | --------- | ------------------------------- |
| `user_id`      | bigint    | FK a users                      |
| `book_id`      | bigint    | FK a books                      |
| `status`       | enum      | Estado de la reserva            |
| `reserved_at`  | timestamp | Fecha de creación de la reserva |
| `ready_at`     | timestamp | Fecha cuando estuvo listo       |
| `expires_at`   | timestamp | Fecha de expiración             |
| `picked_up_at` | timestamp | Fecha de retiro                 |

#### 5. **PhysicalCopy** (app/Models/PhysicalCopy.php)

Representa una copia física individual de un libro.

**Estados posibles:**

| Estado        | Descripción                 |
| ------------- | --------------------------- |
| `available`   | Disponible para préstamo    |
| `on_loan`     | En préstamo activo          |
| `reserved`    | Reservada para un usuario   |
| `maintenance` | En mantenimiento/reparación |
| `lost`        | Extraviada o perdida        |

**Campos principales:**

```php
public function book(): BelongsTo
{
    return $this->belongsTo(Book::class);
}

public function loans(): HasMany
{
    return $this->hasMany(BookLoan::class);
}

public function currentLoan(): HasOne
{
    return $this->hasOne(BookLoan::class)
                ->where('status', 'active')
                ->latest();
}
```

#### Otros Modelos

- **Category** (`app/Models/Category.php`): Categorías jerárquicas con parent/children (self-referencing)
- **Publisher** (`app/Models/Publisher.php`): Editoriales
- **Language** (`app/Models/Language.php`): Idiomas (ISO codes)
- **BookContributor** (`app/Models/BookContributor.php`): Autores, editores, ilustradores
- **BookDetail** (`app/Models/BookDetail.php`): Detalles adicionales del libro
- **UserDownload** (`app/Models/UserDownload.php`): Registro de descargas
- **Claim** (`app/Models/Claim.php`): Reclamos y formulario de contacto

### Controladores Principales

#### Públicos

- **`BookController`**: Gestiona la visualización del catálogo público.
    - `index()`: Lista libros con filtros (búsqueda, categoría) y paginación.
    - `show()`: Muestra detalles de un libro específico y sus copias disponibles.
- **`ClaimController`**: Maneja el formulario de contacto y reclamos.
    - `create()`: Muestra el formulario.
    - `store()`: Guarda el reclamo en la base de datos.

#### Autenticados (`auth` + `ensure_active`)

- **`DashboardController`**: Redirige al usuario a su dashboard correspondiente según su rol (Admin o Usuario).
- **`CartController`**: Gestiona el carrito de préstamos temporal.
    - `index()`: Muestra los libros en el carrito.
    - `store()`: Agrega un libro al carrito.
    - `destroy()`: Elimina un libro del carrito.
- **`LoanController`**: Permite al usuario ver su historial de préstamos.
    - `index()`: Lista préstamos activos e históricos del usuario autenticado.
- **`ReservationController`**: Maneja la creación de reservas para libros no disponibles.
    - `store()`: Crea una nueva reserva si el usuario cumple los requisitos.
- **`DownloadController`**: Gestiona la descarga segura de libros digitales.
    - `download()`: Verifica permisos y límites diarios antes de servir el archivo PDF.

#### Administrador (`auth` + `role:admin|librarian`)

- **`Admin\UserController`**: Gestión completa de usuarios.
    - `index()`: Lista usuarios con búsqueda y filtros.
    - `store()`: Crea un nuevo usuario manualmente.
    - `update()`: Edita información de usuario y roles.
    - `destroy()`: Desactiva o elimina un usuario.
- **`Admin\BookController`**: Gestión del inventario de libros.
    - `store()`: Crea un libro con subida de portada y PDF.
    - `update()`: Actualiza metadatos y archivos del libro.
- **`Admin\LoanController`**: Administración de préstamos.
    - `approve()`: Aprueba una solicitud de préstamo pendiente.
    - `return()`: Marca un préstamo como devuelto.
- **`Admin\UserImportController`**: Importación masiva.
    - `store()`: Procesa un archivo Excel para crear múltiples usuarios y generar contraseñas temporales.

### Middlewares Importantes

- **`auth`**: Usuario autenticado
- **`verified`**: Email verificado
- **`ensure_active`**: Usuario activo (aprobado por admin)
- **`role:admin`**: Solo administradores
- **`role:admin|librarian`**: Administradores o bibliotecarios

### ¿Cómo Funcionan los Middlewares?

Los middlewares son capas de procesamiento que se ejecutan **antes** de que la petición llegue al controlador. Forman una "tubería" (pipeline) por la que pasa cada request.

#### Pipeline de Middlewares

```
Request HTTP
    ↓
┌─────────────────────────────────────────┐
│ 1. EncryptCookies                       │
│    - Desencripta cookies                │
└─────────────────────────────────────────┘
    ↓
┌─────────────────────────────────────────┐
│ 2. VerifyCsrfToken                      │
│    - Valida token CSRF                  │
│    - Excepto rutas en $except           │
└─────────────────────────────────────────┘
    ↓
┌─────────────────────────────────────────┐
│ 3. auth (Authenticate)                  │
│    - Verifica sesión activa             │
│    - Si no: redirect('/login')          │
└─────────────────────────────────────────┘
    ↓
┌─────────────────────────────────────────┐
│ 4. verified (EnsureEmailIsVerified)     │
│    - Verifica email_verified_at != null │
│    - Si no: redirect('/verify-email')   │
└─────────────────────────────────────────┘
    ↓
┌─────────────────────────────────────────┐
│ 5. ensure_active (EnsureUserIsActive)   │
│    - Verifica is_active = true          │
│    - Si no: redirect('/approval-pending')│
└─────────────────────────────────────────┘
    ↓
┌─────────────────────────────────────────┐
│ 6. role:admin (RoleMiddleware)          │
│    - Usa Spatie Permission              │
│    - $user->hasRole('admin')            │
│    - Si no: abort(403)                  │
└─────────────────────────────────────────┘
    ↓
Controlador
```

#### Implementación de EnsureUserIsActive

```php
// app/Http/Middleware/EnsureUserIsActive.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next)
    {
        // Obtener usuario autenticado (ya pasó por 'auth')
        $user = $request->user();

        // Si el usuario no está activo
        if ($user && !$user->is_active) {
            // Permitir acceso solo a ciertas rutas
            $allowedRoutes = [
                'approval-pending',
                'profile.show',
                'logout',
            ];

            if (!in_array($request->route()->getName(), $allowedRoutes)) {
                return redirect()->route('approval-pending');
            }
        }

        // Continuar al siguiente middleware o controlador
        return $next($request);
    }
}
```

#### Middleware de Roles (Spatie)

Internamente, Spatie Permission funciona así:

```php
// vendor/spatie/laravel-permission/src/Middlewares/RoleMiddleware.php
public function handle($request, Closure $next, $role, $guard = null)
{
    $user = $request->user($guard);

    // Si no hay usuario autenticado
    if (!$user) {
        throw UnauthorizedException::notLoggedIn();
    }

    // Convertir a array (puede ser 'admin|librarian')
    $roles = is_array($role)
        ? $role
        : explode('|', $role);

    // Verificar si el usuario tiene alguno de los roles
    if (!$user->hasAnyRole($roles)) {
        throw UnauthorizedException::forRoles($roles);
    }

    return $next($request);
}
```

El método `hasAnyRole()` hace una query a la base de datos:

```php
// En el modelo User (trait HasRoles)
public function hasAnyRole($roles): bool
{
    // SELECT * FROM model_has_roles
    // WHERE model_id = ? AND role_id IN (
    //   SELECT id FROM roles WHERE name IN (?, ?)
    // )

    return $this->roles()
        ->whereIn('name', (array) $roles)
        ->exists();
}
```

**Optimización con caché**:

Spatie cachea los roles/permisos del usuario:

```php
// La primera vez hace la query
$user->hasRole('admin'); // Query a DB

// Las siguientes veces usa caché
$user->hasRole('admin'); // Desde cache

// El caché se invalida cuando se asignan/revocan roles
$user->assignRole('admin');
// Internamente ejecuta:
app(PermissionRegistrar::class)->forgetCachedPermissions();
```

### Rutas

#### [web.php](routes/web.php)

- Rutas públicas (landing, términos, privacidad)
- Catálogo de libros público
- Carrito, préstamos, reservas (autenticados)
- Descargas (autenticados)

#### admin.php

- Todas las rutas administrativas con prefijo `/admin`

- Configuración de perfil, contraseña, 2FA

---

## 🌐 APIs y Endpoints Detallados

### Endpoints Públicos

#### GET `/books` - Catálogo

**Query Params**:

```text
?search=clean&category=1&type=both&downloadable=true&page=2
```

**Ejemplo de Implementación**:

```php
// BookController.php
public function index(Request $request)
{
    $books = Book::with(['publisher', 'authors', 'categories'])
        ->active()
        ->when($request->search, fn($q, $search) => $q->search($search))
        ->when($request->category, fn($q, $cat) => $q->inCategory($cat))
        ->when($request->type, fn($q, $type) => $q->ofType($type))
        ->when($request->downloadable, fn($q) => $q->downloadable())
        ->paginate(20)
        ->withQueryString();

    return Inertia::render('Books/Index', [
        'books' => $books,
        'categories' => Category::active()->get(),
        'filters' => $request->only(['search', 'category', 'type']),
    ]);
}
```

### Endpoints Autenticados

#### POST `/cart` - Agregar al Carrito

**Request**:

```json
{
    "book_id": 1
}
```

**Validaciones en Controlador**:

```php
public function store(Request $request)
{
    $request->validate(['book_id' => 'required|exists:books,id']);

    $user = auth()->user();
    $book = Book::findOrFail($request->book_id);

    // Validar límite de préstamos
    if (!$user->canBorrowMoreBooks()) {
        return back()->withErrors([
            'book_id' => 'Alcanzaste el límite de préstamos'
        ]);
    }

    // Validar disponibilidad
    if (!$book->isAvailableForLoan()) {
        return back()->withErrors([
            'book_id' => 'Libro no disponible'
        ]);
    }

    // Agregar al carrito (sesión)
    $cart = session()->get('cart', []);
    $cart[] = $book->id;
    session()->put('cart', array_unique($cart));

    return back()->with('success', 'Libro agregado');
}
```

#### GET `/downloads/{book}` - Descargar PDF

**Validaciones y Lógica**:

```php
public function download(Book $book)
{
    $user = auth()->user();

    // 1. Verificar permiso
    abort_if(!$user->can_download, 403, 'Sin permiso para descargar');

    // 2. Verificar límite diario
    abort_if(
        $user->hasReachedDownloadLimit(),
        403,
        'Límite diario alcanzado (5/5)'
    );

    // 3. Verificar que el libro sea descargable
    abort_if(
        !$book->isDownloadable(),
        404,
        'Libro no disponible para descarga'
    );

    // 4. Registrar descarga
    UserDownload::create([
        'user_id' => $user->id,
        'book_id' => $book->id,
    ]);

    // 5. Actualizar contadores
    $user->incrementDownloadCount();
    $book->incrementDownloads();

    // 6. Servir archivo
    return Storage::download($book->pdf_file, "{$book->title}.pdf");
}
```

### Endpoints Administrativos

#### POST `/admin/loans/{id}/approve` - Aprobar Préstamo

```php
public function approve(BookLoan $loan, Request $request)
{
    $request->validate([
        'due_date' => 'nullable|date|after:today',
    ]);

    // Validar estado
    abort_if(
        $loan->status !== 'pending',
        422,
        'Solo se pueden aprobar préstamos pendientes'
    );

    // Aprobar
    $loan->update([
        'status' => 'active',
        'borrowed_at' => now(),
        'due_date' => $request->due_date ?? now()->addDays(14),
    ]);

    // Actualizar estado de copia física
    $loan->physicalCopy->update(['status' => 'on_loan']);

    // Notificar usuario
    $loan->user->notify(new LoanApprovedNotification($loan));

    return back()->with('success', 'Préstamo aprobado');
}
```

#### POST `/admin/users/import` - Importación Masiva

**Formato Excel Esperado**:

| name | last_name | email    | user_type | institutional_id |
| ---- | --------- | -------- | --------- | ---------------- |
| Juan | Pérez     | juan@... | student   | 2024001          |

**Implementación**:

```php
public function store(Request $request)
{
    $request->validate([
        'file' => 'required|file|mimes:xlsx,xls,csv',
    ]);

    $import = new UsersImport();
    Excel::import($import, $request->file('file'));

    return back()->with([
        'success' => "{$import->getRowCount()} usuarios importados",
        'passwords' => $import->getTemporaryPasswords(),
    ]);
}
```

**UsersImport Class**:

```php
class UsersImport implements ToModel, WithHeadingRow
{
    private $passwords = [];

    public function model(array $row)
    {
        $password = Str::random(12);

        $user = User::create([
            'name' => $row['name'],
            'last_name' => $row['last_name'],
            'email' => $row['email'],
            'password' => bcrypt($password),
            'user_type' => $row['user_type'],
            'institutional_id' => $row['institutional_id'],
            'is_active' => true,
        ]);

        $user->assignRole('user');

        $this->passwords[] = [
            'email' => $user->email,
            'password' => $password,
        ];

        return $user;
    }

    public function getTemporaryPasswords()
    {
        return $this->passwords;
    }
}
```

---

## 🎨 Frontend (Vue + TypeScript)

### Estructura de Componentes

#### Layouts

- **`AppLayout.vue`**: Layout principal con sidebar y navegación
- **`GuestLayout.vue`**: Layout para usuarios no autenticados
- **`SettingsLayout.vue`**: Layout para páginas de configuración

#### Componentes Reutilizables

**UI Base** (en `components/ui/`):

- `Button`, `Input`, `Select`, `Textarea`
- `Card`, `Badge`, `Avatar`
- `Dialog`, `DropdownMenu`, `Tabs`
- `Table`, `Skeleton`, `Pagination`

**Componentes de Negocio**:

- **`AppSidebar.vue`**: Barra lateral de navegación responsiva. Contiene el menú principal y se adapta a móvil/escritorio.
- **`AppLogoPng.vue`**: Componente para mostrar el logo de la aplicación. Acepta props para ajustar tamaño y variante (claro/oscuro).
- **`BookCard.vue`**: Tarjeta de presentación de un libro. Muestra portada, título, autor, estado (disponible/agotado) y botón de acción (añadir al carrito/reservar).
- **`CategoryTree.vue`**: Componente recursivo para mostrar categorías y subcategorías en formato de árbol o lista anidada.
- **`LandingHeader.vue` / `LandingFooter.vue`**: Componentes de navegación y pie de página específicos para la página de bienvenida pública.

#### Páginas Principales

**Públicas**:

- `Welcome.vue`: Landing page
- `Books/Index.vue`: Catálogo de libros
- `Books/Show.vue`: Detalle de libro
- `legal/*`: Páginas legales

**Autenticadas**:

- `user/Dashboard.vue`: Dashboard del usuario
- `Cart/Index.vue`: Carrito de préstamos
- `Loans/Index.vue`: Mis préstamos
- `Reservations/Index.vue`: Mis reservas

**Administrador**:

- `admin/Dashboard.vue`: Dashboard administrativo
- `admin/users/Index.vue`: Gestión de usuarios
- `admin/books/Index.vue`: Gestión de libros
- `admin/categories/Index.vue`: Gestión de categorías
- `admin/loans/Index.vue`: Gestión de préstamos
- `admin/reservations/Index.vue`: Gestión de reservas

### Composables

Los composables son funciones reutilizables que encapsulan lógica reactiva using Vue's Composition API.

#### [useCart.ts](resources/js/composables/useCart.ts)

Gestiona el carrito de préstamos con persistencia en `localStorage` y sincronización con el servidor.

**¿Cómo funciona el sistema de carrito?**

El carrito tiene una arquitectura híbrida: **frontend (localStorage) + backend (sesión)**.

##### Arquitectura del Carrito

```
┌──────────────────────────────────────────────────────┐
│                     FRONTEND                         │
│  ┌────────────────────────────────────────────┐      │
│  │ localStorage                               │      │
│  │ Key: "cart"                                │      │
│  │ Value: [{id:1, title:"...", ...}, {...}]  │      │
│  └────────────────────────────────────────────┘      │
│              ↕ (sincronización)                      │
│  ┌────────────────────────────────────────────┐      │
│  │ Vue Reactive State (ref)                   │      │
│  │ cart.value = [...]                         │      │
│  └────────────────────────────────────────────┘      │
└──────────────────────────────────────────────────────┘
                     ↕ (HTTP)
┌──────────────────────────────────────────────────────┐
│                     BACKEND                          │
│  ┌────────────────────────────────────────────┐      │
│  │ PHP Session                                │      │
│  │ $_SESSION['cart'] = [1, 5, 8]              │      │
│  │ (solo IDs)                                 │      │
│  └────────────────────────────────────────────┘      │
│              ↓ (al hacer checkout)                   │
│  ┌────────────────────────────────────────────┐      │
│  │ Base de Datos                              │      │
│  │ Tabla: book_loans                          │      │
│  │ (préstamos persistentes)                   │      │
│  └────────────────────────────────────────────┘      │
└──────────────────────────────────────────────────────┘
```

##### ¿Por qué localStorage + sesión?

**localStorage**:

- ✅ Persiste entre sesiones del navegador
- ✅ No requiere peticiones al servidor para leer
- ✅ Respuesta instantánea al usuario
- ❌ No es compartido entre dispositivos
- ❌ Puede desincronizarse

**Sesión del servidor**:

- ✅ Source of truth oficial
- ✅ Validaciones de negocio (límites, disponibilidad)
- ✅ Seguro (no puede ser manipulado por el usuario)
- ❌ Requiere servidor corriendo
- ❌ Cada operación necesita HTTP request

##### Flujo de Sincronización

**1. Agregar al carrito**:

```typescript
const addToCart = async (book: CartItem) => {
    // 1. Actualización optimista (UI instantánea)
    cart.value.push(book);
    saveCart(); // localStorage.setItem('cart', ...)

    // 2. Sincronizar con servidor
    await router.post(
        '/cart',
        { book_id: book.id },
        {
            preserveScroll: true,
            onError: (errors) => {
                // 3. Si falla, revertir cambio optimista
                removeFromCart(book.id);
            },
        },
    );
};
```

En el backend:

```php
// CartController::store()
public function store(Request $request)
{
    $request->validate(['book_id' => 'required|exists:books,id']);

    $user = auth()->user();
    $book = Book::findOrFail($request->book_id);

    // VALIDACIONES DE NEGOCIO
    if (!$user->canBorrowMoreBooks()) {
        return back()->withErrors([
            'book_id' => 'Alcanzaste el límite de préstamos'
        ]);
    }

    if (!$book->isAvailableForLoan()) {
        return back()->withErrors([
            'book_id' => 'Libro no disponible'
        ]);
    }

    // Agregar a sesión (solo el ID)
    $cart = session()->get('cart', []);
    $cart[] = $book->id;
    session()->put('cart', array_unique($cart));

    return back()->with('success', 'Libro agregado');
}
```

**2. Checkout (convertir carrito a préstamos)**:

```php
// CartController::checkout()
public function checkout()
{
    $user = auth()->user();
    $bookIds = session()->get('cart', []);

    if (empty($bookIds)) {
        return back()->withErrors(['cart' => 'El carrito está vacío']);
    }

    DB::transaction(function () use ($user, $bookIds) {
        foreach ($bookIds as $bookId) {
            $book = Book::find($bookId);

            // Verificar disponibilidad nuevamente
            if (!$book || !$book->isAvailableForLoan()) {
                continue;
            }

            // Obtener una copia física disponible
            $copy = $book->availablePhysicalCopies()->first();

            if (!$copy) {
                continue;
            }

            // Crear préstamo pendiente
            BookLoan::create([
                'user_id' => $user->id,
                'physical_copy_id' => $copy->id,
                'status' => 'pending',
            ]);

            // Marcar copia como reservada temporalmente
            $copy->update(['status' => 'reserved']);

            // Decrementar contador disponible
            $book->decrement('available_physical_copies');
        }
    });

    // Limpiar carrito
    session()->forget('cart');

    return redirect()->route('loans.index')
        ->with('success', 'Solicitud de préstamos enviada');
}
```

**Interfaz completa**:

```typescript
export interface CartItem {
    id: number;
    title: string;
    cover_url: string;
    authors_names: string;
}

export function useCart() {
    const cart = ref<CartItem[]>([]);
    const isLoading = ref(false);

    // Cargar carrito desde localStorage al iniciar
    onMounted(() => {
        loadCart();
    });

    // Cargar desde localStorage
    const loadCart = () => {
        const stored = localStorage.getItem('cart');
        if (stored) {
            cart.value = JSON.parse(stored);
        }
    };

    // Guardar en localStorage
    const saveCart = () => {
        localStorage.setItem('cart', JSON.stringify(cart.value));
    };

    // Agregar libro
    const addToCart = async (book: CartItem) => {
        // Evitar duplicados
        if (cart.value.some((item) => item.id === book.id)) {
            return { success: false, message: 'Libro ya está en el carrito' };
        }

        cart.value.push(book);
        saveCart();

        // Sincronizar con servidor via Inertia
        await router.post(
            '/cart',
            { book_id: book.id },
            {
                preserveScroll: true,
                onSuccess: () => {
                    console.log('Libro agregado al servidor');
                },
                onError: (errors) => {
                    // Revertir si falla
                    removeFromCart(book.id);
                },
            },
        );

        return { success: true, message: 'Libro agregado al carrito' };
    };

    // Remover libro
    const removeFromCart = (bookId: number) => {
        cart.value = cart.value.filter((item) => item.id !== bookId);
        saveCart();

        // Sincronizar con servidor
        router.delete(`/cart/${bookId}`, {
            preserveScroll: true,
        });
    };

    // Limpiar carrito
    const clearCart = () => {
        cart.value = [];
        localStorage.removeItem('cart');
    };

    // Checkout (crear préstamos)
    const checkout = async () => {
        isLoading.value = true;

        await router.post(
            '/cart/checkout',
            {},
            {
                onSuccess: () => {
                    clearCart();
                },
                onFinish: () => {
                    isLoading.value = false;
                },
            },
        );
    };

    return {
        cart: computed(() => cart.value),
        cartCount: computed(() => cart.value.length),
        isLoading: computed(() => isLoading.value),
        addToCart,
        removeFromCart,
        clearCart,
        checkout,
    };
}
```

**Ejemplo de uso en componente**:

```vue
<script setup lang="ts">
import { useCart } from '@/composables/useCart';

const { cart, cartCount, addToCart, removeFromCart, checkout } = useCart();

const handleAddToCart = async (book) => {
    const result = await addToCart(book);
    if (result.success) {
        toast.success(result.message);
    }
};
</script>

<template>
    <div>
        <Badge>{{ cartCount }}</Badge>
        <Button @click="checkout" :disabled="cartCount === 0">
            Procesar Préstamo
        </Button>
    </div>
</template>
```

#### [useAppearance.ts](resources/js/composables/useAppearance.ts)

Gestiona temas (claro/oscuro) y preferencias de apariencia con persistencia.

**Implementación**:

```typescript
export function useAppearance() {
    const theme = ref<'light' | 'dark' | 'system'>('system');
    const effectiveTheme = ref<'light' | 'dark'>('light');

    // Cargar preferencia guardada
    onMounted(() => {
        const stored = localStorage.getItem('theme');
        if (stored) {
            theme.value = stored as 'light' | 'dark' | 'system';
        }
        applyTheme();

        // Escuchar cambios del sistema
        if (window.matchMedia) {
            window
                .matchMedia('(prefers-color-scheme: dark)')
                .addEventListener('change', applyTheme);
        }
    });

    // Aplicar tema al DOM
    const applyTheme = () => {
        let resolvedTheme = theme.value;

        if (theme.value === 'system') {
            resolvedTheme = window.matchMedia('(prefers-color-scheme: dark)')
                .matches
                ? 'dark'
                : 'light';
        }

        effectiveTheme.value = resolvedTheme as 'light' | 'dark';

        // Actualizar clase en <html>
        if (resolvedTheme === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    };

    // Cambiar tema
    const setTheme = (newTheme: 'light' | 'dark' | 'system') => {
        theme.value = newTheme;
        localStorage.setItem('theme', newTheme);
        applyTheme();
    };

    // Toggle light/dark
    const toggleTheme = () => {
        setTheme(effectiveTheme.value === 'dark' ? 'light' : 'dark');
    };

    return {
        theme: computed(() => theme.value),
        effectiveTheme: computed(() => effectiveTheme.value),
        isDark: computed(() => effectiveTheme.value === 'dark'),
        setTheme,
        toggleTheme,
    };
}
```

**Ejemplo de uso**:

```vue
<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import { Moon, Sun } from 'lucide-vue-next';

const { isDark, toggleTheme } = useAppearance();
</script>

<template>
    <Button @click="toggleTheme" variant="ghost" size="icon">
        <Sun v-if="isDark" class="h-5 w-5" />
        <Moon v-else class="h-5 w-5" />
    </Button>
</template>
```

#### [useLoanPolling.ts](resources/js/composables/useLoanPolling.ts)

Polling para actualizar estado de préstamos en tiempo real.

**Implementación**:

```typescript
export function useLoanPolling(intervalMs: number = 30000) {
    const loans = ref([]);
    const isPolling = ref(false);
    let intervalId: number | null = null;

    // Iniciar polling
    const startPolling = () => {
        if (isPolling.value) return;

        isPolling.value = true;
        fetchLoans();

        intervalId = setInterval(() => {
            fetchLoans();
        }, intervalMs);
    };

    // Detener polling
    const stopPolling = () => {
        if (intervalId) {
            clearInterval(intervalId);
            intervalId = null;
        }
        isPolling.value = false;
    };

    // Obtener préstamos
    const fetchLoans = async () => {
        try {
            const response = await axios.get('/api/loans');
            loans.value = response.data;
        } catch (error) {
            console.error('Error fetching loans:', error);
        }
    };

    // Limpiar al desmontar
    onUnmounted(() => {
        stopPolling();
    });

    return {
        loans: computed(() => loans.value),
        isPolling: computed(() => isPolling.value),
        startPolling,
        stopPolling,
    };
}
```

**Ejemplo de uso**:

```vue
<script setup lang="ts">
import { useLoanPolling } from '@/composables/useLoanPolling';

const { loans, startPolling, stopPolling } = useLoanPolling(30000); // 30 segundos

onMounted(() => {
    startPolling();
});
</script>

<template>
    <div v-for="loan in loans" :key="loan.id">
        <LoanCard :loan="loan" />
    </div>
</template>
```

#### [useTwoFactorAuth.ts](resources/js/composables/useTwoFactorAuth.ts)

Gestiona autenticación de dos factores (2FA) con generación de QR y verificación.

**Implementación**:

```typescript
export function useTwoFactorAuth() {
    const qrCode = ref<string | null>(null);
    const recoveryCodes = ref<string[]>([]);
    const isEnabled = ref(false);
    const isEnabling = ref(false);

    // Habilitar 2FA
    const enable2FA = async () => {
        isEnabling.value = true;

        try {
            const response = await router.post(
                '/user/two-factor-authentication',
                {},
                {
                    preserveScroll: true,
                    onSuccess: async () => {
                        // Obtener QR code
                        const qrResponse = await axios.get(
                            '/user/two-factor-qr-code',
                        );
                        qrCode.value = qrResponse.data.svg;

                        // Obtener recovery codes
                        const codesResponse = await axios.get(
                            '/user/two-factor-recovery-codes',
                        );
                        recoveryCodes.value = codesResponse.data;

                        isEnabled.value = true;
                    },
                },
            );
        } finally {
            isEnabling.value = false;
        }
    };

    // Deshabilitar 2FA
    const disable2FA = async () => {
        await router.delete('/user/two-factor-authentication', {
            preserveScroll: true,
            onSuccess: () => {
                isEnabled.value = false;
                qrCode.value = null;
                recoveryCodes.value = [];
            },
        });
    };

    // Confirmar 2FA con código
    const confirm2FA = async (code: string) => {
        return await router.post(
            '/user/confirmed-two-factor-authentication',
            {
                code,
            },
            {
                preserveScroll: true,
            },
        );
    };

    // Regenerar recovery codes
    const regenerateRecoveryCodes = async () => {
        const response = await axios.post('/user/two-factor-recovery-codes');
        recoveryCodes.value = response.data;
    };

    return {
        qrCode: computed(() => qrCode.value),
        recoveryCodes: computed(() => recoveryCodes.value),
        isEnabled: computed(() => isEnabled.value),
        isEnabling: computed(() => isEnabling.value),
        enable2FA,
        disable2FA,
        confirm2FA,
        regenerateRecoveryCodes,
    };
}
```

**Ejemplo de uso**:

```vue
<script setup lang="ts">
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';

const { qrCode, recoveryCodes, isEnabled, enable2FA, confirm2FA } =
    useTwoFactorAuth();

const code = ref('');

const handleConfirm = async () => {
    await confirm2FA(code.value);
};
</script>

<template>
    <div v-if="!isEnabled">
        <Button @click="enable2FA">Habilitar 2FA</Button>
    </div>

    <div v-else>
        <div v-html="qrCode"></div>
        <Input v-model="code" placeholder="Código de 6 dígitos" />
        <Button @click="handleConfirm">Confirmar</Button>
    </div>
</template>
```

### TypeScript Types

Definidos en `resources/js/types/`:

- **`index.d.ts`**: Types principales (User, Book, Loan, etc.)
- **`inertia.d.ts`**: Props compartidos de Inertia
- **Global types**: Extensiones de Window, etc.

---

## 💾 Base de Datos

### Diagrama ER Simplificado

```mermaid
erDiagram
    USERS ||--o{ BOOK_LOANS : has
    USERS ||--o{ BOOK_RESERVATIONS : has
    USERS ||--o{ USER_DOWNLOADS : has
    USERS }o--o{ ROLES : has

    BOOKS ||--o{ PHYSICAL_COPIES : has
    BOOKS ||--|| PUBLISHERS : "belongs to"
    BOOKS ||--|| LANGUAGES : "belongs to"
    BOOKS ||--o{ BOOK_CONTRIBUTORS : has
    BOOKS ||--o{ BOOK_DETAILS : has
    BOOKS }o--o{ CATEGORIES : "belongs to"
    BOOKS ||--o{ BOOK_RESERVATIONS : has
    BOOKS ||--o{ USER_DOWNLOADS : has

    PHYSICAL_COPIES ||--o{ BOOK_LOANS : has

    CATEGORIES ||--o{ CATEGORIES : "parent/child"
```

### Tablas Principales

#### users

- **Campos clave**: name, email, user_type, is_active, max_concurrent_loans, can_download
- **Relaciones**: roles (many-to-many), loans, reservations, downloads

#### books

- **Campos clave**: title, isbn, book_type, downloadable, featured
- **Relaciones**: publisher, language, categories, contributors, physical_copies

#### physical_copies

- **Campos**: book_id, barcode, status (available, on_loan, reserved, maintenance, lost)
- **Relaciones**: book, loans

#### book_loans

- **Campos**: user_id, physical_copy_id, status, borrowed_at, due_date, returned_at
- **Estados**: pending, active, returned_pending, returned, overdue, cancelled

#### book_reservations

- **Campos**: user_id, book_id, status, reserved_at, expires_at
- **Estados**: pending, ready, picked_up, cancelled, expired

#### categories

- **Campos**: name, slug, parent_id, description, icon
- **Relaciones**: parent, children (self-referencing)

### Migraciones Importantes

1. `create_permission_tables.php`: Tablas de Spatie (roles, permissions)
2. `create_users_table.php`: Tabla de usuarios
3. `create_books_table.php`: Tabla de libros
4. `create_physical_copies_table.php`: Copias físicas
5. `create_book_loans_table.php`: Préstamos
6. `create_book_reservations_table.php`: Reservas

---

## 🔐 Autenticación y Autorización

### Sistema de Autenticación

**Laravel Fortify** proporciona:

- Login/Register
- Email verification
- Password reset
- Two-factor authentication (2FA)
- Password confirmation

### Roles y Permisos (Spatie)

#### Roles Principales

| Rol           | Descripción    | Permisos                                      |
| ------------- | -------------- | --------------------------------------------- |
| **admin**     | Administrador  | Acceso total al sistema                       |
| **librarian** | Bibliotecario  | Gestión de libros, préstamos, usuarios        |
| **user**      | Usuario normal | Préstamos, reservas, descargas (según config) |

#### Permisos Granulares

**Usuarios**:

- `view users`, `create users`, `edit users`, `delete users`
- `import users`, `export users`

**Libros**:

- `view books`, `create books`, `edit books`, `delete books`
- `manage categories`, `manage publishers`

**Préstamos**:

- `view loans`, `approve loans`, `manage loans`
- `view reservations`, `manage reservations`

**Sistema**:

- `manage settings`, `view reports`

#### ¿Cómo se Resuelven los Permisos en una Petición?

Cuando un usuario intenta acceder a un recurso protegido, el sistema sigue esta cadena de verificación:

```
Request: DELETE /admin/users/5
    ↓
1. Middleware 'auth'
   ¿Está autenticado?
   → No: redirect('/login')
   → Sí: continuar
    ↓
2. Middleware 'role:admin|librarian'
   ¿Tiene rol admin O librarian?
   → Consulta DB: model_has_roles
   → No: abort(403)
   → Sí: continuar
    ↓
3. Controlador: UserController::destroy()
   ↓
4. Policy o Gate check (opcional)
   $this->authorize('delete', $user)
   ↓
5. UserPolicy::delete()
   public function delete(User $authUser, User $targetUser)
   {
       // No puede eliminarse a sí mismo
       if ($authUser->id === $targetUser->id) {
           return false;
       }

       // Solo admin puede eliminar
       return $authUser->hasRole('admin');
   }
   → false: abort(403)
   → true: ejecutar acción
```

##### Sistema de Policies

Las **Policies** permiten lógica de autorización más compleja:

```php
// app/Policies/BookPolicy.php
class BookPolicy
{
    /**
     * ¿Puede ver el libro?
     */
    public function view(?User $user, Book $book): bool
    {
        // Libros públicos: cualquiera
        if ($book->is_active) {
            return true;
        }

        // Libros inactivos: solo admin/librarian
        return $user && $user->hasAnyRole(['admin', 'librarian']);
    }

    /**
     * ¿Puede editar el libro?
     */
    public function update(User $user, Book $book): bool
    {
        return $user->hasPermissionTo('edit books');
    }

    /**
     * ¿Puede eliminar el libro?
     */
    public function delete(User $user, Book $book): bool
    {
        // No se puede eliminar si tiene préstamos activos
        if ($book->loans()->whereIn('status', ['pending', 'active'])->exists()) {
            return false;
        }

        return $user->hasPermissionTo('delete books');
    }
}
```

Uso en controladores:

```php
public function destroy(Book $book)
{
    // Lanza excepción si falla
    $this->authorize('delete', $book);

    $book->delete();

    return back()->with('success', 'Libro eliminado');
}
```

Uso en Blade/Vue:

```vue
<template>
    <Button v-if="$page.props.auth.can.update_book" @click="edit">
        Editar
    </Button>
</template>
```

##### Compartir Permisos con Inertia

En `HandleInertiaRequests.php`:

```php
public function share(Request $request): array
{
    return [
        'auth' => [
            'user' => $request->user(),
            'can' => $request->user() ? [
                'manage_users' => $request->user()->can('manage users'),
                'manage_books' => $request->user()->can('manage books'),
                'approve_loans' => $request->user()->can('approve loans'),
            ] : [],
        ],
    ];
}
```

### Middleware de Autorización

```php
// Solo administradores
Route::middleware(['auth', 'role:admin'])->group(function () {
    // ...
});

// Admin o bibliotecario
Route::middleware(['auth', 'role:admin|librarian'])->group(function () {
    // ...
});

// Usuario activo (aprobado)
Route::middleware(['auth', 'ensure_active'])->group(function () {
    // ...
});
```

### Flujo de Aprobación de Usuarios

1. Usuario se registra
2. Usuario verifica email
3. **Usuario queda inactivo** (`is_active = false`)
4. Usuario puede:
    - Acceder a `/approval-pending`
    - Editar su perfil
    - **NO puede** acceder a otras páginas protegidas
5. Admin/Bibliotecario **aprueba** al usuario
6. Usuario puede acceder a todas las funcionalidades

---

## 🔄 Flujos de Trabajo Principales

### 1. Flujo de Préstamo de Libro Físico

```mermaid
sequenceDiagram
    participant U as Usuario
    participant C as Carrito
    participant S as Sistema
    participant A as Admin/Bibliotecario

    U->>C: Agregar libro al carrito
    C->>C: Validar límite de préstamos
    U->>C: Hacer checkout
    C->>S: Crear préstamos (status: pending)
    S->>A: Notificación de préstamos pendientes
    A->>S: Aprobar préstamo (status: active)
    S->>U: Notificación de aprobación
    Note over U: Usuario recoge libro
    Note over U: Usa el libro
    U->>S: Marcar como devuelto (status: returned_pending)
    S->>A: Notificación de devolución pendiente
    A->>S: Confirmar devolución (status: returned)
```

### 2. Flujo de Descarga de PDF

```mermaid
sequenceDiagram
    participant U as Usuario
    participant S as Sistema
    participant DB as Base de Datos
    participant FS as File Storage

    U->>S: Solicitar descarga
    S->>DB: Verificar permisos (can_download)
    S->>DB: Verificar límite diario
    alt Límite alcanzado
        S->>U: Error: Límite diario alcanzado
    else Dentro del límite
        S->>DB: Registrar descarga
        S->>DB: Incrementar contador
        S->>FS: Obtener archivo PDF
        FS->>U: Enviar archivo
    end
```

### 3. Flujo de Reserva

```mermaid
sequenceDiagram
    participant U as Usuario
    participant S as Sistema
    participant A as Admin/Bibliotecario

    U->>S: Reservar libro (status: pending)
    S->>S: Verificar disponibilidad
    Note over S: Cuando hay copia disponible
    S->>S: Cambiar estado (status: ready)
    S->>U: Notificación: libro listo
    U->>A: Recoger libro en biblioteca
    A->>S: Marcar como recogido (status: picked_up)
    Note over S: Si no se recoge en plazo
    S->>S: Expirar reserva (status: expired)
```

### 4. Flujo de Gestión de Usuarios (Admin)

```mermaid
flowchart TB
    START([Admin accede a Usuarios])
    START --> LIST[Ver lista de usuarios]
    LIST --> ACTION{Acción?}

    ACTION -->|Crear| CREATE[Crear usuario manualmente]
    CREATE --> TEMP[Generar contraseña temporal]
    TEMP --> NOTIFY1[Notificar usuario]

    ACTION -->|Importar| IMPORT[Importar desde Excel]
    IMPORT --> VALIDATE[Validar datos]
    VALIDATE --> BULK_CREATE[Crear usuarios en lote]
    BULK_CREATE --> NOTIFY2[Ver contraseñas temporales]

    ACTION -->|Editar| EDIT[Editar datos usuario]
    EDIT --> SAVE[Guardar cambios]

    ACTION -->|Activar/Desactivar| TOGGLE[Cambiar is_active]
    TOGGLE --> ACCESS[Usuario gana/pierde acceso]

    ACTION -->|Asignar Roles| ROLES[Asignar/revocar roles]
    ROLES --> PERMS[Actualizar permisos]
```

---

## ⚙️ Configuración y Despliegue

### Configuración Inicial

1. **Clonar repositorio**:

    ```bash
    git clone https://github.com/MrAleexx/OpenLibrary.git
    cd OpenLibrary
    ```

2. **Instalar dependencias**:

    ```bash
    # Automático
    composer run setup

    # Manual
    composer install
    cp .env.example .env
    php artisan key:generate
    npm install
    npm run build
    ```

3. **Configurar base de datos** (`.env`):

    ```env
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=mislibrary
    DB_USERNAME=root
    DB_PASSWORD=
    ```

4. **Ejecutar migraciones**:

    ```bash
    php artisan migrate
    ```

5. **Crear usuario administrador** (opcional):

    ```bash
    php artisan tinker

    $user = User::create([
        'name' => 'Admin',
        'last_name' => 'System',
        'email' => 'admin@example.com',
        'password' => bcrypt('password'),
        'user_type' => 'admin',
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $user->assignRole('admin');
    ```

6. **Crear symlink de storage**:
    ```bash
    php artisan storage:link
    ```

### Desarrollo Local

```bash
# Iniciar servidor de desarrollo (Laravel + Vite + Queue)
composer run dev

# O manualmente
php artisan serve          # Puerto 8000
npm run dev                # Puerto 5173 (proxy)
php artisan queue:listen   # Worker de colas
```

Acceder en: `http://localhost:8000`

### Despliegue en Producción

#### Requisitos del Servidor

- PHP 8.2+
- MySQL 8.0+
- Composer
- Node.js & NPM
- Configuración de servidor web (Apache/Nginx)

#### Pasos de Despliegue

1. **Configurar `.env` de producción**:

    ```env
    APP_ENV=production
    APP_DEBUG=false
    APP_URL=https://tu-dominio.com

    DB_CONNECTION=mysql
    DB_HOST=localhost
    DB_DATABASE=mislibrary_prod
    DB_USERNAME=db_user
    DB_PASSWORD=db_password_segura

    MAIL_MAILER=smtp
    # ... configurar mail
    ```

2. **Compilar assets**:

    ```bash
    npm run build
    ```

3. **Optimizaciones**:

    ```bash
    composer install --optimize-autoloader --no-dev
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    ```

4. **Permisos**:
    ```bash
    chmod -R 775 storage bootstrap/cache
        - export DEPLOYPATH=/home/user/public_html/
        - /bin/cp -R * $DEPLOYPATH
        - cd $DEPLOYPATH
        - php artisan migrate --force
        - php artisan config:cache
        - php artisan route:cache
        - php artisan view:cache
    ```

---

## 📝 Convenciones de Código

### Backend (PHP/Laravel)

#### Nombres de Archivos y Clases

- **Modelos**: PascalCase singular (`User`, `Book`, `BookLoan`)
- **Controladores**: PascalCase con sufijo Controller (`BookController`, `UserController`)
- **Migraciones**: snake_case con fecha (`2025_10_24_create_books_table.php`)

#### Métodos y Variables

- **Métodos**: camelCase (`getActiveLoans()`, `canBorrowBook()`)
- **Variables**: camelCase (`$activeLoans`, `$userName`)
- **Constantes**: UPPER_SNAKE_CASE (`MAX_LOANS`, `DEFAULT_ROLE`)

#### Rutas

- **URLs**: kebab-case (`/admin/book-loans`, `/user/my-reservations`)
- **Nombres de rutas**: dot notation (`books.index`, `admin.users.create`)

#### Ejemplo de Controlador

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $books = Book::with(['publisher', 'language', 'categories'])
            ->when($request->search, fn($query, $search) =>
                $query->search($search)
            )
            ->paginate(20);

        return Inertia::render('admin/books/Index', [
            'books' => $books,
        ]);
    }
}
```

### Frontend (Vue/TypeScript)

#### Nombres de Archivos y Componentes

- **Componentes**: PascalCase (`BookCard.vue`, `UserAvatar.vue`)
- **Páginas**: PascalCase (`Index.vue`, `Show.vue`, `Dashboard.vue`)
- **Composables**: camelCase con prefijo `use` (`useCart.ts`, `useAuth.ts`)
- **Types**: PascalCase (`User`, `Book`, `BookLoan`)

#### Variables y Funciones

- **Variables**: camelCase (`const userName`, `let bookCount`)
- **Funciones**: camelCase (`fetchBooks()`, `handleSubmit()`)
- **Constantes**: UPPER_SNAKE_CASE (`const MAX_ITEMS = 10`)

#### Props y Emits

```typescript
// Props tipadas
interface Props {
    book: Book;
    isActive?: boolean;
}

const props = defineProps<Props>();

// Emits tipados
interface Emits {
    (e: 'update', value: Book): void;
    (e: 'delete', id: number): void;
}

const emit = defineEmits<Emits>();
```

#### Composables Pattern

```typescript
// useCart.ts
export function useCart() {
    const cart = ref<CartItem[]>([]);

    const addToCart = (book: Book) => {
        // ...
    };

    const removeFromCart = (bookId: number) => {
        // ...
    };

    return {
        cart: computed(() => cart.value),
        addToCart,
        removeFromCart,
    };
}
```

### Estilos CSS (Tailwind)

#### Clases de Utilidad

- **Preferir** clases de Tailwind sobre CSS personalizado
- **Agrupar** clases por categoría (layout, spacing, colors, typography)

```vue
<div
    class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm font-medium shadow-sm dark:border-gray-700 dark:bg-gray-800"
></div>
```

#### Variables CSS Personalizadas

Definidas en `resources/css/app.css`:

```css
@layer base {
    :root {
        --color-primary: 99 102 241;
        --color-secondary: 139 92 246;
        --radius: 0.5rem;
    }
}
```

### Git Workflow

#### Commits

Formato: `tipo(scope): descripción`

**Tipos**:

- `feat`: Nueva funcionalidad
- `fix`: Corrección de bug
- `refactor`: Refactorización
- `style`: Cambios de estilo/formato
- `docs`: Documentación
- `test`: Tests
- `chore`: Tareas de mantenimiento

**Ejemplos**:

```
feat(books): add downloadable filter to catalog
fix(cart): sync cart items on page load
refactor(loans): extract loan validation to service
docs(readme): update installation instructions
```

#### Branches

- `main`: Producción
- `develop`: Desarrollo
- `feature/*`: Nuevas funcionalidades
- `fix/*`: Correcciones
- `hotfix/*`: Correcciones urgentes de producción

---

## 🎯 Módulos Funcionales

### Gestión de Libros

**Modelos involucrados**: `Book`, `BookDetail`, `BookContributor`, `Category`, `Publisher`, `Language`

**Funcionalidades**:

- ✅ CRUD completo de libros
- ✅ Categorización jerárquica
- ✅ Autores y contribuyentes múltiples
- ✅ Gestión de copias físicas
- ✅ Carga de imágenes de portada
- ✅ Carga de archivos PDF
- ✅ Marcado como destacado
- ✅ Activación/desactivación

### Gestión de Préstamos

**Modelos involucrados**: `BookLoan`, `PhysicalCopy`, `Book`, `User`

**Flujo**:

1. Usuario agrega libros al carrito
2. Usuario hace checkout → préstamos en estado `pending`
3. Admin/bibliotecario aprueba → estado `active`
4. Usuario marca como devuelto → estado `returned_pending`
5. Admin confirma devolución → estado `returned`

**Control**:

- Límite de préstamos simultáneos por usuario
- Fechas de vencimiento automáticas
- Detección de préstamos vencidos
- Historial completo de préstamos

#### ¿Cómo Funciona el Ciclo de Vida de un Préstamo?

El sistema de préstamos usa una **máquina de estados** para controlar las transiciones válidas.

##### Diagrama de Estados

```mermaid
stateDiagram-v2
    [*] --> pending: checkout()

    pending --> active: approve()
    pending --> cancelled: cancel()

    active --> returned_pending: markAsReturned()
    active --> overdue: due_date passed
    active --> cancelled: cancel()

    overdue --> returned_pending: markAsReturned()

    returned_pending --> returned: confirmReturn()

    returned --> [*]
    cancelled --> [*]

    note right of pending
        Solicitud creada
        awaiting approval
    end note

    note right of active
        Préstamo activo
        usuario tiene el libro
    end note

    note right of overdue
        Vencido
        requires return
    end note

    note right of returned_pending
        User marked as returned
        awaiting confirmation
    end note

    note right of returned
        Estado final
        book available again
    end note
```

##### Transiciones de Estado

**1. Creación (pending)**:

```php
// CartController::checkout()
$loan = BookLoan::create([
    'user_id' => $user->id,
    'physical_copy_id' => $copy->id,
    'status' => 'pending',
    'borrowed_at' => null,
    'due_date' => null,
    'returned_at' => null,
]);

// La copia física se marca como reservada
$copy->update(['status' => 'reserved']);

// Se decrementa el contador del libro
$book->decrement('available_physical_copies');

// Notificar al admin
Notification::send(
    User::role('admin')->get(),
    new NewLoanRequestNotification($loan)
);
```

**2. Aprobación (pending → active)**:

```php
// Admin\LoanController::approve()
public function approve(BookLoan $loan, Request $request)
{
    // Validar que esté en estado correcto
    if ($loan->status !== 'pending') {
        abort(422, 'Solo se pueden aprobar préstamos pendientes');
    }

    // Calcular fecha de vencimiento
    $dueDate = $request->due_date ?? now()->addDays(14);

    // Transición de estado
    DB::transaction(function () use ($loan, $dueDate) {
        $loan->update([
            'status' => 'active',
            'borrowed_at' => now(),
            'due_date' => $dueDate,
        ]);

        // Actualizar estado de la copia física
        $loan->physicalCopy->update(['status' => 'on_loan']);

        // Notificar al usuario
        $loan->user->notify(new LoanApprovedNotification($loan));
    });

    return back()->with('success', 'Préstamo aprobado');
}
```

**3. Marcado como devuelto (active → returned_pending)**:

```php
// LoanController::markAsReturned() (Usuario)
public function markAsReturned(BookLoan $loan)
{
    // Solo el dueño puede marcar como devuelto
    if ($loan->user_id !== auth()->id()) {
        abort(403);
    }

    // Debe estar activo u overdue
    if (!in_array($loan->status, ['active', 'overdue'])) {
        abort(422, 'No se puede marcar como devuelto');
    }

    $loan->update(['status' => 'returned_pending']);

    // Notificar al admin para que confirme
    Notification::send(
        User::role('admin')->get(),
        new LoanReturnPendingNotification($loan)
    );

    return back()->with('success', 'Devolución registrada, pendiente de confirmación');
}
```

**4. Confirmación de devolución (returned_pending → returned)**:

```php
// Admin\LoanController::confirmReturn()
public function confirmReturn(BookLoan $loan)
{
    if ($loan->status !== 'returned_pending') {
        abort(422, 'El préstamo no está pendiente de confirmación');
    }

    DB::transaction(function () use ($loan) {
        // Marcar como devuelto
        $loan->update([
            'status' => 'returned',
            'returned_at' => now(),
        ]);

        // Liberar copia física
        $loan->physicalCopy->update(['status' => 'available']);

        // Incrementar copias disponibles
        $loan->physicalCopy->book->increment('available_physical_copies');

        // Verificar si hay reservas pendientes para este libro
        $nextReservation = BookReservation::where('book_id', $loan->physicalCopy->book_id)
            ->where('status', 'pending')
            ->oldest()
            ->first();

        if ($nextReservation) {
            // Marcar reserva como lista
            $nextReservation->update([
                'status' => 'ready',
                'ready_at' => now(),
                'expires_at' => now()->addDays(3), // 3 días para recoger
            ]);

            // Notificar al usuario
            $nextReservation->user->notify(
                new ReservationReadyNotification($nextReservation)
            );
        }
    });

    return back()->with('success', 'Devolución confirmada');
}
```

##### Detección Automática de Vencidos

Un **comando programado** se ejecuta diariamente:

```php
// app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    $schedule->command('loans:check-overdue')->daily();
}
```

```php
// app/Console/Commands/CheckOverdueLoans.php
class CheckOverdueLoans extends Command
{
    public function handle()
    {
        // Encontrar préstamos activos vencidos
        $overdueLoans = BookLoan::where('status', 'active')
            ->where('due_date', '<', now())
            ->get();

        foreach ($overdueLoans as $loan) {
            // Cambiar estado a overdue
            $loan->update(['status' => 'overdue']);

            // Notificar al usuario
            $loan->user->notify(new LoanOverdueNotification($loan));

            // Opcional: penalización
            // $loan->user->increment('overdue_count');
        }

        $this->info("Procesados {$overdueLoans->count()} préstamos vencidos");
    }
}
```

### Gestión de Reservas

**Modelos involucrados**: `BookReservation`, `Book`, `User`

**Casos de uso**:

- Reservar libro agotado
- Notificación cuando esté disponible
- Tiempo límite para recoger
- Expiración automática

### Sistema de Descargas

**Modelos involucrados**: `UserDownload`, `Book`, `User`

**Características**:

- Límite de 5 descargas diarias por usuario
- Reset automático diario
- Registro de todas las descargas
- Estadísticas por libro

#### ¿Cómo Funciona el Control de Límite de Descargas?

El sistema implementa un **contador diario con auto-reset** para evitar abuso.

##### Estructura de Datos

Tabla `users`:

```sql
CREATE TABLE users (
    -- ...
    downloads_today INT DEFAULT 0,
    last_download_reset DATE NULL,
    can_download BOOLEAN DEFAULT TRUE
);
```

Tabla `user_downloads` (registro histórico):

```sql
CREATE TABLE user_downloads (
    id BIGINT PRIMARY KEY,
    user_id BIGINT,
    book_id BIGINT,
    downloaded_at TIMESTAMP,
    ip_address VARCHAR(45),
    user_agent TEXT
);
```

##### Lógica de Verificación

**Método en el modelo User**:

```php
public function hasReachedDownloadLimit(): bool
{
    // 1. Verificar si es un nuevo día
    if ($this->last_download_reset === null
        || !$this->last_download_reset->isToday()) {

        // Reset automático
        $this->update([
            'downloads_today' => 0,
            'last_download_reset' => now()->toDateString(),
        ]);

        return false;
    }

    // 2. Verificar el límite
    return $this->downloads_today >= 5;
}

public function incrementDownloadCount(): void
{
    $this->increment('downloads_today');
}
```

##### Flujo Completo de Descarga

```php
// DownloadController::download()
public function download(Book $book)
{
    $user = auth()->user();

    // === VALIDACIONES EN CASCADA ===

    // 1. ¿Usuario tiene permiso general?
    if (!$user->can_download) {
        abort(403, 'No tienes permiso para descargar archivos');
    }

    // 2. ¿Alcanzó el límite diario?
    if ($user->hasReachedDownloadLimit()) {
        abort(403, sprintf(
            'Has alcanzado el límite diario de descargas (5/5). Intenta mañana.'
        ));
    }

    // 3. ¿El libro es descargable?
    if (!$book->isDownloadable()) {
        abort(404, 'Este libro no está disponible para descarga');
    }

    // 4. ¿El archivo PDF existe?
    if (!Storage::exists($book->pdf_file)) {
        abort(404, 'Archivo no encontrado en el servidor');
    }

    // === REGISTRO Y CONTADORES ===

    DB::transaction(function () use ($user, $book) {
        // 5. Registrar en historial
        UserDownload::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'downloaded_at' => now(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        // 6. Incrementar contador del usuario
        $user->incrementDownloadCount();

        // 7. Incrementar contador del libro (estadística)
        $book->increment('downloads_count');
    });

    // === SERVIR ARCHIVO ===

    // 8. Generar nombre de archivo amigable
    $filename = Str::slug($book->title) . '.pdf';

    // 9. Enviar archivo al usuario
    return Storage::download($book->pdf_file, $filename, [
        'Content-Type' => 'application/pdf',
    ]);
}
```

##### Reset Automático de Contadores

**Opción 1: Lazy reset** (implementado arriba)

Se verifica y resetea cada vez que el usuario intenta descargar:

```
Usuario intenta descargar
    ↓
hasReachedDownloadLimit() se ejecuta
    ↓
¿last_download_reset != hoy?
    ↓ Sí
Resetear downloads_today = 0
Actualizar last_download_reset = hoy
    ↓
Continuar con la descarga
```

**Opción 2: Comando programado** (más eficiente)

```php
// app/Console/Commands/ResetDownloadCounters.php
class ResetDownloadCounters extends Command
{
    public function handle()
    {
        // Resetear todos los usuarios que no han sido reseteados hoy
        $count = User::whereDate('last_download_reset', '<', now()->toDateString())
            ->update([
                'downloads_today' => 0,
                'last_download_reset' => now()->toDateString(),
            ]);

        $this->info("Reseteados {$count} usuarios");
    }
}
```

Programado en:

```php
// app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    $schedule->command('downloads:reset')->dailyAt('00:00');
}
```

### Gestión de Usuarios

**Modelos involucrados**: `User`, `Role`, `Permission`

**Funcionalidades**:

- CRUD de usuarios
- Importación masiva desde Excel
- Generación de contraseñas temporales
- Gestión de roles y permisos
- Activación/desactivación
- Control de membresías

---

## 📊 Reportes y Estadísticas

### Dashboard Administrativo

**KPIs mostrados**:

- Total de libros activos
- Préstamos activos / vencidos
- Reservas pendientes
- Usuarios activos / inactivos
- Descargas del mes
- Top libros más prestados

### Dashboard de Usuario

**Información mostrada**:

- Préstamos activos (con fechas de vencimiento)
- Reservas pendientes
- Descargas recientes
- Límite de descargas diarias
- Acciones rápidas

---

## 🔍 Testing

### Pest (Backend)

```bash
# Ejecutar todos los tests
composer run test

# Ejecutar tests específicos
php artisan test --filter BookTest

# Con cobertura
php artisan test --coverage
```

---

## 🛠️ Comandos Útiles

### Artisan

```bash
# Limpiar caché
php artisan cache:clear
php artisan config:clear
php artisan view:clear
php artisan route:clear

# Optimizaciones
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Migraciones
php artisan migrate
php artisan migrate:fresh --seed
php artisan migrate:rollback

# Tinker (REPL)
php artisan tinker
```

### Composer Scripts

```bash
composer run setup    # Setup inicial completo
composer run dev      # Desarrollo (Laravel + Vite + Queue)
composer run test     # Ejecutar tests
```

### NPM Scripts

```bash
npm run dev           # Desarrollo (Vite)
npm run build         # Build producción
npm run format        # Formatear código (Prettier)
npm run lint          # Linting (ESLint)
```

---

## 🐛 Debugging

### Laravel Telescope (opcional)

Para debugging más avanzado, puedes instalar Telescope:

```bash
composer require laravel/telescope --dev
php artisan telescope:install
php artisan migrate
```

Acceder en: `http://localhost:8000/telescope`

### Vue DevTools

Instalar extensión del navegador: [Vue DevTools](https://devtools.vuejs.org/)

---

## 📚 Recursos Adicionales

### Documentación Oficial

- [Laravel Documentation](https://laravel.com/docs)
- [Vue.js Documentation](https://vuejs.org/guide)
- [Inertia.js Documentation](https://inertiajs.com/)
- [Tailwind CSS Documentation](https://tailwindcss.com/docs)
- [Spatie Permission](https://spatie.be/docs/laravel-permission)

### Comunidad

- **DeepWiki**: [![Ask DeepWiki](https://deepwiki.com/badge.svg)](https://deepwiki.com/MrAleexx/OpenLibrary)
- **GitHub**: [MrAleexx/OpenLibrary](https://github.com/MrAleexx/OpenLibrary)

---

## 📧 Contacto

**Desarrollado por**: [Matt Innova Solutions](https://www.mattinnovasolution.com/)

Para consultas o soporte, utiliza el sistema de reclamos integrado en la aplicación.
