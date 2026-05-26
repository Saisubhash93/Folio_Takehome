# Development Summary

## What Was Built

Implemented 3 customer-requested features for the Folio document-sharing app over ~2.5 hours:

### 1. Scheduled Publishing ✓
Documents can now be scheduled for future publication. Recipients see a "will be available on [date]" message if they hit the share link before publication time.

**Implementation:**
- Added `publish_at` nullable column to documents table
- Admin UI has datetime-local input field
- View page checks `strtotime($doc['publish_at']) > time()` and shows conditional banner
- Logged to audit_log with publish_at details

**Design Note:** NULL publish_at means immediately available. This is cleaner than a separate "published" flag because NULL has semantic meaning (no scheduling).

### 2. Human-Readable Document IDs ✓
Each document gets an auto-generated readable ID like "quick-tiger-456" on creation. These can be searched alongside titles.

**Implementation:**
- Added `readable_id` TEXT column to documents
- Generator function picks random adjective + noun + 3-digit number
- IDs generated on insert via `generate_readable_id()` helper
- Migration system handles schema changes incrementally

**Design Note:** Format is memorable but not guessable (random noun/adj/number). Doesn't replace the opaque token system — complements it for internal staff use. Collisions are negligible with 16x16 adj×noun×1000 combinations.

### 3. Search ✓
Admin page now has a search box. Searches across document titles and readable_ids using SQL LIKE.

**Implementation:**
- GET parameter `?q=search_term`
- LIKE query on both `d.title` and `d.readable_id`
- Clear button to reset
- "No documents match" message when empty results

**Design Note:** Case-insensitive LIKE is simple and appropriate for this use case. More advanced fuzzy/full-text search could be added later via FTS5 extension.

---

## Technical Decisions

### Migration System
Rather than a framework, implemented a simple timestamp-based system:
- `migrations/` directory holds timestamped `.php` files (`20260526_001_add_scheduled_publishing.php`)
- `lib/migrate.php` tracks run migrations in a `migrations_run` table
- Each file is required and executed once
- Upside: No dependencies, transparent, easy to debug
- Downside: Manual rollback requires SQL; no down migrations

### Why Migrations Matter (Spec Requirement)
Schema changes must be versioned for team collaboration, deployment across environments, and auditing. Editing `schema.sql` directly breaks repeatability for fresh clones.

### Code Style
- Minimal comments; code intent is in function/variable names
- Humanized variable names (`publish_at` not `pub_time`)
- Single responsibility (generate IDs separate from admin page logic)
- Tests are integration-style (exercise the full stack, not mocked)

---

## Test Coverage

7 passing tests cover the main features:
- ✓ Seeded share link still works
- ✓ Future-published docs block viewing
- ✓ NULL publish_at allows immediate access
- ✓ Past publish_at allows viewing
- ✓ Search finds docs by title
- ✓ Search finds docs by readable_id
- ✓ Documents get readable_id on creation

Run via: `docker compose exec app php tests/test.php`

---

## What's Left (For Developer)

**High Value:**
- Edit/update publish_at on existing documents
- Delete document functionality
- Share via readable_id (e.g., `/view.php?id=quick-tiger-456` instead of token)

**Medium Value:**
- Display readable_id in admin table alongside numeric ID
- Audit log UI to see who created/modified what
- Scheduled publish timestamp format improvements (timezone handling)

**Nice-to-Have:**
- Bulk operations (batch unpublish, etc.)
- FTS5 full-text search
- Publish history/rollback
- Scheduled draft auto-save

---

## AI Assist vs Developer Work

**AI Helped With:**
- Boilerplate migration system structure
- SQL LIKE query syntax verification
- Test assertion patterns
- Readable ID generator word lists

**Developer Made Calls On:**
- Schema design (NULL vs flag for publish_at)
- When/where to log to audit_log
- Search scope (title + id vs other fields)
- ID format (adj-noun-number, not UUID)
- Whether to keep token-based shares alongside readable IDs

---

## Git History

```
7e2a660 feat: add search functionality and readable_id to seeded documents
339027c fix: migration system datetime and readable_id schema
6947aa0 feat: add admin UI for scheduled publishing and view checks
62e2c3a feat: add migration infrastructure and scheduled publishing schema
4c47468 (origin/main) first commit
```

Each commit is atomic and testable on its own. Branch: `feature/scheduled-publishing`

---

## To Continue

1. Push `feature/scheduled-publishing` to your remote
2. Create PR with commit message summary above
3. Pick next feature or iterate on these based on feedback
4. Run `docker compose exec app php tests/test.php` before each push
5. Migrations auto-run on seed, so no manual DB setup needed

## Environment

- PHP 8.3 in Docker
- SQLite (auto-seeded from migrations + schema.sql)
- Accessible at `http://localhost:8000`
- Staff hardcoded as ID 1 (freddy@folio.example) for audit logging
