# SkillSwap — Skill Exchange Platform

A PHP + MySQL micro-project: a barter marketplace where people trade
skills instead of money. List something you can teach, list something
you want to learn, get matched, and trade using a **skill-credits**
economy.

## Setup (XAMPP / WAMP / MAMP)

1. Copy the whole `skillswap/` folder into your server's web root
   (e.g. `htdocs/skillswap`).
2. Create the database: open phpMyAdmin (or the `mysql` CLI) and
   import `database/schema.sql`. This creates the `skillswap`
   database, its 4 tables, and a few sample skill listings.
3. Check `config/db.php` — defaults are `localhost` / `root` / no
   password, the standard XAMPP setup. Edit if yours differs.
4. Visit `http://localhost/skillswap/` and click **Join free** to
   register a real account (the 3 seeded users in the sample data
   have placeholder password hashes and can't log in — they're only
   there so Browse Skills isn't empty on first run).

## Setup (PHP built-in server, no Apache)

```bash
cd skillswap
php -S localhost:8000
```
Then import `database/schema.sql` into MySQL as above and visit
`http://localhost:8000/`.

## How it maps to the assignment brief (CO5, 20 marks)

| Criterion | Where |
|---|---|
| **DB design & PHP–MySQL connectivity (5)** | `database/schema.sql` (4 related tables, foreign keys) + `config/db.php` (mysqli, exception-based error handling with a friendly fallback page) |
| **CRUD operations (5)** | Skills: `skills/add.php` (Create), `skills/browse.php` / `profile.php` (Read), `skills/edit.php` (Update), `skills/delete.php` (Delete). Trade requests: `requests/send.php` (Create), `my_requests.php` (Read), `requests/respond.php` (Update: accept/reject/complete), `requests/review.php` (Create) |
| **Input validation & error handling (5)** | Server-side validation on every form (`auth/register.php`, `skills/add.php`, `skills/edit.php`, `profile.php`, …), prepared statements everywhere (no SQL injection), ownership checks before edit/delete, friendly DB-connection error page |
| **UI design & functionality (5)** | Custom "trade ticket" design system in `assets/css/style.css`, responsive sidebar layout, live client-side filtering on the marketplace, flash-message toasts |

## Beyond the brief (the "innovative" layer)

- **Skill-credit economy** — every account starts with 5 credits;
  completing a trade transfers credits from learner to teacher.
- **Mutual-match detection** — the dashboard automatically finds
  people whose "offer" matches what you "want," and flags the ones
  where it's a two-way match with a ⇄ **Perfect match** badge.
- **Reputation & badges** — star ratings after completed trades roll
  up into Bronze / Silver / Gold trader badges on your profile.
- **Trade-ticket UI** — requests and listings are styled like
  physical coupons (perforated stub, punched edges, credit stamp)
  instead of generic table rows.

## Notes

- Passwords are hashed with `password_hash()` / verified with
  `password_verify()` — never stored in plain text.
- All queries use prepared statements (`mysqli` with bound
  parameters).
- Every skill/edit/delete action checks that the row actually
  belongs to the logged-in user before touching it.
