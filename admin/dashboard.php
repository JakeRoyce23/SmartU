<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$pdo = getConnection();

// Get overall statistics
$stats = [];

// Total users
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'student'");
$stats['students'] = $stmt->fetch()['total'];

// Total feedback
$stmt = $pdo->query("SELECT COUNT(*) as total FROM feedback");
$stats['feedback'] = $stmt->fetch()['total'];

// Pending analysis
$stmt = $pdo->query("SELECT COUNT(*) as total FROM feedback WHERE sentiment IS NULL");
$stats['pending'] = $stmt->fetch()['total'];

// Total courses
$stmt = $pdo->query("SELECT COUNT(*) as total FROM courses");
$stats['courses'] = $stmt->fetch()['total'];

// Sentiment breakdown
$stmt = $pdo->query("SELECT 
    SUM(CASE WHEN sentiment = 'positive' THEN 1 ELSE 0 END) as positive,
    SUM(CASE WHEN sentiment = 'neutral' THEN 1 ELSE 0 END) as neutral,
    SUM(CASE WHEN sentiment = 'negative' THEN 1 ELSE 0 END) as negative
    FROM feedback WHERE sentiment IS NOT NULL");
$sentiments = $stmt->fetch();

// Recent feedback
$stmt = $pdo->query("SELECT f.*, u.full_name, c.course_name 
    FROM feedback f 
    JOIN users u ON f.user_id = u.id 
    LEFT JOIN courses c ON f.course_id = c.id 
    ORDER BY f.created_at DESC LIMIT 10");
$recentFeedback = $stmt->fetchAll();

// Course popularity (most recommended)
$stmt = $pdo->query("SELECT c.course_name, c.course_code, COUNT(r.id) as rec_count 
    FROM courses c 
    LEFT JOIN recommendations r ON r.recommended_courses LIKE CONCAT('%\"course_id\":', c.id, '%')
    GROUP BY c.id 
    ORDER BY rec_count DESC 
    LIMIT 5");
$popularCourses = $stmt->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 style="margin-bottom: 2rem;">Admin Dashboard</h1>

<div class="grid" style="grid-template-columns: repeat(4, 1fr);">
    <div class="card stat-card">
        <div class="stat-value"><?= $stats['students'] ?></div>
        <div class="stat-label">Total Students</div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-value"><?= $stats['feedback'] ?></div>
        <div class="stat-label">Total Feedback</div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-value" style="color: var(--warning);"><?= $stats['pending'] ?></div>
        <div class="stat-label">Pending Analysis</div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-value"><?= $stats['courses'] ?></div>
        <div class="stat-label">Courses</div>
    </div>
</div>

<div class="grid grid-2" style="margin-top: 1rem;">
    <div class="card">
        <div class="card-header">Sentiment Overview</div>
        <?php 
        $total = ($sentiments['positive'] ?? 0) + ($sentiments['neutral'] ?? 0) + ($sentiments['negative'] ?? 0);
        ?>
        <?php if ($total > 0): ?>
            <div style="display: flex; gap: 2rem; margin-bottom: 1.5rem;">
                <div style="text-align: center;">
                    <div style="font-size: 2rem; font-weight: 700; color: var(--success);">
                        <?= $sentiments['positive'] ?? 0 ?>
                    </div>
                    <div class="text-muted">Positive</div>
                </div>
                <div style="text-align: center;">
                    <div style="font-size: 2rem; font-weight: 700; color: var(--warning);">
                        <?= $sentiments['neutral'] ?? 0 ?>
                    </div>
                    <div class="text-muted">Neutral</div>
                </div>
                <div style="text-align: center;">
                    <div style="font-size: 2rem; font-weight: 700; color: var(--danger);">
                        <?= $sentiments['negative'] ?? 0 ?>
                    </div>
                    <div class="text-muted">Negative</div>
                </div>
            </div>
            
            <div class="progress-bar" style="height: 24px; display: flex; overflow: hidden;">
                <div style="width: <?= round(($sentiments['positive'] / $total) * 100) ?>%; background: var(--success);"></div>
                <div style="width: <?= round(($sentiments['neutral'] / $total) * 100) ?>%; background: var(--warning);"></div>
                <div style="width: <?= round(($sentiments['negative'] / $total) * 100) ?>%; background: var(--danger);"></div>
            </div>
        <?php else: ?>
            <p class="text-muted">No analyzed feedback yet.</p>
        <?php endif; ?>
        
        <div class="mt-2">
            <a href="/admin/feedback.php" class="btn btn-primary">Analyze Feedback</a>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">Popular Courses</div>
        <?php if (count($popularCourses) > 0): ?>
            <?php foreach ($popularCourses as $index => $course): ?>
                <div class="flex justify-between items-center" style="padding: 0.75rem 0; border-bottom: 1px solid var(--border);">
                    <div>
                        <span style="color: var(--text-muted); margin-right: 0.5rem;">#<?= $index + 1 ?></span>
                        <strong><?= sanitize($course['course_code']) ?></strong>
                        - <?= sanitize($course['course_name']) ?>
                    </div>
                    <span class="badge" style="background: var(--primary); color: white;">
                        <?= $course['rec_count'] ?> recs
                    </span>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-muted">No recommendations yet.</p>
        <?php endif; ?>
        
        <div class="mt-2">
            <a href="/admin/courses.php" class="btn btn-secondary">Manage Courses</a>
        </div>
    </div>
</div>

<div class="card" style="margin-top: 1rem;">
    <div class="card-header flex justify-between items-center">
        <span>Recent Feedback</span>
        <a href="/admin/feedback.php" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 0.75rem;">View All</a>
    </div>
    <?php if (count($recentFeedback) > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Course</th>
                    <th style="width: 35%;">Feedback</th>
                    <th>Sentiment</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentFeedback as $fb): ?>
                    <tr>
                        <td><?= sanitize($fb['full_name']) ?></td>
                        <td><?= $fb['course_name'] ? sanitize($fb['course_name']) : '<span class="text-muted">General</span>' ?></td>
                        <td><?= sanitize(substr($fb['feedback_text'], 0, 60)) ?>...</td>
                        <td>
                            <?php if ($fb['sentiment']): ?>
                                <span class="badge badge-<?= $fb['sentiment'] ?>"><?= ucfirst($fb['sentiment']) ?></span>
                            <?php else: ?>
                                <span class="badge" style="background: var(--border);">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('M j', strtotime($fb['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text-muted text-center" style="padding: 2rem;">No feedback submitted yet.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
