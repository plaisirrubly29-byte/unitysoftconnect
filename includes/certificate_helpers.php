<?php
/**
 * Helper functions for certificate generation
 */

/**
 * Generate a unique certificate code
 * @return string Unique certificate code
 */
function generateCertificateCode() {
    $prefix = 'CERT';
    $timestamp = date('YmdHis');
    $random = strtoupper(substr(md5(uniqid()), 0, 6));
    return $prefix . $timestamp . $random;
}

/**
 * Calculate average quiz score for a user in a course
 * @param PDO $pdo Database connection
 * @param int $user_id User ID
 * @param int $course_id Course ID
 * @return float Average score or 0 if no quizzes
 */
function calculateAverageQuizScore($pdo, $user_id, $course_id) {
    try {
        // Get all quiz IDs for this course
        $stmt = $pdo->prepare("
            SELECT q.id 
            FROM course_quizzes q 
            WHERE q.course_id = ? AND q.is_active = 1
        ");
        $stmt->execute([$course_id]);
        $quizzes = $stmt->fetchAll();
        
        if (empty($quizzes)) {
            return 0;
        }
        
        $totalScore = 0;
        $quizCount = 0;
        
        // For each quiz, get the best attempt score
        foreach ($quizzes as $quiz) {
            $stmt = $pdo->prepare("
                SELECT MAX(score / max_score) as best_score
                FROM quiz_attempts 
                WHERE user_id = ? AND quiz_id = ? AND completed_at IS NOT NULL
            ");
            $stmt->execute([$user_id, $quiz['id']]);
            $result = $stmt->fetch();
            
            if ($result && $result['best_score'] !== null) {
                $totalScore += $result['best_score'];
                $quizCount++;
            }
        }
        
        return $quizCount > 0 ? round(($totalScore / $quizCount) * 100, 2) : 0;
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Check if user has completed all required content for a course
 * @param PDO $pdo Database connection
 * @param int $user_id User ID
 * @param int $course_id Course ID
 * @return bool True if completed, false otherwise
 */
function isCourseCompleted($pdo, $user_id, $course_id) {
    try {
        // Check if course has any content
        $stmt = $pdo->prepare("SELECT COUNT(*) as content_count FROM course_contents WHERE course_id = ?");
        $stmt->execute([$course_id]);
        $contentCount = $stmt->fetch()['content_count'];
        
        // If no content, consider course as completed
        if ($contentCount == 0) {
            return true;
        }
        
        // For simplicity, we'll consider the course completed if the user has passed all quizzes
        // In a real application, you might want to track content viewing
        
        // Count total active quizzes for this course
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as quiz_count 
            FROM course_quizzes 
            WHERE course_id = ? AND is_active = 1
        ");
        $stmt->execute([$course_id]);
        $quizCount = $stmt->fetch()['quiz_count'];
        
        // If no quizzes, consider course as completed
        if ($quizCount == 0) {
            return true;
        }
        
        // Count quizzes passed by the user (assuming 70% is passing)
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT qa.quiz_id) as passed_count
            FROM quiz_attempts qa
            JOIN course_quizzes cq ON qa.quiz_id = cq.id
            WHERE qa.user_id = ? 
            AND cq.course_id = ? 
            AND cq.is_active = 1
            AND (qa.score / qa.max_score) >= 0.7
            AND qa.completed_at IS NOT NULL
        ");
        $stmt->execute([$user_id, $course_id]);
        $passedCount = $stmt->fetch()['passed_count'];
        
        return $passedCount >= $quizCount;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get signature information
 * @param PDO $pdo Database connection
 * @param string $user_type Type of user (instructor, ceo)
 * @return array Signature information or null
 */
function getSignatureInfo($pdo, $user_type) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM electronic_signatures WHERE user_type = ?");
        $stmt->execute([$user_type]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}
?>