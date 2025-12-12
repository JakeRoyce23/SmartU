<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../lib/sentiment-analyzer.php';
require_once __DIR__ . '/../lib/translator.php'; // <-- NEW

requireAdmin();

$pdo = getConnection();

// Handle analyze action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['analyze_id'])) {
    $feedbackId = (int)$_POST['analyze_id'];
    
    // Get feedback text
    $stmt = $pdo->prepare("SELECT feedback_text FROM feedback WHERE id = ?");
    $stmt->execute([$feedbackId]);
    $feedback = $stmt->fetch();
    
    if ($feedback) {
        // Translate Tagalog -> English
        $englishText = translateToEnglish($feedback['feedback_text']); // <-- NEW
        
        // Analyze sentiment
        $result = analyzeSentiment($englishText);
        
        // Update feedback with results
        $stmt = $pdo->prepare("UPDATE feedback SET sentiment = ?, confidence_score = ?, analyzed_at = NOW() WHERE id = ?");
        $stmt->execute([$result['sentiment'], $result['confidence'], $feedbackId]);
        
        setFlash('success', 'Feedback analyzed successfully!');
    }
    
    redirect('/admin/feedback.php');
}

// Handle analyze all action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['analyze_all'])) {
    $stmt = $pdo->query("SELECT id, feedback_text FROM feedback WHERE sentiment IS NULL");
    $pending = $stmt->fetchAll();
    
    $analyzed = 0;
    foreach ($pending as $fb) {

        // Translate Tagalog -> English
        $englishText = translateToEnglish($fb['feedback_text']); // <-- NEW

        // Analyze translated sentiment
        $result = analyzeSentiment($englishText);

        // Save
        $updateStmt = $pdo->prepare("UPDATE feedback SET sentiment = ?, confidence_score = ?, analyzed_at = NOW() WHERE id = ?");
        $updateStmt->execute([$result['sentiment'], $result['confidence'], $fb['id']]);
        $analyzed++;
    }
    
    setFlash('success', "Analyzed $analyzed feedback entries!");
    redirect('/admin/feedback.php');
}

// Get filter
$filter = $_GET['filter'] ?? 'all';

// Get feedback with filters
$sql = "SELECT f.*, u.full_name, u.email, c.course_name, c.course_code 
    FROM feedback f 
    JOIN users u ON f.user_id = u.id 
    LEFT JOIN courses c ON f.course_id = c.id";

if ($filter === 'pending') {
    $sql .= " WHERE f.sentiment IS NULL";
} elseif (in_array($filter, ['positive', 'neutral', 'negative'])) {
    $sql .= " WHERE f.sentiment = '$filter'";
}

$sql .= " ORDER BY f.created_at DESC";
$stmt = $pdo->query($sql);
$feedbackList = $stmt->fetchAll();

// Get counts for filters
$stmt = $pdo->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN sentiment IS NULL THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN sentiment = 'positive' THEN 1 ELSE 0 END) as positive,
    SUM(CASE WHEN sentiment = 'neutral' THEN 1 ELSE 0 END) as neutral,
    SUM(CASE WHEN sentiment = 'negative' THEN 1 ELSE 0 END) as negative
    FROM feedback");
$counts = $stmt->fetch();

$pageTitle = 'Manage Feedback';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex justify-between items-center" style="margin-bottom: 2rem;">
    <h1>Feedback Management</h1>
    <?php if ($counts['pending'] > 0): ?>
        <form method="POST" style="display: inline;">
            <input type="hidden" name="analyze_all" value="1">
            <button type="submit" class="btn btn-primary">
                Analyze All Pending (<?= $counts['pending'] ?>)
            </button>
        </form>
    <?php endif; ?>
</div>

<div class="card" style="margin-bottom: 1.5rem;">
    <div class="flex gap-2" style="flex-wrap: wrap;">
        <a href="?filter=all" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-secondary' ?>">
            All (<?= $counts['total'] ?>)
        </a>
        <a href="?filter=pending" class="btn <?= $filter === 'pending' ? 'btn-primary' : 'btn-secondary' ?>">
            Pending (<?= $counts['pending'] ?>)
        </a>
        <a href="?filter=positive" class="btn <?= $filter === 'positive' ? 'btn-primary' : 'btn-secondary' ?>">
            Positive (<?= $counts['positive'] ?>)
        </a>
        <a href="?filter=neutral" class="btn <?= $filter === 'neutral' ? 'btn-primary' : 'btn-secondary' ?>">
            Neutral (<?= $counts['neutral'] ?>)
        </a>
        <a href="?filter=negative" class="btn <?= $filter === 'negative' ? 'btn-primary' : 'btn-secondary' ?>">
            Negative (<?= $counts['negative'] ?>)
        </a>
    </div>
</div>

<div class="card">
    <?php if (count($feedbackList) > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Course</th>
                    <th style="width: 30%;">Feedback</th>
                    <th>Sentiment</th>
                    <th>Confidence</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($feedbackList as $fb): ?>
                    <tr>
                        <td>
                            <strong><?= sanitize($fb['full_name']) ?></strong><br>
                            <small class="text-muted"><?= sanitize($fb['email']) ?></small>
                        </td>
                        <td>
                            <?php if ($fb['course_name']): ?>
                                <small><?= sanitize($fb['course_code']) ?></small><br>
                                <?= sanitize($fb['course_name']) ?>
                            <?php else: ?>
                                <span class="text-muted">General</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div title="<?= sanitize($fb['feedback_text']) ?>">
                                <?= sanitize(substr($fb['feedback_text'], 0, 100)) ?>
                                <?= strlen($fb['feedback_text']) > 100 ? '...' : '' ?>
                            </div>
                        </td>
                        <td>
                            <?php if ($fb['sentiment']): ?>
                                <span class="badge badge-<?= $fb['sentiment'] ?>">
                                    <?= ucfirst($fb['sentiment']) ?>
                                </span>
                            <?php else: ?>
                                <span class="badge" style="background: var(--border);">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($fb['confidence_score']): ?>
                                <strong><?= round($fb['confidence_score'] * 100) ?>%</strong>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('M j, Y', strtotime($fb['created_at'])) ?></td>
                        <td>
                            <?php if (!$fb['sentiment']): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="analyze_id" value="<?= $fb['id'] ?>">
                                    <button type="submit" class="btn btn-primary" style="padding: 0.25rem 0.75rem; font-size: 0.75rem;">
                                        Analyze
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="analyze_id" value="<?= $fb['id'] ?>">
                                    <button type="submit" class="btn btn-secondary" style="padding: 0.25rem 0.75rem; font-size: 0.75rem;">
                                        Re-analyze
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text-muted text-center" style="padding: 2rem;">
            No feedback found for this filter.
        </p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
