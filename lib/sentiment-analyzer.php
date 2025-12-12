<?php
/**
 * Advanced Keyword-based Sentiment Analyzer (with curse words + Tagalog compatible).
 */
class SentimentAnalyzer
{
    // ------------------------------------------------------------
    // POSITIVE WORDS (expanded more + Tagalog)
    // ------------------------------------------------------------
    private $positiveWords = [
        // Strong positive (3)
        'excellent' => 3, 'amazing' => 3, 'outstanding' => 3, 'fantastic' => 3,
        'wonderful' => 3, 'brilliant' => 3, 'superb' => 3, 'exceptional' => 3,
        'love' => 3, 'best' => 3, 'perfect' => 3, 'awesome' => 3, 'phenomenal' => 3,
        'spectacular' => 3, 'incredible' => 3, 'remarkable' => 3, 'mindblowing' => 3,
        'astounding' => 3, 'flawless' => 3, 'impeccable' => 3, 'delightful' => 3,
        'superior' => 3, 'marvelous' => 3, 'terrific' => 3, 'fabulous' => 3,

        // ⭐ TAGALOG Strong Positive
        'napakaganda' => 3, 'napakahusay' => 3, 'kahanga-hanga' => 3, 'kamangha-mangha' => 3,
        'panalo' => 3, 'thebest' => 3, 'petmalu' => 3, 'astig' => 3, 'lodi' => 3, 'solid' => 3,
        'malupet' => 3, 'swerte' => 3, 'magaling' => 3, 'hanep' => 3, 'bongga' => 3,
        'super ganda' => 3, 'ang ganda' => 3,

        // Moderate positive (2)
        'great' => 2, 'good' => 2, 'nice' => 2, 'helpful' => 2, 'useful' => 2,
        'interesting' => 2, 'enjoy' => 2, 'enjoyed' => 2, 'impressed' => 2,
        'recommend' => 2, 'valuable' => 2, 'effective' => 2, 'clear' => 2,
        'engaging' => 2, 'informative' => 2, 'thank' => 2, 'thanks' => 2,
        'appreciate' => 2, 'pleased' => 2, 'happy' => 2, 'satisfied' => 2,
        'learned' => 2, 'improved' => 2, 'better' => 2, 'efficient' => 2,
        'supportive' => 2, 'friendly' => 2, 'professional' => 2, 'clean' => 2,
        'affordable' => 2, 'comfortable' => 2, 'reliable' => 2,
        'positive' => 2, 'strong' => 2, 'bright' => 2, 'productive' => 2,

        // ⭐ TAGALOG Moderate Positive
        'maganda' => 2, 'maayos' => 2, 'mabait' => 2, 'swak' => 2, 'sulit' => 2,
        'nakakatulong' => 2, 'nakakaenjoy' => 2, 'nabighani' => 2, 'natutuwa' => 2,
        'masaya' => 2, 'ayos' => 2, 'sakto lang' => 2, 'tama lang' => 2,
        'nagustuhan' => 2, 'malinis' => 2, 'komportable' => 2, 'mura' => 2,
        'maasahan' => 2, 'bet' => 2, 'gusto' => 2,

        // Mild positive (1)
        'okay' => 1, 'fine' => 1, 'decent' => 1, 'fair' => 1, 'acceptable' => 1,
        'adequate' => 1, 'reasonable' => 1, 'like' => 1, 'liked' => 1,
        'simple' => 1, 'easy' => 1, 'smooth' => 1, 'cool' => 1, 'pleasant' => 1,
        'satisfying' => 1, 'calm' => 1, 'relaxed' => 1, 'gentle' => 1,
        'safe' => 1, 'usable' => 1, 'practical' => 1, 'stable' => 1,

        // ⭐ TAGALOG Mild Positive
        'pwede' => 1, 'pwede na' => 1, 'ayos lang' => 1, 'ok lang' => 1,
        'medyo maganda' => 1, 'sakto' => 1, 'tama' => 1, 'simple lang' => 1,
    ];

