<?php
/**
 * Course Recommender using Cosine Similarity
 * 
 * This implements a content-based filtering approach using
 * TF-IDF-like scoring and cosine similarity for matching
 * student profiles with course characteristics.
 */

class CourseRecommender {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Get course recommendations based on user profile
     * 
     * @param array $profile ['hobbies' => string, 'personality' => array, 'preferences' => string]
     * @param int $limit Maximum number of recommendations
     * @return array Sorted array of recommendations with scores
     */
    public function recommend($profile, $limit = 5) {
        // Build user vector from profile
        $userTerms = $this->buildTermVector($profile);
        
        if (empty($userTerms)) {
            return [];
        }
        
        // Get all courses
        $stmt = $this->pdo->query("SELECT * FROM courses");
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $recommendations = [];
        
        foreach ($courses as $course) {
            // Build course vector
            $courseTerms = $this->buildCourseVector($course);
            
            // Calculate cosine similarity
            $similarity = $this->cosineSimilarity($userTerms, $courseTerms);
            
            if ($similarity > 0) {
                // Find matched terms for explanation
                $matchedTerms = $this->findMatchedTerms($userTerms, $courseTerms);
                
                $recommendations[] = [
                    'course' => $course,
                    'score' => round($similarity * 100, 2),
                    'matched_terms' => $matchedTerms
                ];
            }
        }
        
        // Sort by score descending
        usort($recommendations, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        
        return array_slice($recommendations, 0, $limit);
    }
    
    /**
     * Build term frequency vector from user profile
     */
    private function buildTermVector($profile) {
        $terms = [];
        
        // Process hobbies
        if (!empty($profile['hobbies'])) {
            $hobbies = $this->tokenize($profile['hobbies']);
            foreach ($hobbies as $hobby) {
                $terms[$hobby] = ($terms[$hobby] ?? 0) + 2; // Higher weight for explicit hobbies
            }
        }
        
        // Process personality traits
        if (!empty($profile['personality']) && is_array($profile['personality'])) {
            foreach ($profile['personality'] as $trait) {
                $trait = strtolower(trim($trait));
                $terms[$trait] = ($terms[$trait] ?? 0) + 1.5;
            }
        }
        
        // Process preferences
        if (!empty($profile['preferences'])) {
            $prefs = $this->tokenize($profile['preferences']);
            foreach ($prefs as $pref) {
                $terms[$pref] = ($terms[$pref] ?? 0) + 1;
            }
        }
        
        return $terms;
    }
    
    /**
     * Build term frequency vector from course data
     */
    private function buildCourseVector($course) {
        $terms = [];
        
        // Process keywords (highest weight)
        if (!empty($course['keywords'])) {
            $keywords = $this->tokenize($course['keywords']);
            foreach ($keywords as $keyword) {
                $terms[$keyword] = ($terms[$keyword] ?? 0) + 2;
            }
        }
        
        // Process personality traits
        if (!empty($course['personality_traits'])) {
            $traits = $this->tokenize($course['personality_traits']);
            foreach ($traits as $trait) {
                $terms[$trait] = ($terms[$trait] ?? 0) + 1.5;
            }
        }
        
        // Process hobbies
        if (!empty($course['hobbies'])) {
            $hobbies = $this->tokenize($course['hobbies']);
            foreach ($hobbies as $hobby) {
                $terms[$hobby] = ($terms[$hobby] ?? 0) + 1.5;
            }
        }
        
        // Process description (lower weight)
        if (!empty($course['description'])) {
            $desc = $this->tokenize($course['description']);
            foreach ($desc as $word) {
                $terms[$word] = ($terms[$word] ?? 0) + 0.5;
            }
        }
        
        return $terms;
    }
    
    /**
     * Tokenize and normalize text
     */
    private function tokenize($text) {
        // Convert to lowercase
        $text = strtolower($text);
        
        // Split by comma, space, or other delimiters
        $tokens = preg_split('/[\s,;]+/', $text);
        
        // Filter and clean
        $tokens = array_map('trim', $tokens);
        $tokens = array_filter($tokens, function($token) {
            return strlen($token) > 2 && !in_array($token, $this->getStopWords());
        });
        
        return $tokens;
    }
    
    /**
     * Calculate cosine similarity between two term vectors
     */
    private function cosineSimilarity($vectorA, $vectorB) {
        $dotProduct = 0;
        $magnitudeA = 0;
        $magnitudeB = 0;
        
        // Get all unique terms
        $allTerms = array_unique(array_merge(array_keys($vectorA), array_keys($vectorB)));
        
        foreach ($allTerms as $term) {
            $a = $vectorA[$term] ?? 0;
            $b = $vectorB[$term] ?? 0;
            
            // Fuzzy matching for partial terms
            if ($a == 0) {
                foreach ($vectorA as $termA => $valA) {
                    if (strpos($term, $termA) !== false || strpos($termA, $term) !== false) {
                        $a = $valA * 0.8; // Partial match penalty
                        break;
                    }
                }
            }
            if ($b == 0) {
                foreach ($vectorB as $termB => $valB) {
                    if (strpos($term, $termB) !== false || strpos($termB, $term) !== false) {
                        $b = $valB * 0.8;
                        break;
                    }
                }
            }
            
            $dotProduct += $a * $b;
            $magnitudeA += $a * $a;
            $magnitudeB += $b * $b;
        }
        
        $magnitudeA = sqrt($magnitudeA);
        $magnitudeB = sqrt($magnitudeB);
        
        if ($magnitudeA == 0 || $magnitudeB == 0) {
            return 0;
        }
        
        return $dotProduct / ($magnitudeA * $magnitudeB);
    }
    
    /**
     * Find terms that matched between user and course
     */
    private function findMatchedTerms($userTerms, $courseTerms) {
        $matched = [];
        
        foreach ($userTerms as $userTerm => $weight) {
            // Exact match
            if (isset($courseTerms[$userTerm])) {
                $matched[] = $userTerm;
                continue;
            }
            
            // Fuzzy match
            foreach ($courseTerms as $courseTerm => $cWeight) {
                if (strpos($courseTerm, $userTerm) !== false || 
                    strpos($userTerm, $courseTerm) !== false) {
                    $matched[] = $userTerm;
                    break;
                }
            }
        }
        
        return array_unique($matched);
    }
    
    /**
     * Common stop words to ignore
     */
    private function getStopWords() {
        return [
            'the', 'and', 'for', 'are', 'but', 'not', 'you', 'all',
            'can', 'had', 'her', 'was', 'one', 'our', 'out', 'has',
            'have', 'been', 'were', 'they', 'this', 'with', 'that',
            'from', 'will', 'what', 'when', 'who', 'how', 'its'
        ];
    }
}

/**
 * Helper function for quick course recommendations
 */
function getRecommendations($pdo, $hobbies, $personality, $preferences, $limit = 5) {
    $recommender = new CourseRecommender($pdo);
    
    return $recommender->recommend([
        'hobbies' => $hobbies,
        'personality' => $personality,
        'preferences' => $preferences
    ], $limit);
}
