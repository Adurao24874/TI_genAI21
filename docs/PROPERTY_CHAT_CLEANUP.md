Property Chat Cleanup (Auto-purge)

Overview
--------
Property-scoped chat drafts are stored temporarily in file-based storage: `cache/property_chats/`.
To avoid stale drafts accumulating, we provide a background cleanup script that removes files older than 1 hour (3600 seconds).

Files
-----
- `scripts/cleanup_property_chats.php` — PHP CLI script that deletes `.json` files older than the configured TTL (default 3600s).
- `scripts/schedule_cleanup_task.ps1` — PowerShell helper to register a Windows Scheduled Task which runs the PHP script hourly.

Linux / cron
------------
To run via cron (hourly), add a crontab entry (example):

0 * * * * /usr/bin/php /path/to/pmg_crm_stage/scripts/cleanup_property_chats.php >> /var/log/pmg_cleanup.log 2>&1

Adjust `/usr/bin/php` and the repository path as needed.

Windows (Task Scheduler)
------------------------
1. Ensure `php.exe` is in PATH or edit `scripts/schedule_cleanup_task.ps1` to point to the full PHP path (e.g., `C:\xampp\php\php.exe`).
2. Run PowerShell as Administrator and execute:

   Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
   .\scripts\schedule_cleanup_task.ps1

This registers a task named `PMG_Purge_Property_Chat_Drafts` that runs hourly.

Notes
-----
- TTL is 1 hour (3600s) as requested. The script accepts an optional argument: `php cleanup_property_chats.php 1800` to use 30 minutes.
- For persistent production setups, consider running the script on a central scheduler or converting file storage to DB with automatic TTL-based cleanup.