    // ------------------------------------------------------------
    // NEGATIVE WORDS (expanded + Tagalog curse words)
    // ------------------------------------------------------------
    private $negativeWords = [
        // Strong negative (3)
        'terrible' => 3, 'awful' => 3, 'horrible' => 3, 'worst' => 3, 'hate' => 3,
        'disaster' => 3, 'waste' => 3, 'useless' => 3, 'pathetic' => 3,
        'disgusting' => 3, 'unacceptable' => 3, 'garbage' => 3, 'trash' => 3,
        'appalling' => 3, 'dreadful' => 3, 'atrocious' => 3, 'horrendous' => 3,

        // ⭐ English Curse Words
        'fuck' => 3, 'fucked' => 3, 'fucking' => 3, 'fuckup' => 3,
        'bullshit' => 3, 'shit' => 3, 'shitty' => 3,
        'dumbass' => 3, 'jackass' => 3, 'asshole' => 3,
        'bastard' => 3, 'crap' => 3, 'piss' => 3, 'pissed' => 3, 'pissing' => 3,
        'wtf' => 3,

        // ⭐ TAGALOG Strong Negative / Curse
        'gago' => 3, 'tanga' => 3, 'bobo' => 3, 'ulol' => 3, 'bwisit' => 3, 'buwisit' => 3,
        'putangina' => 3, 'puta' => 3, 'pakshet' => 3, 'leche' => 3, 'hinayupak' => 3,
        'peste' => 3, 'tarantado' => 3, 'ogag' => 3, 'demonyo' => 3,
        'walang kwenta' => 3, 'walang silbi' => 3, 'kupal' => 3, 'tangina mo' => 3,

        // Moderate negative (2)
        'bad' => 2, 'poor' => 2, 'boring' => 2, 'difficult' => 2, 'confusing' => 2,
        'disappointed' => 2, 'disappointing' => 2, 'frustrating' => 2, 'annoying' => 2,
        'unhelpful' => 2, 'unclear' => 2, 'problem' => 2, 'problems' => 2, 'issue' => 2,
        'wrong' => 2, 'fail' => 2, 'failed' => 2, 'struggling' => 2, 'hard' => 2,
        'slow' => 2, 'complicated' => 2, 'dislike' => 2, 'annoyed' => 2, 'glitch' => 2,
        'buggy' => 2, 'laggy' => 2, 'dirty' => 2, 'unsafe' => 2, 'unfriendly' => 2,
        'rude' => 2, 'expensive' => 2, 'stressful' => 2, 'unreliable' => 2,

        // ⭐ TAGALOG Moderate Negative
        'pangit' => 2, 'mahirap' => 2, 'nakakainis' => 2, 'badtrip' => 2, 'nakakabadtrip' => 2,
        'mabagal' => 2, 'malabo' => 2, 'loko' => 2, 'sinungaling' => 2,
        'mahal' => 2, 'madumi' => 2, 'nakakairita' => 2, 'sakit sa ulo' => 2,
        'kulang' => 2, 'bitin' => 2, 'malas' => 2,

        // ⭐ English moderate curse
        'stupid' => 2, 'idiot' => 2, 'idiotic' => 2, 'moron' => 2,
        'loser' => 2, 'jerk' => 2, 'crappy' => 2, 'screw' => 2, 'screwed' => 2,
        'damn' => 2, 'dammit' => 2, 'hell' => 2, 'ugh' => 2,

        // Mild negative (1)
        'not' => 1, 'no' => 1, 'never' => 1, 'lacks' => 1, 'missing' => 1, 'needs' => 1,
        'could' => 1, 'should' => 1, 'would' => 1, 'improve' => 1,
        'less' => 1, 'weak' => 1, 'incomplete' => 1, 'slowish' => 1, 'barely' => 1,

        // ⭐ Tagalog mild negative
        'hindi maganda' => 1, 'di maganda' => 1, 'konti' => 1, 'medyo pangit' => 1,
        'meh' => 1, 'wala masyado' => 1, 'kulang pa' => 1,
    ];

    // ------------------------------------------------------------
    // NEGATION WORDS (expanded Tagalog + English)
    // ------------------------------------------------------------
    private $negationWords = [
        'not', 'no', 'never', 'neither', 'nobody', 'nothing', 'nowhere', 'none',
        "n't", 'cannot', "can't", "won't", "wouldn't", "shouldn't",
        "couldn't", "didn't", "doesn't", "isn't", "aren't", "wasn't", "weren't",

        // ⭐ Tagalog negators
        'hindi', 'di', 'wala', 'walang', 'hindinaman', 'di naman', 'never pa',
    ];

