<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$pdo = getConnection();
$userId = $_SESSION['user_id'];

// Get courses for dropdown
$stmt = $pdo->query("SELECT id, course_code, course_name FROM courses ORDER BY course_name");
$courses = $stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedbackText = sanitize($_POST['feedback_text'] ?? '');
    $courseId = $_POST['course_id'] ?? null;
    
    if (empty($feedbackText)) {
        setFlash('error', 'Please enter your feedback.');
    } else {
        $courseId = $courseId ? (int)$courseId : null;
        
        $stmt = $pdo->prepare("INSERT INTO feedback (user_id, course_id, feedback_text) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $courseId, $feedbackText]);
        
        setFlash('success', 'Feedback submitted successfully! It will be analyzed shortly.');
        redirect('/student/feedback.php');
    }
}

// Get user's feedback
$stmt = $pdo->prepare("SELECT f.*, c.course_name, c.course_code FROM feedback f 
    LEFT JOIN courses c ON f.course_id = c.id 
    WHERE f.user_id = ? ORDER BY f.created_at DESC");
$stmt->execute([$userId]);
$feedbackList = $stmt->fetchAll();

$pageTitle = 'My Feedback';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 style="margin-bottom: 2rem;">Student Feedback</h1>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">Submit New Feedback</div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label" for="course_id">Course (Optional)</label>
                <select id="course_id" name="course_id" class="form-control">
                    <option value="">General Feedback</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?= $course['id'] ?>">
                            <?= sanitize($course['course_code']) ?> - <?= sanitize($course['course_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="feedback_text">Your Feedback</label>
                <textarea id="feedback_text" name="feedback_text" class="form-control" 
                    placeholder="Share your thoughts, concerns, or suggestions about your academic experience..."
                    required></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Submit Feedback</button>
        </form>
    </div>
    
    <div class="card">
        <div class="card-header">How It Works</div>
        <div style="color: var(--text-muted);">
            <p style="margin-bottom: 1rem;">
                <strong>1. Submit your feedback</strong><br>
                Share your thoughts about courses, instructors, or your academic experience.
            </p>
            <p style="margin-bottom: 1rem;">
                <strong>2. AI Analysis</strong><br>
                Our ML-powered system analyzes the sentiment of your feedback.
            </p>
            <p>
                <strong>3. Results</strong><br>
                View the sentiment analysis results: Positive, Neutral, or Negative with confidence scores.
            </p>
        </div>
    </div>
</div>

<div class="card" style="margin-top: 1.5rem;">
    <div class="card-header">My Feedback History</div>
    <?php if (count($feedbackList) > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40%;">Feedback</th>
                    <th>Course</th>
                    <th>Sentiment</th>
                    <th>Confidence</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($feedbackList as $fb): ?>
                    <tr>
                        <td>
                            <div title="<?= sanitize($fb['feedback_text']) ?>">
                                <?= sanitize(substr($fb['feedback_text'], 0, 80)) ?>
                                <?= strlen($fb['feedback_text']) > 80 ? '...' : '' ?>
                            </div>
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
                            <?php if ($fb['sentiment']): ?>
                                <span class="badge badge-<?= $fb['sentiment'] ?>">
                                    <?= ucfirst($fb['sentiment']) ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted">Pending analysis</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($fb['confidence_score']): ?>
                                <?= round($fb['confidence_score'] * 100) ?>%
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('M j, Y', strtotime($fb['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text-muted text-center" style="padding: 2rem;">
            You haven't submitted any feedback yet. Use the form above to share your thoughts!
        </p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
