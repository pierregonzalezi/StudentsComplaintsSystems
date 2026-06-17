<?php
// scratch/verify_helpers.php
require_once __DIR__ . '/../includes/helpers.php';

$testCases = [
    '2026-05-18 20:14:45' => '2025/2026',
    '2025-09-01 00:00:00' => '2025/2026',
    '2026-08-31 23:59:59' => '2025/2026',
    '2025-08-31 23:59:59' => '2024/2025',
    '2026-09-01 00:00:00' => '2026/2027',
];

echo "Running Verification Tests for getAcademicYearRange:\n\n";

$allPassed = true;
foreach ($testCases as $dateStr => $expectedLabel) {
    $range = getAcademicYearRange($dateStr);
    $actualLabel = $range['label'];
    
    $startFormatted = $range['start']->format('Y-m-d H:i:s');
    $endFormatted = $range['end']->format('Y-m-d H:i:s');
    
    $passed = ($actualLabel === $expectedLabel);
    if ($passed) {
        echo "[OK] Date: $dateStr => Label: $actualLabel (Start: $startFormatted, End: $endFormatted)\n";
    } else {
        echo "[FAIL] Date: $dateStr => Expected: $expectedLabel, Got: $actualLabel\n";
        $allPassed = false;
    }
}

if ($allPassed) {
    echo "\nAll getAcademicYearRange verification tests passed successfully!\n";
} else {
    echo "\nSome verification tests failed.\n";
}
?>
