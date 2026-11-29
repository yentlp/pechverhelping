# Agent guidelines

## Project context
- This is a beginner PHP project built by students, using plain PHP and MySQL (no frameworks unless stated otherwise)
- Write simple, readable code over clever or compact code
- Do not add new libraries or dependencies without asking first
- Make small, focused changes; do not refactor unrelated code

## Commit guidelines
Every commit must be a conventional commit in this format: `Type: Subject`

- Use the present tense and the imperative mood (e.g. "Add login form", not "Added" or "Adds")
- Capitalize the subject line
- Limit the subject line to 50 characters or less
- Do not end the subject line with a period
- Use these types:
  - `Feat:` for new features
  - `Fix:` for bug fixes
  - `Docs:` for documentation changes
  - `Style:` for formatting only (no logic changes)
  - `Refactor:` for restructuring code without changing behavior
  - `Chore:` for maintenance (e.g. config, .gitignore)
- Examples:
  - `Feat: Add customer registration form`
  - `Fix: Escape username on profile page`
  - `Docs: Update setup steps in README`

## Security guidelines
- Never commit secrets or sensitive information (passwords, API keys, private keys, database credentials)
  - Store credentials in a config file or `.env` that is listed in `.gitignore`
- Always use parameterized queries (PDO prepared statements) to prevent SQL injection
  - Never put variables directly into an SQL string
  - Example: `$stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email');`
- Escape all user-controlled output with `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')` to prevent XSS
- Hash passwords with `password_hash()` and check them with `password_verify()`; never store plain text or use MD5/SHA1

## Database guidelines
- Design tables with normalization in mind (1NF, 2NF, 3NF)
- Avoid tables with too many columns; split them into related tables with foreign keys
- Use clear, consistent names (e.g. `snake_case`, singular or plural, but pick one)
- Every table has a primary key
- Always define foreign keys for relations between tables

## Code style
- Use meaningful names for variables and functions
- Add short comments for non-obvious logic only
- Keep PHP logic and HTML output as separated as reasonably possible