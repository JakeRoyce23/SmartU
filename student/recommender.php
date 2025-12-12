<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$pdo = getConnection();
$userId = $_SESSION['user_id'];

// Personality trait options
$personalityOptions = [
    'analytical' => 'Analytical',
    'creative' => 'Creative',
    'practical' => 'Practical',
    'social' => 'Social',
    'patient' => 'Patient',
    'organized' => 'Organized',
    'empathetic' => 'Empathetic',
    'curious' => 'Curious',
    'ambitious' => 'Ambitious',
    'detail-oriented' => 'Detail-Oriented'
];

$recommendations = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hobbies = sanitize($_POST['hobbies'] ?? '');
    $personality = $_POST['personality'] ?? [];
    $preferences = sanitize($_POST['preferences'] ?? '');
    
    if (empty($hobbies) && empty($personality)) {
        setFlash('error', 'Please enter at least your hobbies or select personality traits.');
    } else {
        // Store the recommendation request
        $personalityStr = implode(',', $personality);
        
        // Get all courses
        $stmt = $pdo->query("SELECT * FROM courses");
        $courses = $stmt->fetchAll();
        
        // Calculate similarity scores
        $recommendations = [];
        $userKeywords = array_merge(
            array_map('trim', explode(',', strtolower($hobbies))),
            array_map('strtolower', $personality),
            array_map('trim', explode(',', strtolower($preferences)))
        );
        $userKeywords = array_filter($userKeywords);
        
        foreach ($courses as $course) {
            $courseKeywords = array_merge(
                array_map('trim', explode(',', strtolower($course['keywords']))),
                array_map('trim', explode(',', strtolower($course['personality_traits']))),
                array_map('trim', explode(',', strtolower($course['hobbies'])))
            );
            
            // Calculate match score
            $matches = 0;
            $matchedTerms = [];
            foreach ($userKeywords as $userWord) {
                foreach ($courseKeywords as $courseWord) {
                    if (strpos($courseWord, $userWord) !== false || strpos($userWord, $courseWord) !== false) {
                        $matches++;
                        $matchedTerms[] = $userWord;
                        break;
                    }
                }
            }
            
            $score = count($userKeywords) > 0 ? ($matches / count($userKeywords)) * 100 : 0;
            
            if ($score > 0) {
                $recommendations[] = [
                    'course' => $course,
                    'score' => $score,
                    'matched_terms' => array_unique($matchedTerms)
                ];
            }
        }
        
        // Sort by score
        usort($recommendations, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        
        // Take top 5
        $recommendations = array_slice($recommendations, 0, 5);
        
        // Save recommendation to database
        if (count($recommendations) > 0) {
            $recData = json_encode(array_map(function($r) {
                return ['course_id' => $r['course']['id'], 'score' => $r['score']];
            }, $recommendations));
            
            $stmt = $pdo->prepare("INSERT INTO recommendations (user_id, hobbies, personality_traits, preferences, recommended_courses) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $hobbies, $personalityStr, $preferences, $recData]);
        }
    }
}

// Get past recommendations
$stmt = $pdo->prepare("SELECT * FROM recommendations WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$userId]);
$pastRecs = $stmt->fetchAll();

$pageTitle = 'Course Recommender';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 style="margin-bottom: 2rem;">Course Recommender</h1>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">Find Your Perfect Course</div>
        <p class="text-muted mb-2">Tell us about yourself and we'll recommend courses that match your interests and personality.</p>
        
        <form method="POST">
            <div class="form-group">
                <label class="form-label" for="hobbies">Your Hobbies & Interests</label>
                <input type="text" id="hobbies" name="hobbies" class="form-control" 
                    placeholder="e.g., coding, gaming, reading, sports, art" 
                    value="<?= sanitize($_POST['hobbies'] ?? '') ?>">
                <small class="text-muted">Separate multiple hobbies with commas</small>
            </div>
            
            <div class="form-group">
                <label class="form-label">Your Personality Traits</label>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.5rem;">
                    <?php foreach ($personalityOptions as $value => $label): ?>
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" name="personality[]" value="<?= $value ?>"
                                <?= in_array($value, $_POST['personality'] ?? []) ? 'checked' : '' ?>>
                            <?= $label ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="preferences">Additional Preferences (Optional)</label>
                <textarea id="preferences" name="preferences" class="form-control" rows="3"
                    placeholder="Any other preferences or career goals..."><?= sanitize($_POST['preferences'] ?? '') ?></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Get Recommendations</button>
        </form>
    </div>
    
    <div>
        <?php if ($recommendations !== null): ?>
            <div class="card">
                <div class="card-header">Recommended Courses</div>
                <?php if (count($recommendations) > 0): ?>
                    <?php foreach ($recommendations as $rec): ?>
                        <div style="padding: 1rem; border-bottom: 1px solid var(--border);">
                            <div class="flex justify-between items-center">
                                <div>
                                    <strong><?= sanitize($rec['course']['course_code']) ?></strong>
                                    <h3 style="margin: 0.25rem 0;"><?= sanitize($rec['course']['course_name']) ?></h3>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 1.5rem; font-weight: 700; color: var(--primary);">
                                        <?= round($rec['score']) ?>%
                                    </div>
                                    <small class="text-muted">Match</small>
                                </div>
                            </div>
                            <p class="text-muted" style="font-size: 0.875rem; margin: 0.5rem 0;">
                                <?= sanitize($rec['course']['description']) ?>
                            </p>
                            <div style="margin-top: 0.5rem;">
                                <small class="text-muted">Matched: </small>
                                <?php foreach ($rec['matched_terms'] as $term): ?>
                                    <span class="badge" style="background: var(--bg); color: var(--text);">
                                        <?= sanitize($term) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center" style="padding: 2rem;">
                        No matching courses found. Try adding more hobbies or selecting different personality traits.
                    </p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header">How It Works</div>
                <div style="color: var(--text-muted);">
                    <p style="margin-bottom: 1rem;">
                        <strong>1. Share Your Interests</strong><br>
                        Enter your hobbies, personality traits, and preferences.
                    </p>
                    <p style="margin-bottom: 1rem;">
                        <strong>2. ML Matching</strong><br>
                        Our system uses similarity scoring to match your profile with course characteristics.
                    </p>
                    <p>
                        <strong>3. Get Recommendations</strong><br>
                        Receive personalized course recommendations ranked by compatibility.
                    </p>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (count($pastRecs) > 0): ?>
            <div class="card" style="margin-top: 1rem;">
                <div class="card-header">Recent Searches</div>
                <?php foreach ($pastRecs as $rec): ?>
                    <div style="padding: 0.75rem 0; border-bottom: 1px solid var(--border);">
                        <small class="text-muted"><?= date('M j, Y', strtotime($rec['created_at'])) ?></small>
                        <div>
                            <strong>Hobbies:</strong> <?= sanitize($rec['hobbies']) ?: 'None' ?><br>
                            <strong>Traits:</strong> <?= sanitize($rec['personality_traits']) ?: 'None' ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