    // ------------------------------------------------------------
    // INTENSIFIERS (expanded Tagalog + English)
    // ------------------------------------------------------------
    private $intensifiers = [
        'very' => 1.5, 'really' => 1.5, 'extremely' => 2, 'absolutely' => 2,
        'completely' => 1.75, 'totally' => 1.75, 'highly' => 1.5, 'so' => 1.5,
        'too' => 1.25, 'quite' => 1.25, 'rather' => 1.25, 'somewhat' => 0.75,
        'slightly' => 0.5, 'barely' => 0.5, 'hardly' => 0.5, 'significantly' => 1.8,
        'deeply' => 1.7, 'strongly' => 1.6, 'massively' => 1.9,

        // ⭐ Tagalog intensifiers
        'sobrang' => 1.8, 'sobra' => 1.7, 'grabe' => 2, 'napaka' => 2, 'super' => 1.8,
        'ang' => 1.4, 'masyado' => 1.5, 'todo' => 1.8, 'totoong' => 1.6,
        'malupet' => 1.7,
    ];

    // ------------------------------------------------------------
    // ANALYZER LOGIC (same as your original, untouched)
    // ------------------------------------------------------------
    public function analyze($text)
    {
        $text = strtolower($text);
        $text = preg_replace('/[^\w\s\']/', ' ', $text);

        $words = preg_split('/\s+/', $text);
        $words = array_filter($words);

        $positiveScore = 0;
        $negativeScore = 0;
        $wordCount = count($words);

        if ($wordCount === 0) {
            return [
                'sentiment' => 'neutral',
                'confidence' => 0.5,
                'scores' => ['positive' => 0, 'negative' => 0, 'neutral' => 1],
            ];
        }

        $negateNext = false;
        $intensifier = 1;

        for ($i = 0; $i < count($words); ++$i) {
            $word = $words[$i];

            // Negation
            if (in_array($word, $this->negationWords)) {
                $negateNext = true;
                continue;
            }

            // Intensifier
            if (isset($this->intensifiers[$word])) {
                $intensifier = $this->intensifiers[$word];
                continue;
            }

            // Positive
            if (isset($this->positiveWords[$word])) {
                $score = $this->positiveWords[$word] * $intensifier;

                if ($negateNext) {
                    $negativeScore += $score;
                    $negateNext = false;
                } else {
                    $positiveScore += $score;
                }
            }

            // Negative
            elseif (isset($this->negativeWords[$word])) {
                $score = $this->negativeWords[$word] * $intensifier;

                if ($negateNext) {
                    $positiveScore += $score * 0.5;
                    $negateNext = false;
                } else {
                    $negativeScore += $score;
                }
            }

            $intensifier = 1;

            if ($negateNext && $i > 0) {
                $negateNext = false;
            }
        }

        $totalScore = $positiveScore - $negativeScore;
        $maxPossibleScore = $wordCount * 3;

        $normalizedScore = $totalScore / max($maxPossibleScore, 1);
        $normalizedScore = max(-1, min(1, $normalizedScore));

        if ($normalizedScore >= 0.1) {
            $sentiment = 'positive';
        } elseif ($normalizedScore <= -0.1) {
            $sentiment = 'negative';
        } else {
            $sentiment = 'neutral';
        }

        $confidence = min(1, abs($normalizedScore) * 2 + 0.5);

        $sentimentWordCount = ($positiveScore + $negativeScore) / 2;
        if ($sentimentWordCount < 2) {
            $confidence *= 0.7;
        }

        return [
            'sentiment' => $sentiment,
            'confidence' => round($confidence, 4),
            'scores' => [
                'positive' => $positiveScore,
                'negative' => $negativeScore,
                'compound' => $normalizedScore,
            ],
        ];
    }
}

// ------------------------------------------------------------
// Helper function
// ------------------------------------------------------------
function analyzeSentiment($text)
{
    $analyzer = new SentimentAnalyzer();
    $result = $analyzer->analyze($text);

    return [
        'sentiment' => $result['sentiment'],
        'confidence' => $result['confidence'],
    ];
}
