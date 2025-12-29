# 🗄️ Database Backup Setup Guide

## 📋 Overview

Automatic daily database backups with Telegram notifications.

---

## 🚀 Quick Setup

### 1️⃣ Configure Telegram Channel

#### Create Private Channel:
1. Open Telegram
2. Create new channel (must be **private**)
3. Add your bot as administrator
4. Get channel ID:

```bash
# Method 1: Forward a message from channel to @userinfobot
# Method 2: Use this API call
curl "https://api.telegram.org/bot<YOUR_BOT_TOKEN>/getUpdates"
```

Channel ID format: `-100xxxxxxxxxx`

---

### 2️⃣ Configure Parameters

Edit `common/config/params.php` or set environment variables:

```php
// Option 1: Direct in params.php
'backupChannelId' => '-1001234567890',

// Option 2: Environment variable (recommended for production)
'backupChannelId' => getenv('BACKUP_CHANNEL_ID'),
```

**Environment variable (.env or server config):**
```bash
BACKUP_CHANNEL_ID=-1001234567890
```

---

### 3️⃣ Test Backup System

```bash
# Test Telegram connection
php yii backup/test

# Create manual backup
php yii backup/create
```

Expected output:
```
🔄 Starting database backup...
📦 Creating SQL dump...
✅ SQL dump created: backup_database_2025-12-30_10-30-00.sql (2.5 MB)
🗜️  Compressing backup...
✅ Compressed: backup_database_2025-12-30_10-30-00.sql.gz (456 KB)
📤 Sending backup to Telegram...
✅ Backup sent to Telegram successfully
🧹 Cleaning up old backups (keeping last 7 days)...
✅ Backup completed successfully!
📁 Backup location: /path/to/console/runtime/backups/backup_database_2025-12-30_10-30-00.sql.gz
```

---

## ⏰ Setup Cron Job

### For Production Server (Linux/Unix):

```bash
# Edit crontab
crontab -e

# Add this line for daily backup at 2 AM
0 2 * * * cd /path/to/kirim-chiqim-backend && php yii backup/create >> /path/to/logs/backup.log 2>&1
```

### Cron Schedule Examples:

```bash
# Every day at 2 AM
0 2 * * * cd /path/to/project && php yii backup/create

# Every day at 3:30 AM
30 3 * * * cd /path/to/project && php yii backup/create

# Every 12 hours (2 AM and 2 PM)
0 2,14 * * * cd /path/to/project && php yii backup/create

# Every Sunday at midnight
0 0 * * 0 cd /path/to/project && php yii backup/create
```

---

## 📂 Backup Storage

### Local Storage:
- **Location:** `console/runtime/backups/`
- **Format:** `backup_dbname_YYYY-MM-DD_HH-MM-SS.sql.gz`
- **Retention:** Last 7 days (automatic cleanup)

### Telegram Storage:
- Unlimited cloud storage
- Accessible from anywhere
- Easy download and restore

---

## 🔧 Configuration Options

Edit `console/controllers/BackupController.php`:

```php
// Change backup retention period (default: 7 days)
$this->cleanupOldBackups(7);  // Change to 30 for 1 month

// Change compression level
$output = gzopen($gzFilepath, 'wb9'); // wb1-wb9 (1=fast, 9=max compression)
```

---

## 📊 Monitoring

### Check Backup Logs:

```bash
# View recent backups
ls -lh console/runtime/backups/

# View cron log
tail -f /path/to/logs/backup.log
```

### Telegram Notifications:

Every backup includes:
- 📅 Date & Time
- 📦 File size
- 🏷️ Filename
- 📄 Compressed SQL dump file

---

## 🛠️ Troubleshooting

### mysqldump not found:
```bash
# Install MySQL client
sudo apt-get install mysql-client  # Ubuntu/Debian
sudo yum install mysql              # CentOS/RHEL
```

### Permission denied:
```bash
# Fix backup directory permissions
chmod 755 console/runtime/backups
```

### Telegram API error:
```bash
# Test connection
php yii backup/test

# Check bot token and channel ID
# Make sure bot is admin in channel
```

### Cron not working:
```bash
# Check cron service
sudo service cron status

# Check cron logs
grep CRON /var/log/syslog

# Test cron path
which php  # Use full path in crontab
```

---

## 🔐 Security Best Practices

1. **Never commit sensitive data:**
   ```bash
   # Add to .gitignore
   console/runtime/backups/*.sql.gz
   ```

2. **Use environment variables:**
   ```bash
   # .env file (don't commit!)
   BACKUP_CHANNEL_ID=-1001234567890
   ```

3. **Restrict backup directory:**
   ```bash
   chmod 700 console/runtime/backups
   ```

4. **Use private Telegram channel**
   - Never use public channels
   - Only add trusted admins

---

## 📥 Restore from Backup

```bash
# 1. Download backup from Telegram
# 2. Decompress
gunzip backup_database_2025-12-30_10-30-00.sql.gz

# 3. Restore to database
mysql -u username -p database_name < backup_database_2025-12-30_10-30-00.sql
```

---

## 🎯 Advanced Usage

### Backup Multiple Databases:

Create separate cron jobs:
```bash
0 2 * * * cd /path/to/project && php yii backup/create
0 3 * * * cd /path/to/other-project && php yii backup/create
```

### Email Notifications:

Add to crontab:
```bash
MAILTO=admin@example.com
0 2 * * * cd /path/to/project && php yii backup/create
```

### Custom Backup Script:

```bash
#!/bin/bash
# backup.sh
cd /path/to/project
php yii backup/create

# Check exit code
if [ $? -eq 0 ]; then
    echo "Backup successful"
else
    echo "Backup failed" | mail -s "Backup Alert" admin@example.com
fi
```

---

## ✅ Checklist

- [ ] Created private Telegram channel
- [ ] Added bot as channel admin
- [ ] Configured `backupChannelId` in params
- [ ] Tested with `php yii backup/test`
- [ ] Created manual backup with `php yii backup/create`
- [ ] Verified backup in Telegram channel
- [ ] Setup cron job
- [ ] Tested backup restoration
- [ ] Documented backup procedure for team

---

## 📞 Support

For issues or questions:
- Check logs: `console/runtime/logs/`
- Test manually: `php yii backup/create`
- Verify cron: `crontab -l`
