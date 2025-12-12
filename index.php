<?php
require_once __DIR__ . '/includes/functions.php';

// Redirect logged in users to their dashboard
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('/admin/dashboard.php');
    } else {
        redirect('/student/dashboard.php');
    }
}

$pageTitle = 'Welcome';
require_once __DIR__ . '/includes/header.php';
?>

<div style="text-align: center; padding: 4rem 0;">
    <h1 style="font-size: 3rem; margin-bottom: 1rem; color: var(--primary);">Welcome to SmartU</h1>
    <p style="font-size: 1.25rem; color: var(--text-muted); max-width: 600px; margin: 0 auto 2rem;">
        Smart Academic Decision Making powered by Machine Learning. 
        Analyze feedback sentiment and get personalized course recommendations.
    </p>
    
    <div class="flex justify-center gap-2" style="justify-content: center;">
        <a href="/auth/register.php" class="btn btn-primary" style="padding: 1rem 2rem; font-size: 1rem;">
            Get Started
        </a>
        <a href="/auth/login.php" class="btn btn-secondary" style="padding: 1rem 2rem; font-size: 1rem;">
            Login
        </a>
    </div>
</div>

<div class="grid grid-2" style="margin-top: 2rem;">
    <div class="card">
        <div class="card-header">Sentiment Analysis</div>
        <p class="text-muted">
            Submit your academic feedback and our ML-powered system will analyze the sentiment 
            to help instructors understand student concerns and improve teaching effectiveness.
        </p>
    </div>
    
    <div class="card">
        <div class="card-header">Course Recommender</div>
        <p class="text-muted">
            Not sure which course to take? Enter your hobbies and personality traits, 
            and we'll recommend academic programs that match your interests.
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
