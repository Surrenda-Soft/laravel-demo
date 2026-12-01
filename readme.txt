Laravel Multi-Provider Auth Demo (Email, Google, Apple, Facebook)
==================================================================

Start here:
  1. README.md             -> Project overview & quick start
  2. docs/howto.md         -> Clean-checkout setup (Docker or native PHP) & OAuth key guides
  3. docs/Architecture.md  -> System architecture, Mermaid diagrams, and security invariants

Quick Start (Docker):
  git clone https://github.com/Surrenda-Soft/laravel-demo.git
  cd laravel-demo
  cp .env.example .env && touch database/database.sqlite
  docker compose build
  docker compose run --rm --entrypoint bash app -c "composer install && npm install && php artisan key:generate && php artisan migrate && npm run build"
  docker compose up
  Open http://localhost:8000
