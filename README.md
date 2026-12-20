# Apex Synergy

A web application built with **Laravel 12**, **Laravel Breeze**, **Tailwind CSS**, **Alpine.js**, and **Vite**.

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 12
- **Authentication:** Laravel Breeze (Blade stack)
- **Frontend:** Tailwind CSS, Alpine.js, Axios, Vite 6
- **Database:** SQLite (default) — configurable for MySQL/PostgreSQL
- **Testing & Quality:** Pest 3, Laravel Pint

## Prerequisites

Make sure the following are installed on your machine:

- [PHP](https://www.php.net/) >= 8.2 (with required Laravel extensions: `mbstring`, `openssl`, `pdo`, `pdo_sqlite`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`)
- [Composer](https://getcomposer.org/)
- [Node.js](https://nodejs.org/) & npm
- [Git](https://git-scm.com/)

## Project Setup

### 1. Clone the repository

```bash
git clone <your-repository-url>
cd Apex-synergy
```

### 2. Install dependencies

```bash
composer install
npm install
```

### 3. Configure environment

Copy the example environment file and generate an application key:

```bash
# macOS / Linux / Git Bash
cp .env.example .env

# Windows PowerShell
Copy-Item .env.example .env
```

```bash
php artisan key:generate
```

### 4. Set up the database

By default, the project uses SQLite. Create the database file if it does not exist, then run migrations:

```bash
# macOS / Linux / Git Bash
touch database/database.sqlite

# Windows PowerShell
New-Item -Path database/database.sqlite -ItemType File -Force
```

```bash
php artisan migrate
```

Optionally, seed the database with the default test user (`test@example.com`):

```bash
php artisan db:seed
```

> To use MySQL or PostgreSQL instead, update the `DB_*` variables in `.env` before running migrations.

### 5. Run the application

Start the Laravel server, queue listener, and Vite dev server together:

```bash
composer run dev
```

Or run them separately in two terminals:

```bash
php artisan serve
npm run dev
```

The application will be available at `http://127.0.0.1:8000`.

## Building for Production

```bash
npm run build
```

## Testing & Code Formatting

Run the test suite with Pest:

```bash
php artisan test
```

Format PHP code with Laravel Pint:

```bash
./vendor/bin/pint
```

## Useful Routes

| Route | Description |
| --- | --- |
| `/` | Welcome page |
| `/register` | User registration |
| `/login` | User login |
| `/dashboard` | Authenticated dashboard |
| `/profile` | User profile management |

## Project Structure

```text
app/                Application logic (Controllers, Models, Requests, Providers)
config/             Framework and application configuration
database/           Migrations, factories, seeders, and SQLite database
public/             Web server entry point and built assets
resources/          Blade views, CSS, and JavaScript sources
routes/             Web and authentication route definitions
tests/              Pest feature and unit tests
```

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
