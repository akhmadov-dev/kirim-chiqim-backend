<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Database Backup Controller
 *
 * Usage:
 * php yii backup/create - Create database backup and send to Telegram
 * php yii backup/test - Test Telegram connection
 */
class BackupController extends Controller
{
    /**
     * @var string Backup directory path
     */
    private $backupDir;

    /**
     * @var string Telegram bot token
     */
    private $botToken;

    /**
     * @var string Telegram channel ID for backups
     */
    private $channelId;

    /**
     * Initialize controller
     */
    public function init()
    {
        parent::init();

        // Set backup directory
        $this->backupDir = Yii::getAlias('@console/runtime/backups');

        // Create backup directory if not exists
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }

        // Get Telegram credentials from params
        $this->botToken = Yii::$app->params['telegramBotToken'] ?? null;
        $this->channelId = Yii::$app->params['backupChannelId'] ?? null;

        // Validate configuration
        if (empty($this->botToken)) {
            $this->stderr("Error: Telegram bot token not configured!\n");
            $this->stderr("Add 'telegramBotToken' to params.php\n");
        }

        if (empty($this->channelId)) {
            $this->stderr("Warning: Backup channel ID not configured!\n");
            $this->stderr("Add 'backupChannelId' to params.php\n");
        }
    }

    /**
     * Create database backup and send to Telegram
     *
     * @return int Exit code
     */
    public function actionCreate()
    {
        try {
            $this->stdout("🔄 Starting database backup...\n", \yii\helpers\Console::FG_CYAN);

            // Step 1: Create SQL dump
            $dumpFile = $this->createDatabaseDump();
            if (!$dumpFile) {
                return ExitCode::UNSPECIFIED_ERROR;
            }

            // Step 2: Compress dump
            $compressedFile = $this->compressFile($dumpFile);
            if (!$compressedFile) {
                return ExitCode::UNSPECIFIED_ERROR;
            }

            // Step 3: Send to Telegram
            if ($this->channelId) {
                $sent = $this->sendToTelegram($compressedFile);
                if (!$sent) {
                    $this->stderr("⚠️  Warning: Failed to send backup to Telegram\n", \yii\helpers\Console::FG_YELLOW);
                }
            } else {
                $this->stdout("ℹ️  Skipping Telegram upload (channel ID not configured)\n", \yii\helpers\Console::FG_YELLOW);
            }

            // Step 4: Cleanup old backups (keep last 7 days)
            $this->cleanupOldBackups(7);

            $this->stdout("✅ Backup completed successfully!\n", \yii\helpers\Console::FG_GREEN);
            $this->stdout("📁 Backup location: {$compressedFile}\n");

            return ExitCode::OK;

        } catch (\Exception $e) {
            $this->stderr("❌ Backup failed: {$e->getMessage()}\n", \yii\helpers\Console::FG_RED);
            Yii::error("Backup failed: {$e->getMessage()}", __METHOD__);
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Test Telegram connection
     *
     * @return int Exit code
     */
    public function actionTest()
    {
        $this->stdout("🧪 Testing Telegram connection...\n", \yii\helpers\Console::FG_CYAN);

        if (empty($this->botToken)) {
            $this->stderr("❌ Bot token not configured\n", \yii\helpers\Console::FG_RED);
            return ExitCode::CONFIG;
        }

        if (empty($this->channelId)) {
            $this->stderr("❌ Channel ID not configured\n", \yii\helpers\Console::FG_RED);
            return ExitCode::CONFIG;
        }

        try {
            $url = "https://api.telegram.org/bot{$this->botToken}/sendMessage";
            $data = [
                'chat_id' => $this->channelId,
                'text' => "🧪 Test message from Kirim-Chiqim Backup System\n\n" .
                         "Date: " . date('Y-m-d H:i:s') . "\n" .
                         "Status: ✅ Connection successful!"
            ];

            $result = $this->sendTelegramRequest($url, $data);

            if ($result['ok']) {
                $this->stdout("✅ Test successful! Message sent to Telegram.\n", \yii\helpers\Console::FG_GREEN);
                return ExitCode::OK;
            } else {
                $this->stderr("❌ Test failed: " . json_encode($result) . "\n", \yii\helpers\Console::FG_RED);
                return ExitCode::UNSPECIFIED_ERROR;
            }

        } catch (\Exception $e) {
            $this->stderr("❌ Test failed: {$e->getMessage()}\n", \yii\helpers\Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Create SQL database dump using mysqldump
     *
     * @return string|false Path to dump file or false on failure
     */
    private function createDatabaseDump()
    {
        $this->stdout("📦 Creating SQL dump...\n");

        $db = Yii::$app->db;
        $dsn = $db->dsn;

        // Parse DSN
        preg_match('/host=([^;]+)/', $dsn, $hostMatch);
        preg_match('/dbname=([^;]+)/', $dsn, $dbMatch);
        preg_match('/port=([^;]+)/', $dsn, $portMatch);

        $host = $hostMatch[1] ?? 'localhost';
        $database = $dbMatch[1] ?? '';
        $port = $portMatch[1] ?? '3306';
        $username = $db->username;
        $password = $db->password;

        if (empty($database)) {
            $this->stderr("❌ Could not parse database name from DSN\n", \yii\helpers\Console::FG_RED);
            return false;
        }

        // Check if mysqldump exists
        exec('which mysqldump 2>/dev/null', $whichOutput, $whichCode);
        if ($whichCode !== 0) {
            $this->stderr("❌ mysqldump not found!\n", \yii\helpers\Console::FG_RED);
            $this->stdout("\n📋 To install mysqldump in Docker container:\n", \yii\helpers\Console::FG_YELLOW);
            $this->stdout("   apt-get update && apt-get install -y default-mysql-client\n\n");
            $this->stdout("Or add to your Dockerfile:\n", \yii\helpers\Console::FG_YELLOW);
            $this->stdout("   RUN apt-get update && apt-get install -y default-mysql-client\n\n");
            return false;
        }

        // Generate filename with timestamp
        $timestamp = date('Y-m-d_H-i-s');
        $filename = "backup_{$database}_{$timestamp}.sql";
        $filepath = $this->backupDir . '/' . $filename;

        // Build mysqldump command with MYSQL_PWD environment variable (more secure)
        $command = sprintf(
            'MYSQL_PWD=%s mysqldump --host=%s --port=%s --user=%s --single-transaction --quick --lock-tables=false --skip-comments --add-drop-table %s > %s 2>&1',
            escapeshellarg($password),
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            escapeshellarg($database),
            escapeshellarg($filepath)
        );

        // Execute mysqldump
        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            $this->stderr("❌ mysqldump failed (exit code: {$returnCode})\n", \yii\helpers\Console::FG_RED);
            if (!empty($output)) {
                $this->stderr("Output: " . implode("\n", $output) . "\n");
            }
            return false;
        }

        if (!file_exists($filepath) || filesize($filepath) === 0) {
            $this->stderr("❌ Dump file is empty or not created\n", \yii\helpers\Console::FG_RED);
            return false;
        }

        $size = $this->formatBytes(filesize($filepath));
        $this->stdout("✅ SQL dump created: {$filename} ({$size})\n", \yii\helpers\Console::FG_GREEN);

        return $filepath;
    }

    /**
     * Compress file using gzip
     *
     * @param string $filepath Path to file to compress
     * @return string|false Path to compressed file or false on failure
     */
    private function compressFile($filepath)
    {
        $this->stdout("🗜️  Compressing backup...\n");

        $gzFilepath = $filepath . '.gz';

        // Open files
        $input = fopen($filepath, 'rb');
        $output = gzopen($gzFilepath, 'wb9'); // wb9 = maximum compression

        if (!$input || !$output) {
            $this->stderr("❌ Failed to open files for compression\n", \yii\helpers\Console::FG_RED);
            return false;
        }

        // Compress
        while (!feof($input)) {
            gzwrite($output, fread($input, 1024 * 512)); // 512KB chunks
        }

        fclose($input);
        gzclose($output);

        // Remove original SQL file (keep only compressed)
        unlink($filepath);

        $originalSize = filesize($filepath . '.gz');
        $compressedSize = $this->formatBytes($originalSize);

        $this->stdout("✅ Compressed: " . basename($gzFilepath) . " ({$compressedSize})\n", \yii\helpers\Console::FG_GREEN);

        return $gzFilepath;
    }

    /**
     * Send backup file to Telegram channel
     *
     * @param string $filepath Path to backup file
     * @return bool Success status
     */
    private function sendToTelegram($filepath)
    {
        $this->stdout("📤 Sending backup to Telegram...\n");

        if (!file_exists($filepath)) {
            $this->stderr("❌ Backup file not found\n", \yii\helpers\Console::FG_RED);
            return false;
        }

        try {
            $url = "https://api.telegram.org/bot{$this->botToken}/sendDocument";

            $fileSize = $this->formatBytes(filesize($filepath));
            $caption = "🗄️ Database Backup\n\n" .
                      "📅 Date: " . date('Y-m-d H:i:s') . "\n" .
                      "📦 Size: {$fileSize}\n" .
                      "🏷️ File: " . basename($filepath);

            $result = $this->sendTelegramFile($url, $filepath, $caption);

            if ($result['ok']) {
                $this->stdout("✅ Backup sent to Telegram successfully\n", \yii\helpers\Console::FG_GREEN);
                return true;
            } else {
                $this->stderr("❌ Telegram API error: " . json_encode($result) . "\n", \yii\helpers\Console::FG_RED);
                return false;
            }

        } catch (\Exception $e) {
            $this->stderr("❌ Failed to send to Telegram: {$e->getMessage()}\n", \yii\helpers\Console::FG_RED);
            return false;
        }
    }

    /**
     * Send request to Telegram API using cURL
     *
     * @param string $url API endpoint URL
     * @param array $data Request data
     * @return array Response data
     */
    private function sendTelegramRequest($url, $data)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            throw new \Exception('cURL error: ' . curl_error($ch));
        }

        return json_decode($response, true);
    }

    /**
     * Send file to Telegram API using cURL
     *
     * @param string $url API endpoint URL
     * @param string $filepath Path to file
     * @param string $caption File caption
     * @return array Response data
     */
    private function sendTelegramFile($url, $filepath, $caption)
    {
        $ch = curl_init($url);

        $postData = [
            'chat_id' => $this->channelId,
            'caption' => $caption,
            'document' => new \CURLFile($filepath)
        ];

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            throw new \Exception('cURL error: ' . curl_error($ch));
        }

        return json_decode($response, true);
    }

    /**
     * Cleanup old backup files
     *
     * @param int $daysToKeep Number of days to keep backups
     */
    private function cleanupOldBackups($daysToKeep = 7)
    {
        $this->stdout("🧹 Cleaning up old backups (keeping last {$daysToKeep} days)...\n");

        $cutoffTime = time() - ($daysToKeep * 24 * 60 * 60);
        $deleted = 0;

        $files = glob($this->backupDir . '/backup_*.sql.gz');
        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                unlink($file);
                $deleted++;
                $this->stdout("  🗑️  Deleted: " . basename($file) . "\n");
            }
        }

        if ($deleted > 0) {
            $this->stdout("✅ Deleted {$deleted} old backup(s)\n", \yii\helpers\Console::FG_GREEN);
        } else {
            $this->stdout("ℹ️  No old backups to delete\n");
        }
    }

    /**
     * Format bytes to human readable format
     *
     * @param int $bytes File size in bytes
     * @return string Formatted size
     */
    private function formatBytes($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, 2) . ' ' . $units[$pow];
    }
}
