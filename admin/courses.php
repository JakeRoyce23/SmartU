<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$pdo = getConnection();

// Handle add/edit course
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $courseId = $_POST['course_id'] ?? null;
    $courseCode = sanitize($_POST['course_code'] ?? '');
    $courseName = sanitize($_POST['course_name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $keywords = sanitize($_POST['keywords'] ?? '');
    $personalityTraits = sanitize($_POST['personality_traits'] ?? '');
    $hobbies = sanitize($_POST['hobbies'] ?? '');
    
    if (empty($courseCode) || empty($courseName)) {
        setFlash('error', 'Course code and name are required.');
    } else {
        if ($courseId) {
            // Update
            $stmt = $pdo->prepare("UPDATE courses SET course_code = ?, course_name = ?, description = ?, keywords = ?, personality_traits = ?, hobbies = ? WHERE id = ?");
            $stmt->execute([$courseCode, $courseName, $description, $keywords, $personalityTraits, $hobbies, $courseId]);
            setFlash('success', 'Course updated successfully!');
        } else {
            // Insert
            $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, description, keywords, personality_traits, hobbies) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$courseCode, $courseName, $description, $keywords, $personalityTraits, $hobbies]);
            setFlash('success', 'Course added successfully!');
        }
        redirect('/admin/courses.php');
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $courseId = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->execute([$courseId]);
    setFlash('success', 'Course deleted successfully!');
    redirect('/admin/courses.php');
}

// Get course for editing
$editCourse = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editCourse = $stmt->fetch();
}

// Get all courses
$stmt = $pdo->query("SELECT * FROM courses ORDER BY course_code");
$courses = $stmt->fetchAll();

$pageTitle = 'Manage Courses';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 style="margin-bottom: 2rem;">Course Management</h1>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header"><?= $editCourse ? 'Edit Course' : 'Add New Course' ?></div>
        <form method="POST">
            <?php if ($editCourse): ?>
                <input type="hidden" name="course_id" value="<?= $editCourse['id'] ?>">
            <?php endif; ?>
            
            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label" for="course_code">Course Code</label>
                    <input type="text" id="course_code" name="course_code" class="form-control" 
                        value="<?= sanitize($editCourse['course_code'] ?? '') ?>" required
                        placeholder="e.g., BSCS">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="course_name">Course Name</label>
                    <input type="text" id="course_name" name="course_name" class="form-control" 
                        value="<?= sanitize($editCourse['course_name'] ?? '') ?>" required
                        placeholder="e.g., Bachelor of Science in Computer Science">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="description">Description</label>
                <textarea id="description" name="description" class="form-control" rows="2"
                    placeholder="Brief description of the course"><?= sanitize($editCourse['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="keywords">Keywords (comma-separated)</label>
                <input type="text" id="keywords" name="keywords" class="form-control" 
                    value="<?= sanitize($editCourse['keywords'] ?? '') ?>"
                    placeholder="e.g., programming, software, algorithms">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="personality_traits">Personality Traits (comma-separated)</label>
                <input type="text" id="personality_traits" name="personality_traits" class="form-control" 
                    value="<?= sanitize($editCourse['personality_traits'] ?? '') ?>"
                    placeholder="e.g., analytical, creative, patient">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="hobbies">Related Hobbies (comma-separated)</label>
                <input type="text" id="hobbies" name="hobbies" class="form-control" 
                    value="<?= sanitize($editCourse['hobbies'] ?? '') ?>"
                    placeholder="e.g., coding, gaming, puzzles">
            </div>
            
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <?= $editCourse ? 'Update Course' : 'Add Course' ?>
                </button>
                <?php if ($editCourse): ?>
                    <a href="/admin/courses.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <div class="card">
        <div class="card-header">Course Matching Tips</div>
        <div class="text-muted">
            <p style="margin-bottom: 1rem;">
                <strong>Keywords:</strong> Terms related to the course content and career paths.
            </p>
            <p style="margin-bottom: 1rem;">
                <strong>Personality Traits:</strong> Traits that typically succeed in this field.
            </p>
            <p>
                <strong>Hobbies:</strong> Activities that align with the course material.
            </p>
            <hr style="margin: 1rem 0; border: none; border-top: 1px solid var(--border);">
            <p>
                The recommender system uses these fields to match students based on their interests and personality.
            </p>
        </div>
    </div>
</div>

<div class="card" style="margin-top: 1.5rem;">
    <div class="card-header">All Courses (<?= count($courses) ?>)</div>
    <?php if (count($courses) > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Keywords</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($courses as $course): ?>
                    <tr>
                        <td><strong><?= sanitize($course['course_code']) ?></strong></td>
                        <td><?= sanitize($course['course_name']) ?></td>
                        <td>
                            <small class="text-muted">
                                <?= sanitize(substr($course['keywords'], 0, 50)) ?>
                                <?= strlen($course['keywords']) > 50 ? '...' : '' ?>
                            </small>
                        </td>
                        <td>
                            <div class="flex gap-1">
                                <a href="?edit=<?= $course['id'] ?>" class="btn btn-secondary" style="padding: 0.25rem 0.75rem; font-size: 0.75rem;">
                                    Edit
                                </a>
                                <a href="?delete=<?= $course['id'] ?>" class="btn btn-danger" style="padding: 0.25rem 0.75rem; font-size: 0.75rem;"
                                    onclick="return confirm('Are you sure you want to delete this course?')">
                                    Delete
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text-muted text-center" style="padding: 2rem;">No courses found. Add your first course above.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
