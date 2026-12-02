# PackOnline

- `api/`  PHP endpoints (login, packs, open pack, history, prize pool) + CLI tools
- `db/`   schema.sql (fresh install), migrate_001_auth.sql (existing database), cards.csv (sample prize pool)
- `web/`  React frontend (Vite)

Run locally (two terminals):
1. In the project root: `php -S localhost:8000`
2. In `web/`: `npm install` (first time), then `npm run dev` and open http://localhost:5173

Put real DB credentials in `api/config.local.php` (copy `config.local.example.php`). It is git-ignored.
`api/dev_topup.php` is for local testing only. Delete it before going online.
