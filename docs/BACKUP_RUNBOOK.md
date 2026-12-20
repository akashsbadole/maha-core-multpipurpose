# Backup & Restore Runbook (Appixen / maha-core)

## What to back up
- **Database** (MySQL/MariaDB): all tenant data (tenants, users, parties, invoices, payments, audit logs, etc.).
- **Storage**: `storage/app/public` (tenant logos, uploaded files).
- **Environment/config**: `.env` (secrets) stored securely (not in git).
- **Code**: git repository / deployed release.

## Recommended schedule
- Database: daily automated dump + before deployments.
- Storage/public uploads: daily sync.
- Retention: keep at least 14 daily + 4 weekly backups.

## Database backup (MySQL)
```bash
# full backup
mysqldump --single-transaction --routines --triggers -u <user> -p <database> > backup-$(date +%F).sql

# compressed
mysqldump --single-transaction --routines --triggers -u <user> -p <database> | gzip > backup-$(date +%F).sql.gz
```

## Database restore
```bash
# review target first; restore overwrites data
mysql -u <user> -p <database> < backup-YYYY-MM-DD.sql
```

## Storage backup
```bash
# from project root
tar -czf storage-$(date +%F).tar.gz storage/app/public
```

## Restore storage
```bash
tar -xzf storage-YYYY-MM-DD.tar.gz -C .
php artisan storage:link
```

## After restore
```bash
php artisan migrate --force
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

## Operational checks
- Verify backup job success/failure alerts.
- Test restore quarterly on a staging copy.
- Confirm `.env`, DB credentials, and backup storage access are restricted.
- Before risky changes, take a manual DB backup.
