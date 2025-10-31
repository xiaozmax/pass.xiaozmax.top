# Project Structure & Organization

## Directory Layout

### Core Application Structure
```
application/
├── common/                 # Shared components across modules
│   ├── model/             # Data models (Entry, User, Group, etc.)
│   └── service/           # Business logic services (EncryptionService, etc.)
├── index/                 # Main application module
│   ├── controller/        # Request handlers (Entry, User, Group controllers)
│   ├── view/             # HTML templates organized by controller
│   └── validate/         # Input validation classes
├── http/                 # HTTP middleware and filters
├── extra/                # Extended configuration files
├── config.php            # Main application configuration
├── database.php          # Database connection settings
├── route.php             # URL routing definitions
├── command.php           # CLI command definitions
└── tags.php              # Template tag definitions
```

### Supporting Directories
```
database/
├── migrations/           # Database schema migration files
├── migrate_simple.php    # Simple migration runner
└── README.md            # Database setup instructions

tests/
├── unit/                # Unit tests for individual components
├── integration/         # End-to-end workflow tests
├── minimal_test.php     # Quick functionality verification
├── standalone_test_runner.php  # Independent test runner
└── run_*.php           # Specific feature test runners

public/                  # Web-accessible files
├── index.php           # Application entry point
├── .htaccess           # Apache URL rewriting rules
└── static/             # CSS, JS, images, fonts

runtime/                 # Generated files (writable)
├── cache/              # Application cache files
├── log/                # Application log files
└── temp/               # Temporary files
```

## Naming Conventions

### Files & Classes
- **Controllers**: PascalCase (e.g., `Entry.php`, `UserController.php`)
- **Models**: PascalCase matching table names (e.g., `Entry.php` for `pm_entries`)
- **Services**: PascalCase with "Service" suffix (e.g., `EncryptionService.php`)
- **Views**: lowercase with underscores (e.g., `entry/index.html`, `user/profile.html`)
- **Database Tables**: `pm_` prefix + lowercase with underscores (e.g., `pm_entries`, `pm_users`)

### Methods & Variables
- **Controller Actions**: camelCase (e.g., `index()`, `doLogin()`, `updateProfile()`)
- **Model Methods**: camelCase (e.g., `getEncryptedPassword()`, `validateAccess()`)
- **Variables**: camelCase (e.g., `$userId`, `$encryptedData`)

## Architecture Patterns

### MVC Structure
- **Models**: Handle data logic, database interactions, and business rules
- **Views**: Present data to users, organized by controller/action
- **Controllers**: Process requests, coordinate between models and views

### Service Layer
- **EncryptionService**: Centralized encryption/decryption logic
- **SessionService**: User session management
- **SecurityService**: Security monitoring and alerts
- Services are instantiated in controllers and contain reusable business logic

### Route Organization
Routes are grouped by functionality:
- `auth/*` - Authentication (login, register, logout)
- `user/*` - User profile management
- `entry/*` - Password entry CRUD operations
- `group/*` - Group management and permissions
- `permission/*` - Access control and sharing
- `security/*` - Security alerts and monitoring

## Code Organization Rules

### Controller Structure
1. Authentication/authorization checks first
2. Input validation and sanitization
3. Business logic delegation to services/models
4. Response formatting and view rendering

### Model Responsibilities
- Database schema definition
- Data validation rules
- Relationship definitions
- Business logic specific to the entity

### View Organization
- Templates organized by controller name
- Shared layouts in `layout/` subdirectory
- Partial templates for reusable components
- JavaScript and CSS embedded or linked appropriately

### Configuration Management
- Environment-specific settings in separate files
- Sensitive data (encryption keys, API keys) in `.env` files
- Database configuration isolated in `database.php`
- Extended configurations in `application/extra/`

## Security Considerations

### File Permissions
- `runtime/` directory must be writable by web server
- Configuration files should not be web-accessible
- Sensitive files outside document root when possible

### Data Flow
- All user input validated through controller methods
- Sensitive data encrypted before database storage
- Database queries use parameter binding to prevent SQL injection
- Output escaped to prevent XSS attacks

### Access Control
- User authentication required for all protected routes
- Permission checks in controller actions
- Group-based access control for shared resources
- Session management with appropriate timeouts