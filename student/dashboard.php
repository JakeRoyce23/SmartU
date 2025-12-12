<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$pdo = getConnection();
$userId = $_SESSION['user_id'];

// Get user's feedback count
$stmt = $pdo->prepare("SELECT COUNT(*) as total, 
    SUM(CASE WHEN sentiment = 'positive' THEN 1 ELSE 0 END) as positive,
    SUM(CASE WHEN sentiment = 'neutral' THEN 1 ELSE 0 END) as neutral,
    SUM(CASE WHEN sentiment = 'negative' THEN 1 ELSE 0 END) as negative
    FROM feedback WHERE user_id = ?");
$stmt->execute([$userId]);
$feedbackStats = $stmt->fetch();

// Get recent feedback
$stmt = $pdo->prepare("SELECT f.*, c.course_name FROM feedback f 
    LEFT JOIN courses c ON f.course_id = c.id 
    WHERE f.user_id = ? ORDER BY f.created_at DESC LIMIT 5");
$stmt->execute([$userId]);
$recentFeedback = $stmt->fetchAll();

// Get recommendation count
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM recommendations WHERE user_id = ?");
$stmt->execute([$userId]);
$recCount = $stmt->fetch()['total'];

$pageTitle = 'Student Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 style="margin-bottom: 2rem;">Welcome, <?= sanitize($_SESSION['full_name']) ?>!</h1>

<div class="grid grid-3">
    <div class="card stat-card">
        <div class="stat-value"><?= $feedbackStats['total'] ?? 0 ?></div>
        <div class="stat-label">Total Feedback Submitted</div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-value" style="color: var(--success);"><?= $feedbackStats['positive'] ?? 0 ?></div>
        <div class="stat-label">Positive Feedback</div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-value" style="color: var(--warning);"><?= $recCount ?></div>
        <div class="stat-label">Course Recommendations</div>
    </div>
</div>

<div class="grid grid-2" style="margin-top: 1rem;">
    <div class="card">
        <div class="card-header flex justify-between items-center">
            <span>Quick Actions</span>
        </div>
        <div class="flex gap-2" style="flex-wrap: wrap;">
            <a href="/student/feedback.php" class="btn btn-primary">Submit Feedback</a>
            <a href="/student/recommender.php" class="btn btn-secondary">Get Course Recommendations</a>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">Sentiment Breakdown</div>
        <?php if ($feedbackStats['total'] > 0): ?>
            <?php 
            $total = $feedbackStats['total'];
            $posPercent = round(($feedbackStats['positive'] / $total) * 100);
            $neuPercent = round(($feedbackStats['neutral'] / $total) * 100);
            $negPercent = round(($feedbackStats['negative'] / $total) * 100);
            ?>
            <div style="margin-bottom: 1rem;">
                <div class="flex justify-between" style="margin-bottom: 0.25rem;">
                    <span>Positive</span>
                    <span><?= $posPercent ?>%</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?= $posPercent ?>%; background: var(--success);"></div>
                </div>
            </div>
            <div style="margin-bottom: 1rem;">
                <div class="flex justify-between" style="margin-bottom: 0.25rem;">
                    <span>Neutral</span>
                    <span><?= $neuPercent ?>%</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?= $neuPercent ?>%; background: var(--warning);"></div>
                </div>
            </div>
            <div>
                <div class="flex justify-between" style="margin-bottom: 0.25rem;">
                    <span>Negative</span>
                    <span><?= $negPercent ?>%</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?= $negPercent ?>%; background: var(--danger);"></div>
                </div>
            </div>
        <?php else: ?>
            <p class="text-muted">No feedback submitted yet.</p>
        <?php endif; ?>
    </div>
</div>

<div class="card" style="margin-top: 1rem;">
    <div class="card-header">Recent Feedback</div>
    <?php if (count($recentFeedback) > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Feedback</th>
                    <th>Course</th>
                    <th>Sentiment</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentFeedback as $fb): ?>
                    <tr>
                        <td><?= sanitize(substr($fb['feedback_text'], 0, 50)) ?>...</td>
                        <td><?= $fb['course_name'] ? sanitize($fb['course_name']) : 'General' ?></td>
                        <td>
                            <?php if ($fb['sentiment']): ?>
                                <span class="badge badge-<?= $fb['sentiment'] ?>"><?= ucfirst($fb['sentiment']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('M j, Y', strtotime($fb['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="mt-2">
            <a href="/student/feedback.php" class="text-muted">View all feedback →</a>
        </div>
    <?php else: ?>
        <p class="text-muted">No feedback submitted yet. <a href="/student/feedback.php">Submit your first feedback</a></p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
