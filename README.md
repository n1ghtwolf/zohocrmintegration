# Zoho CRM Integration

Web form for creating linked Deal + Account records in Zoho CRM via API.

## Task Summary

- Vue.js 3 frontend form for make account and deal linked to
- Laravel 12 backend with Zoho CRM API integration
- Records are linked: Account is created first, then Deal with `Account_Name.id` reference
- Automatic OAuth token refresh

## Tech Stack

- **Backend:** PHP 8.3, Laravel 12
- **Frontend:** Vue 3, Pinia, Tailwind CSS, Vite
- **Database:** MySQL 8.0
- **Infrastructure:** Docker (nginx, php-fpm, mysql)

## Setup

```bash
cp .env.example .env
```

Fill in Zoho credentials in `.env`:

```
ZOHO_CLIENT_ID=your_client_id
ZOHO_CLIENT_SECRET=your_client_secret
ZOHO_REDIRECT_URI=http://localhost:8088/crm/auth/callback
ZOHO_API_DOMAIN=https://www.zohoapis.eu
ZOHO_ACCOUNTS_URL=https://accounts.zoho.eu
```

Run full setup (build, install deps, migrate, compile assets):

```bash
make setup
```

Open http://localhost:8088, authorize via http://localhost:8088/crm/auth/redirect, then use the form.

## Tests

```bash
make test
```
