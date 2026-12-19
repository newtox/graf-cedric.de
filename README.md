[![CC BY-NC-SA 4.0][cc-by-nc-sa-shield]][cc-by-nc-sa]

This work is licensed under a
[Creative Commons Attribution-NonCommercial-ShareAlike 4.0 International License][cc-by-nc-sa].

[![CC BY-NC-SA 4.0][cc-by-nc-sa-image]][cc-by-nc-sa]

[cc-by-nc-sa]: http://creativecommons.org/licenses/by-nc-sa/4.0/
[cc-by-nc-sa-image]: https://licensebuttons.net/l/by-nc-sa/4.0/88x31.png
[cc-by-nc-sa-shield]: https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-lightgrey.svg

# Graf-Cedric.de

Welcome to the **Graf-Cedric.de** repository! This is a Laravel-based web application designed for game management with comprehensive admin capabilities, built using modern PHP and JavaScript technologies.

## Features

A robust game management system with user roles, permissions, and a clean admin interface

## Stack

Built with Laravel 13, Tailwind CSS and Alpine.js — custom retro pixel-art theme with sidebar navigation

## Local setup

### Prerequisites

- **PHP 8.5**: Ensure PHP is installed with required extensions (`pdo_mysql`, `pdo_sqlite`, `mbstring`, `intl`, `zip`)
- **Composer**: For PHP dependency management
- **Node.js 24 & NPM**: For frontend asset compilation
- **MySQL/MariaDB**: For database management

A [Nix flake](./flake.nix) is included if you prefer a reproducible dev shell (`nix develop`) instead of installing PHP/Node manually.

### Installation

1. **Clone this repository**:
```bash
git clone https://github.com/newtox/graf-cedric.de.git
cd graf-cedric.de
```

2. **Setup**:
- Create a `.env` file based on the provided `.env.example`. Copy the content from:
```plaintext
     .env.example
```
- Configure your database and application settings in `.env`

3. **Install Dependencies**:
   composer install
   npm install

4. **Application Setup**:
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   npm run build

### Core Dependencies

#### Backend (composer.json):
- **Laravel Framework**: ^13.10
- **Spatie Laravel Permission**: ^6.10

Authentication (login/logout only) is handled by a lightweight, self-maintained controller set in `app/Http/Controllers/Auth/` and `routes/auth.php`, following the same conventions Laravel Breeze scaffolds. There is no public registration, password reset, or email verification — accounts are created and managed manually via the admin panel.

#### Frontend (package.json):
- **Tailwind CSS**: ^4.3 (via `@tailwindcss/vite`)
- **Alpine.js**: ^3.17
- **Vite**: ^8.4

### Usage

- Access the application at http://127.0.0.1:8000/login
- Login using the provided credentials (admin@example.com, password)
- Manage users, roles, and passwords under `/admin/users` — there is no public registration
- Manage companies (developers/publishers) and their logos under `/admin/companies`

### Tests

```bash
php artisan test
```

The tests use an in-memory SQLite database, so no MySQL is needed for them.

## Deployment

On every push to `main`, the GitHub Action in `.github/workflows/ci.yml` runs the tests first and then builds a Docker image and publishes it as `ghcr.io/newtox/graf-cedric`. The commit count shown on the start page is baked into the image at build time.

The server runs the image from `docker-compose.yml` as a Portainer stack:

- Configuration comes from the stack's environment variables (Portainer provides them as `stack.env`).
- Uploaded images live in `/docker_volumes/graf-cedric/public`, mounted to `storage/app/public`.
- The app listens on `127.0.0.1:8091` behind Caddy (`reverse_proxy 127.0.0.1:8091`).
- Migrations run automatically when the container starts.

### Environment variables

Set in the Portainer stack. `docker-compose.yml` already sets `APP_ENV`, `APP_DEBUG` and `SESSION_SECURE_COOKIE`.

| Variable | Default | Description |
| --- | --- | --- |
| `APP_KEY` | – | Required. Encrypts sessions and cookies, create it with `php artisan key:generate --show` |
| `APP_URL` | – | Required. Public URL, used for links and uploaded files |
| `APP_NAME` | `Laravel` | Site name in the title, e.g. `Graf-Cedric.de` |
| `APP_LOCALE` | `de` | Language of the site |
| `DB_CONNECTION` | `mysql` | Database driver |
| `DB_HOST` / `DB_PORT` | `host.docker.internal` / `3306` | MySQL server |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | – | Database and its login |

To update: push to `main`, wait for the action to finish, then use **Pull and redeploy** on the stack in Portainer.

## Contributing

Bug reports and ideas are welcome as issues. If you want to change something yourself:

1. Fork the repository
2. Create a branch: `git checkout -b feature/your-feature`
3. Commit your changes: `git commit -m 'Add your feature'`
4. Push the branch: `git push origin feature/your-feature`
5. Open a pull request

How to run it locally is described under [Local setup](#local-setup). For bigger changes, please open an issue first so we can talk about it.

## License

This project is licensed under the **Creative Commons Attribution-NonCommercial-ShareAlike (CC BY-NC-SA)** License.

- **License**: [CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)

By contributing, you agree that your contributions will be licensed under the same license.

## Contact

Have questions or found a bug?
- Open an issue on GitHub
- Or reach out to me at [justin.lys26@gmail.com](mailto:justin.lys26@gmail.com)
