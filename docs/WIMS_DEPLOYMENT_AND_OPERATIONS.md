# WIMS Production Deployment & Operations Guide

## 1. Environment Checklist
- PHP 8.4 (with `mysqli`, `intl`, `mbstring`, `json`, `fileinfo`, `gd` / `imagick`)
- MySQL 8.4 InnoDB (`utf8mb4` / `utf8mb4_unicode_ci`, `log_bin = ON`, `binlog_format = ROW`)
- Composer dependencies installed (`composer install --no-dev --optimize-autoloader`)
- `.env` copied from `.env.example` with `CI_ENVIRONMENT = production`, strong DB credentials, `app.forceGlobalSecureRequests = true`, `app.cookieSecure = true`
- `writable/` owned by web server user (`www-data` / `daemon`), `0750` permissions
- Document root pointed strictly to `public/` (never repository root)

## 2. Web Server Configuration (Document Root = `public/`)
### Nginx Example
```nginx
server {
    listen 443 ssl http2;
    server_name wims.example.com;
    root /var/www/alert_WIMS/public;
    index index.php;

    ssl_certificate /etc/letsencrypt/live/wims.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/wims.example.com/privkey.pem;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

## 3. Cron Entries (Spark Commands)
Run as the application user in `/var/www/alert_WIMS`:
```cron
# Daily expiry scan at 01:00 UTC (quarantines expired batches & creates move tasks)
0 1 * * * cd /var/www/alert_WIMS && php spark wims:expiry-scan >> writable/logs/cron_expiry.log 2>&1

# Daily client utilization snapshot at 23:55 UTC
55 23 * * * cd /var/www/alert_WIMS && php spark wims:utilization-snapshot >> writable/logs/cron_snapshot.log 2>&1
```

## 4. Daily Backups, Binary-Log Recovery & Restore Drill
### Daily Full Backup + Binary Log Flush
```bash
#!/usr/bin/env bash
set -euo pipefail
BACKUP_DIR="/var/backups/wims"
DATE=$(date -u +%Y%m%d_%H%M%S)
mkdir -p "$BACKUP_DIR"

mysqldump --single-transaction --routines --triggers --flush-logs --master-data=2 \
  -u wims_backup -p"$WIMS_BACKUP_PASS" wims_prod | gzip > "$BACKUP_DIR/wims_prod_${DATE}.sql.gz"

# Retain 30 days locally and sync off-site
find "$BACKUP_DIR" -name "wims_prod_*.sql.gz" -mtime +30 -delete
```

### Point-in-Time Recovery (PITR) & Monthly Restore Drill
1. Restore latest full dump into a staging/recovery schema:
   `gunzip < wims_prod_YYYYMMDD_HHMMSS.sql.gz | mysql -u root -p wims_restore_drill`
2. Replay binary logs up to the target timestamp:
   `mysqlbinlog --start-datetime="2026-12-14 00:00:00" --stop-datetime="2026-12-14 14:30:00" /var/log/mysql/mysql-bin.000012 | mysql -u root -p wims_restore_drill`
3. Verify row counts on `wims_stock_transactions`, `wims_inventory_balances`, `wims_invoices`, and `wims_audit_logs`.

## 5. Log Rotation (`/etc/logrotate.d/wims`)
```text
/var/www/alert_WIMS/writable/logs/*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 0640 www-data adm
}
```

## 6. Operational Runbook
- **Blocked Rack / Putaway Refused**: Inspect `wims/safety/maintenance` and `wims/safety/history`. Complete repair, then have a user with `racks.safety.clear` verify and clear the block.
- **Database Lock Wait / Deadlock**: Verify `SELECT ... FOR UPDATE` transactions complete quickly; inspect `SHOW ENGINE INNODB STATUS`.
- **Failed Cron Snapshot**: Re-run `php spark wims:utilization-snapshot YYYY-MM-DD` (idempotent per company/warehouse/client/date).
