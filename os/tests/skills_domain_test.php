<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/lib/skills.php';

function expectSkill(bool $ok, string $message): void
{
    if (!$ok) {
        fwrite(STDERR, "FAIL {$message}\n");
        exit(1);
    }
    echo "PASS {$message}\n";
}

expectSkill(os_skill_normalize_level('beginner') === 'developing', 'legacy beginner normalizes to developing');
expectSkill(os_skill_normalize_level('intermediate') === 'practicing', 'legacy intermediate normalizes to practicing');
expectSkill(os_skill_normalize_level('Proficient', false) === 'proficient', 'canonical level normalizes case-insensitively');

$c1 = os_skill_practice_xp_calc(45, 1, 12, 0, false);
expectSkill($c1['raw_xp'] === 4 && $c1['awarded_xp'] === 4 && !$c1['capped'], '45 verified minutes yields 4 XP at 1 XP/10m');

$c2 = os_skill_practice_xp_calc(90, 1, 12, 8, false);
expectSkill($c2['raw_xp'] === 9 && $c2['awarded_xp'] === 4 && $c2['capped'], 'daily cap limits practice XP to remaining allowance');

$c3 = os_skill_practice_xp_calc(90, 1, 12, 8, true);
expectSkill($c3['awarded_xp'] === 9 && !$c3['capped'], 'explicit override bypasses daily cap');

expectSkill(os_skill_deliverable_xp('baseline') === 5 && os_skill_deliverable_xp('exceptional') === 25, 'deliverable rubric maps 5-25 XP');
expectSkill(os_skill_assessment_xp('baseline') === 10 && os_skill_assessment_xp('exceptional') === 50, 'assessment rubric maps 10-50 XP');

echo "All skills domain tests passed.\n";
