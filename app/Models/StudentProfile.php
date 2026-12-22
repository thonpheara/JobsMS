<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'student_id_number',
        'department',
        'major',
        'cohort_year',
        'gpa',
        'resume_path',
        'phone',
        'skills',
        'bio',
        'eligibility_status',
        'eligibility_notes',
    ];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'gpa' => 'decimal:2',
            'cohort_year' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function isEligible(): bool
    {
        return true;
    }

    public function getEligibilityStatusAttribute($value): string
    {
        return $value === 'pending' || empty($value) ? 'eligible' : $value;
    }

    public function getResumePathAttribute($value): ?string
    {
        return ($value === '0' || $value === '' || $value === null) ? null : $value;
    }

    /**
     * Check whether the student has filled in any skills, major, or bio for smart matching.
     */
    public function hasProfilePreferences(): bool
    {
        return (!empty($this->skills) && is_array($this->skills) && count($this->skills) > 0)
            || !empty(trim((string) $this->major))
            || !empty(trim((string) $this->bio));
    }

    /**
     * Evaluate how well an internship/job post matches this student's profile.
     *
     * @return array{score: int, matched_skills: array<string>, is_major_match: bool, has_smart_match: bool}
     */
    public function evaluateJobMatch(InternshipPost $post): array
    {
        $title        = strtolower((string) $post->title);
        $category     = strtolower((string) ($post->category ?? ''));
        $requirements = strtolower((string) ($post->requirements ?? ''));
        $description  = strtolower((string) ($post->description ?? ''));
        $fullText     = $title . ' ' . $category . ' ' . $requirements . ' ' . $description;

        $score = 0;
        $matchedSkills = [];

        // 1. Score student skills (with common alias normalization)
        if (is_array($this->skills)) {
            foreach ($this->skills as $skill) {
                $rawSkill = trim((string) $skill);
                if ($rawSkill === '') {
                    continue;
                }

                $variants = $this->expandSkillVariants($rawSkill);
                $skillScore = 0;

                foreach ($variants as $variant) {
                    if ($this->containsTerm($title, $variant)) {
                        $skillScore = max($skillScore, 5);
                    } elseif ($this->containsTerm($category, $variant)) {
                        $skillScore = max($skillScore, 4);
                    } elseif ($this->containsTerm($requirements, $variant)) {
                        $skillScore = max($skillScore, 3);
                    } elseif ($this->containsTerm($description, $variant)) {
                        $skillScore = max($skillScore, 2);
                    }
                }

                if ($skillScore > 0) {
                    $score += $skillScore;
                    $matchedSkills[] = $rawSkill;
                }
            }
        }

        // 2. Score major match
        $isMajorMatch = false;
        $major = trim((string) $this->major);
        if ($major !== '') {
            $majorLower = strtolower($major);
            if ($this->containsTerm($title . ' ' . $category, $majorLower)) {
                $score += 6;
                $isMajorMatch = true;
            } elseif ($this->containsTerm($requirements . ' ' . $description, $majorLower)) {
                $score += 3;
                $isMajorMatch = true;
            } else {
                $stopWords = ['and', 'of', 'in', 'the', 'for', 'with', 'studies', 'general', 'degree', 'bachelor', 'science'];
                $words = preg_split('/[\s,\/&]+/', $majorLower) ?: [];
                foreach ($words as $word) {
                    $word = trim($word);
                    if (strlen($word) >= 3 && !in_array($word, $stopWords, true)) {
                        if ($this->containsTerm($title . ' ' . $category, $word)) {
                            $score += 3;
                            $isMajorMatch = true;
                        } elseif ($this->containsTerm($requirements . ' ' . $description, $word)) {
                            $score += 1;
                            $isMajorMatch = true;
                        }
                    }
                }
            }
        }

        // 3. Score role/track affinity (e.g., Frontend vs Backend vs UI/UX vs Mobile)
        $profileText = strtolower(implode(' ', array_filter([
            $major,
            (string) $this->department,
            (string) $this->bio,
            is_array($this->skills) ? implode(' ', $this->skills) : '',
        ])));

        $tracks = [
            'frontend' => [
                'profile' => ['frontend', 'front-end', 'front end', 'html', 'html5', 'css', 'css3', 'javascript', 'typescript', 'react', 'reactjs', 'vue', 'vuejs', 'angular', 'tailwind', 'tailwindcss', 'bootstrap', 'next.js', 'nextjs', 'sass', 'scss'],
                'job'     => ['frontend', 'front-end', 'front end', 'web developer', 'react', 'vue', 'angular', 'tailwind', 'bootstrap', 'javascript', 'typescript', 'html', 'css'],
            ],
            'backend' => [
                'profile' => ['backend', 'back-end', 'back end', 'php', 'laravel', 'node.js', 'nodejs', 'python', 'django', 'flask', 'java', 'spring', 'mysql', 'postgresql', 'postgres', 'mongodb', 'sql', 'express', 'ruby', 'rails', 'golang', '.net'],
                'job'     => ['backend', 'back-end', 'back end', 'php', 'laravel', 'node.js', 'nodejs', 'python', 'django', 'spring', 'mysql', 'postgresql', 'api developer', 'server-side'],
            ],
            'ui_ux' => [
                'profile' => ['ui/ux', 'ui ux', 'figma', 'adobe xd', 'illustrator', 'photoshop', 'wireframe', 'prototype', 'product design'],
                'job'     => ['ui/ux', 'ui ux', 'ui design', 'ux design', 'product design', 'figma', 'adobe xd', 'designer'],
            ],
            'mobile' => [
                'profile' => ['android', 'android sdk', 'jetpack compose', 'kotlin', 'flutter', 'dart', 'react native', 'ios', 'swift', 'sqlite / room', 'retrofit', 'coroutines'],
                'job'     => ['android', 'mobile', 'flutter', 'ios', 'kotlin', 'swift', 'react native', 'jetpack compose'],
            ],
            'networking' => [
                'profile' => ['networking', 'network', 'cybersecurity', 'security', 'linux', 'cisco', 'ccna', 'it support', 'helpdesk'],
                'job'     => ['network', 'security', 'cybersecurity', 'it support', 'helpdesk', 'system admin', 'linux'],
            ],
        ];

        $titleAndCategory = $title . ' ' . $category;
        foreach ($tracks as $track) {
            $profileSignals = 0;
            foreach ($track['profile'] as $term) {
                if ($this->containsTerm($profileText, $term)) {
                    $profileSignals++;
                }
            }

            if ($profileSignals > 0) {
                $jobMatches = 0;
                foreach ($track['job'] as $jobTerm) {
                    if ($this->containsTerm($titleAndCategory, $jobTerm)) {
                        $jobMatches++;
                    }
                }
                if ($jobMatches > 0) {
                    $score += min(4, $profileSignals) * 2 + min(2, $jobMatches);
                } elseif ($this->containsTerm($fullText, $track['job'][0])) {
                    $score += min(3, $profileSignals);
                }
            }
        }

        $matchedSkills = array_values(array_unique($matchedSkills));

        return [
            'score'           => $score,
            'matched_skills'  => array_slice($matchedSkills, 0, 3),
            'is_major_match'  => $isMajorMatch,
            'has_smart_match' => $score > 0,
        ];
    }

    /**
     * Expand a skill string into common variants for accurate matching.
     *
     * @return array<string>
     */
    private function expandSkillVariants(string $skill): array
    {
        $lower = strtolower(trim($skill));
        $map = [
            'reactjs'       => ['react', 'reactjs', 'react.js'],
            'react'         => ['react', 'reactjs', 'react.js'],
            'vuejs'         => ['vue', 'vuejs', 'vue.js'],
            'vue'           => ['vue', 'vuejs', 'vue.js'],
            'angularjs'     => ['angular', 'angularjs'],
            'nextjs'        => ['next.js', 'nextjs'],
            'next.js'       => ['next.js', 'nextjs'],
            'tailwindcss'   => ['tailwind', 'tailwindcss', 'tailwind css'],
            'tailwind css'  => ['tailwind', 'tailwindcss', 'tailwind css'],
            'html5'         => ['html5', 'html'],
            'css3'          => ['css3', 'css'],
            'javascript'    => ['javascript', 'js'],
            'typescript'    => ['typescript', 'ts'],
            'node.js'       => ['node.js', 'nodejs'],
            'nodejs'        => ['node.js', 'nodejs'],
            'postgresql'    => ['postgresql', 'postgres'],
            'sqlite / room' => ['sqlite', 'room'],
            'ui/ux'         => ['ui/ux', 'ui ux', 'ui design', 'ux design'],
            'frontend'      => ['frontend', 'front-end', 'front end'],
            'front-end'     => ['frontend', 'front-end', 'front end'],
            'backend'       => ['backend', 'back-end', 'back end'],
            'back-end'      => ['backend', 'back-end', 'back end'],
            'full-stack'    => ['fullstack', 'full-stack', 'full stack'],
            'fullstack'     => ['fullstack', 'full-stack', 'full stack'],
        ];

        return $map[$lower] ?? [$lower];
    }

    /**
     * Check if haystack contains term using safe token boundaries.
     */
    private function containsTerm(string $haystack, string $term): bool
    {
        $term = trim($term);
        if ($term === '' || $haystack === '') {
            return false;
        }

        $pattern = '/(?<![a-z0-9])' . preg_quote($term, '/') . '(?![a-z0-9])/i';
        return (bool) preg_match($pattern, $haystack);
    }

    /**
     * Get extracted keywords from major and skills for smart job recommendations.
     *
     * @return array<string>
     */
    public function getRecommendationKeywords(): array
    {
        $keywords = [];

        // 1. Add student skills
        if (is_array($this->skills)) {
            foreach ($this->skills as $skill) {
                $clean = trim((string) $skill);
                if (strlen($clean) >= 2) {
                    $keywords[] = $clean;
                }
            }
        }

        // 2. Add major phrase and significant words (>= 4 characters)
        if (!empty($this->major)) {
            $keywords[] = trim($this->major);
            $words = preg_split('/[\s,\/&]+/', $this->major);
            $stopWords = ['and', 'of', 'in', 'the', '&', 'for', 'with', 'studies', 'general', 'degree', 'bachelor'];
            foreach ($words as $word) {
                $word = trim($word);
                if (strlen($word) >= 4 && !in_array(strtolower($word), $stopWords)) {
                    $keywords[] = $word;
                }
            }
        }

        return array_values(array_unique(array_filter($keywords)));
    }

    protected $appends = [
        'has_resume',
    ];

    public function getHasResumeAttribute(): bool
    {
        return !empty($this->resume_path);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * Bookmarked internship posts (Saved Jobs).
     */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function bookmarkedPosts(): BelongsToMany
    {
        return $this->belongsToMany(
            InternshipPost::class,
            'student_bookmarks',
            'student_profile_id',
            'internship_post_id'
        )->withTimestamps();
    }

    /**
     * Check if a specific post is bookmarked by this student.
     */
    public function hasBookmarked(int $postId): bool
    {
        return $this->bookmarks()->where('internship_post_id', $postId)->exists();
    }
}
