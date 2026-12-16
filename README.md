# Placement Job Portal

A full-stack **Job & Application Tracker Portal** built with **Laravel 13**, **Vue 3**, **Inertia.js**, and **Tailwind CSS**.

## Prerequisites

- PHP >= 8.3
- Composer
- Node.js >= 22 & npm
- MySQL (or SQLite for local quickstart)

## Local Setup

1. **Clone the repository**

    ```bash
    git clone https://github.com/imtiazaly/placement-job-portal.git
    cd placement-job-portal
    ```

2. **Install PHP dependencies**

    ```bash
    composer install
    ```

3. **Configure environment**

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

    Update `.env` with your local database credentials (never commit `.env`).

4. **Run database migrations**

    ```bash
    php artisan migrate
    ```

5. **Install frontend dependencies & build**
    ```bash
    npm install
    npm run build
    ```

## Running Locally

Start both the Laravel server and Vite dev server:

```bash
composer run dev
```

## Verification & Checks

Run linting, type checks, and tests:

```bash
composer ci:check
```
