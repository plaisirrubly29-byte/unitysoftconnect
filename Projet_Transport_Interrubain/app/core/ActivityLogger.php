<?php

class ActivityLogger {
    private static $activityFile = __DIR__ . '/../../logs/activity.log';
    
    /**
     * Log an activity to the activity log file
     *
     * @param string $type The type of activity (user_added, user_blocked, company_added, etc.)
     * @param string $description Description of the activity
     * @param int $userId ID of the user who performed the action (optional)
     * @param string $userName Name of the user who performed the action (optional)
     */
    public static function logActivity($type, $description, $userId = null, $userName = null) {
        // Create the log entry
        $timestamp = date('Y-m-d H:i:s');
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        $activityEntry = json_encode([
            'timestamp' => $timestamp,
            'type' => $type,
            'description' => $description,
            'user_id' => $userId,
            'user_name' => $userName,
            'ip_address' => $ipAddress
        ]);
        
        $activityEntry = "[{$timestamp}] ACTIVITY: {$activityEntry}" . PHP_EOL;
        
        // Write to activity log file
        file_put_contents(self::$activityFile, $activityEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Get recent activities
     *
     * @param int $limit Number of recent activities to retrieve
     * @return array Array of recent activities
     */
    public static function getRecentActivities($limit = 10) {
        if (!file_exists(self::$activityFile)) {
            return [];
        }
        
        $lines = file(self::$activityFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $activities = [];
        
        // Get the last $limit lines
        $recentLines = array_slice($lines, -$limit);
        
        foreach (array_reverse($recentLines) as $line) {
            if (preg_match('/\[([^\]]+)\] ACTIVITY: (\{.*\})/', $line, $matches)) {
                $timestamp = $matches[1];
                $data = json_decode($matches[2], true);
                
                if ($data) {
                    $activities[] = [
                        'timestamp' => $timestamp,
                        'type' => $data['type'],
                        'description' => $data['description'],
                        'user_id' => $data['user_id'],
                        'user_name' => $data['user_name'],
                        'ip_address' => $data['ip_address']
                    ];
                }
            }
        }
        
        return $activities;
    }
    
    /**
     * Get formatted time difference
     *
     * @param string $timestamp Timestamp to calculate difference from
     * @return string Formatted time difference
     */
    public static function getTimeAgo($timestamp) {
        $time = strtotime($timestamp);
        $now = time();
        $diff = $now - $time;
        
        if ($diff < 60) {
            return "Il y a quelques secondes";
        } elseif ($diff < 3600) {
            $minutes = floor($diff / 60);
            return "Il y a {$minutes} minute" . ($minutes > 1 ? 's' : '');
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return "Il y a {$hours} heure" . ($hours > 1 ? 's' : '');
        } elseif ($diff < 172800) {
            return "Hier à " . date('H:i', $time);
        } else {
            return "Le " . date('d F Y', $time);
        }
    }
}