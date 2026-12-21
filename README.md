# FirebirdWebAdmin

**FirebirdWebAdmin** is a lightweight, powerful web-based administration tool for the Firebird database server. It provides an intuitive interface for managing databases, tables, and other database objects directly from your browser.

[![Crowdin](https://d322cqt584bo4o.cloudfront.net/firebirdwebadmin/localized.svg)](https://crowdin.com/project/firebirdwebadmin)
[![Code Climate](https://codeclimate.com/github/mariuz/firebirdwebadmin/badges/gpa.svg)](https://codeclimate.com/github/mariuz/firebirdwebadmin)
[![License: GPL v2](https://img.shields.io/badge/License-GPL%20v2-blue.svg)](https://opensource.org/licenses/GPL-2.0)
[![PHP Version](https://img.shields.io/badge/php-%3E%3D%208.3-8892bf.svg)](https://php.net)

---

## 📸 Screenshots

### Database Connection & Navigation
![FirebirdWebAdmin Database Login](docs/screenshots/database-login.png)

### SQL Editor with CodeMirror & BLOB Results
![FirebirdWebAdmin SQL Editor](docs/screenshots/sql-editor.png)

### Data Export (CSV / SQL with Ignore BLOBs)
![FirebirdWebAdmin Data Export](docs/screenshots/data-export.png)

### User Management
![FirebirdWebAdmin User Management](docs/screenshots/users-management.png)

---

## 🚀 Features

### 🛠 Database & Object Management
* **Database Operations:** Create, delete, and modify databases.
* **Schema Management:** Manage tables, views, triggers, domains, indices, and generators.
* **Business Logic:** Create and edit stored procedures and User Defined Functions (UDFs).
* **Security:** Manage database users and roles.
* **Exceptions:** Define and manage database exceptions.

### 🔍 Data Manipulation
* **SQL Console:** Execute SQL expressions and scripts with result display.
* **Data Browsing:** Browse table and view contents with real-time updates.
* **Editing:** Insert, edit, and delete data rows while browsing.
* **Blob Support:** Handle BLOB fields (display and edit contents).
* **Import/Export:** Seamlessly import and export data using CSV format.

### 📈 Administration & Maintenance
* **Maintenance:** Database backup and restore capabilities.
* **Monitoring:** Display database metadata and browse system tables.
* **Statistics:** Access database and server statistics (requires local access).
* **Maintenance Tools:** Integrated database maintenance functions.

> **Note:** Some administrative features (like backup/restore and statistics) require PHP to have access to Firebird command-line tools (`isql`, `gsec`, `gstat`, etc.) and may require the web server to run on the same machine as the database server.

---

## 📋 Requirements

* **PHP:** Version 8.3 or higher (tested on PHP 8.3, 8.4, 8.5, and 8.6).
  * Must have the Firebird PHP driver ([FirebirdSQL/php-firebird](https://github.com/FirebirdSQL/php-firebird) 6.1+) (`interbase` extension) enabled.
  * `mbstring` or `iconv` extension recommended for non-UTF-8 database character set conversion.
* **Database:** Firebird 2.5, 3.0, 4.0, or 5.0.
* **Web Server:** Apache 2.x, Nginx, or any server with PHP support.
* **Operating System:** Linux (tested), Windows (compatible).

---

## ⚙️ Installation & Configuration

1. **Download:** Clone this repository or download the source code.
   ```bash
   git clone https://github.com/mariuz/firebirdwebadmin.git
   cd firebirdwebadmin
   composer install --no-dev --optimize-autoloader
   ```
2. **Web Server Setup:** Place the directory in your web server's document root (e.g., `/var/www/html/`), or run directly with Docker (`docker compose up -d`).
3. **Configuration:**
   * Open `inc/configuration.inc.php`.
   * Configure the `BINPATH` to point to your Firebird binaries (e.g., `/usr/bin/`).
   * Set `TMPPATH` to a directory writable by the web server.
   * Adjust default connection settings if necessary.
4. **Access:** Navigate to the directory in your browser (e.g., `http://localhost/firebirdwebadmin/` or `/database`).

### Architecture (v4.0+)
* **Front Controller & Routing:** Slim 4 (`index.php` + `src/AppFactory.php` + `src/Controller/`) with PSR-15 middleware for strict security headers, per-request CSP nonces, CSRF protection, and session lifecycle.
* **Templating:** Twig 3 (`templates/layout.html.twig`, `templates/partials/`, `templates/panels/`) with automatic HTML escaping and self-hosted Bootstrap 5.3.3 + CodeMirror assets under `assets/lib/`.
* **PSR-4 Core (`src/`):** Cohesive `FirebirdWebAdmin\` namespaces (`Security`, `Database`, `Core`, `View`, `Middleware`, `Controller`) statically analyzed with PHPStan (level 5 on `src/`).

---

## 📖 Documentation

While there is no exhaustive manual, users familiar with Firebird will find the interface intuitive.

* **Configuration:** Check `inc/configuration.inc.php` for advanced settings.
* **Ubuntu Guide:** [How to install Firebird on Ubuntu](https://help.ubuntu.com/community/Firebird3.0)
* **Firebird Official Docs:** [Firebird Documentation](https://www.firebirdsql.org/en/documentation/)

## 🧪 Testing

### Unit Tests (PHPUnit)
The project uses PHPUnit for unit testing core functions.
1. Install dependencies: `composer install`
2. Run tests: `./vendor/bin/phpunit`

### End-to-End Tests (Playwright)
The project uses Playwright for E2E testing across Chromium, Firefox, and WebKit, automatically capturing full-page screenshots uploaded as CI artifacts.
1. Install dependencies: `npm install`
2. Run tests: `npx playwright test`

### Static Analysis (PHPStan)
Run PHP static analysis against core includes and tests:
1. Install dependencies: `composer install`
2. Run PHPStan: `./vendor/bin/phpstan analyse`

---

## 📄 ChangeLog & Roadmap

* See [CHANGELOG.md](CHANGELOG.md) for the full history of changes.
* See [ROADMAP.md](ROADMAP.md) for the prioritized security and hardening roadmap.

---

## 🤝 Contributing

We welcome contributions! To contribute:

1. Fork the repository.
2. Create a feature branch (`git checkout -b feature/amazing-feature`).
3. Commit your changes (`git commit -m 'Add amazing feature'`).
4. Push to the branch (`git push origin feature/amazing-feature`).
5. Open a Pull Request.

---

## ⚖️ License

**FirebirdWebAdmin** is published under the terms of the [GNU GPL v.2](https://opensource.org/licenses/GPL-2.0).
See the `LICENSE` file for details.

© 2000-2026 Lutz Brueckner and contributors.
