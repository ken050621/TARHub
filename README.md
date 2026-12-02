# TARHub

TARHub is a web-based university society management system for TAR UMT. It is intended to improve coordination between student societies and university administration by bringing society activities, members, events, finance, sponsorships, and reports into one platform.

The project is being developed as a pure PHP application using MySQL. The application is organized using the Model-View-Controller (MVC) architecture, with an ORM planned for database access. A PHP framework such as Laravel is not required for this project.

## Repository contents

```text
TARHub/
├── TARHub/                  # Main PHP application
│   ├── app/                 # Application source code
│   │   ├── Controllers/     # Request and page controllers
│   │   ├── Models/          # ORM and database model classes
│   │   ├── Views/           # PHP/HTML user-interface pages
│   │   ├── Services/        # Reusable business logic
│   │   └── Core/            # Router, database, authentication, and MVC core classes
│   ├── config/              # Application and database configuration
│   ├── database/            # Database setup and sample data
│   │   ├── migrations/      # Scripts for creating or changing tables
│   │   └── seeders/         # Scripts for inserting initial/demo data
│   ├── public/              # Public entry point and browser-accessible assets
│   ├── routes/              # URL-to-controller route definitions
│   ├── storage/             # Logs, uploads, generated files, and temporary files
│   └── nbproject/           # NetBeans project configuration
├── module5-prototype/       # Frontend prototype for the society finance module
│   ├── assets/css/          # Prototype stylesheets
│   ├── assets/js/           # Prototype JavaScript
│   └── *.html               # Prototype pages
└── README.md                # Project documentation
```

## Folder responsibilities

### `TARHub/app/Controllers`

Contains controllers that receive requests, validate input, call models or services, and select the correct view. Examples include `EventController.php` and `ExpenseClaimController.php`.

### `TARHub/app/Models`

Contains model classes representing database entities. These classes are responsible for ORM-based database operations and relationships, such as events, members, sponsors, and expense claims.

### `TARHub/app/Views`

Contains the PHP/HTML pages displayed to users. Views should focus on presentation and should not contain database queries or major business logic.

### `TARHub/app/Services`

Contains reusable business logic that does not belong directly in a controller or model. Examples include financial calculations, report generation, notification handling, and approval workflows.

### `TARHub/app/Core`

Contains the application foundation, such as the router, base controller, database connection, authentication handling, request helpers, and ORM configuration.

### `TARHub/config`

Contains configuration files, including database connection settings and application environment settings. Passwords and secret keys should not be committed to GitHub.

### `TARHub/database`

Contains database-related files. `migrations` creates or updates database tables, while `seeders` inserts initial or demonstration records.

### `TARHub/public`

Contains the public entry point of the application, normally `index.php`. Browser-accessible CSS, JavaScript, images, and uploaded public resources should also be placed here.

### `TARHub/routes`

Contains route definitions that map URLs and HTTP methods to controller actions. For example, `/events` may be mapped to `EventController::index()`.

### `TARHub/storage`

Contains application-generated files such as logs, uploaded documents, exported reports, and temporary files. Sensitive files should not be publicly accessible.

### `module5-prototype`

Contains the current frontend-only prototype for the society finance module. Its pages and styles can be used as a visual reference when implementing the PHP views, but the prototype currently uses illustrative data rather than a live database.

## MVC request flow

```text
Browser request
    ↓
Route definition
    ↓
Controller
    ↓
Model / ORM and Service layer
    ↓
MySQL database
    ↓
View returned to the browser
```

## Development requirements

- PHP 8.2 or later
- MySQL
- Composer for installing PHP dependencies and the selected ORM
- A local PHP server such as XAMPP, Laragon, or PHP's built-in development server

## Project status

- Frontend prototype: available in `module5-prototype`
- Pure-PHP MVC structure: scaffolded in `TARHub`
- Database and ORM implementation: under development
