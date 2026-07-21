# Location Backfill Script

This script backfills `gen_location.vAliases` using distinct location strings found in `property.vLocation`.

Purpose
- Populate `gen_location` aliases so the chatbot can resolve free-text locations automatically.
- Create new `gen_location` entries for previously unknown locations (status `A`).
- Log actions and support dry-run mode.

Usage

From the repository root (where `.venv` is):

- Dry run (no DB writes):

  php scripts/backfill_location_aliases.php --dry-run

- Run with an optional limit (process first N distinct locations):

  php scripts/backfill_location_aliases.php --limit=200

Notes
- The script reads DB credentials from `credentials.env` (same behavior as other scripts in the repo).
- It will try exact name matches in `gen_location.vName`, then `LIKE` matches, then `vAliases`.
- If a location is matched but not present in `vAliases`, the exact `property.vLocation` value is appended to `vAliases`.
- If no match is found, a new `gen_location` row is created with `cStatus='A'` and `vName` set to the property location string.

Recommendation
- Run with `--dry-run` first and inspect output, then run for real.
- After backfill, consider reviewing `gen_location` entries and trimming aliases if necessary.
- Optionally, schedule periodic runs or convert the script into an admin action.
