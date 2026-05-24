<?php

class ErrorLogger {
    private static $logFile = __DIR__ . '/../../logs/application.log';
    
    /**
     * Log an error message to the log file
     *
     * @param string $message The error message to log
     * @param string $level The error level (ERROR, WARNING, NOTICE, etc.)
     * @param string $context Additional context information
     */
    public static function log($message, $level = 'ERROR', $context = '') {
        // Create the log entry
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] {$level}: {$message}";
        
        if (!empty($context)) {
            $logEntry .= " | Context: {$context}";
        }
        
        $logEntry .= PHP_EOL;
        
        // Write to log file
        file_put_contents(self::$logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Log a database error specifically
     *
     * @param Exception $exception The exception that occurred
     * @param string $context Additional context about where the error occurred
     */
    public static function logDatabaseError($exception, $context = '') {
        $message = "Database Error: " . $exception->getMessage();
        $context .= " | File: " . $exception->getFile() . " | Line: " . $exception->getLine();
        
        self::log($message, 'DATABASE_ERROR', $context);
    }
    
    /**
     * Get the path to the log file
     *
     * @return string The path to the log file
     */
    public static function getLogFile() {
        return self::$logFile;
    }
    
    /**
     * Clear the log file
     */
    public static function clearLog() {
        file_put_contents(self::$logFile, '');
    }
    
    /**
     * Get the last N lines from the log file
     *
     * @param int $lines Number of lines to retrieve
     * @return array Array of log lines
     */
    public static function getLastLines($lines = 50) {
        if (!file_exists(self::$logFile)) {
            return [];
        }
        
        $file = new SplFileObject(self::$logFile);
        $file->seek(PHP_INT_MAX);
        $lastLine = $file->key();
        $startLine = max(0, $lastLine - $lines + 1);
        
        $result = [];
        $file->seek($startLine);
        
        while (!$file->eof()) {
            $result[] = $file->current();
            $file->next();
        }
        
        return $result;
    }
}