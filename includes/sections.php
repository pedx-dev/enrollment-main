<?php
// Section helper functions
function getAllSections() {
    // Example: return static list, replace with DB query if needed
    return [
        'BSIT-1A', 'BSIT-1B', 'BSIT-2A', 'BSIT-2B',
        'BSCS-1A', 'BSCS-1B', 'BSCS-2A', 'BSCS-2B',
        'BSBA-1A', 'BSBA-1B', 'BSBA-2A', 'BSBA-2B'
    ];
}

function getSectionStudentCount($section) {
    $conn = getDbConnection();
    $stmt = $conn->prepare("SELECT COUNT(*) FROM students WHERE section = ? AND status = 'active'");
    $stmt->execute([$section]);
    return (int)$stmt->fetchColumn();
}

function getSectionsGrouped() {
    return [
        'Bachelor of Science in Computer Science' => [
            'First Year'  => ['BSCS-1A', 'BSCS-1B', 'BSCS-1C'],
            'Second Year' => ['BSCS-2A', 'BSCS-2B', 'BSCS-2C'],
            'Third Year'  => ['BSCS-3A', 'BSCS-3B'],
            'Fourth Year' => ['BSCS-4A', 'BSCS-4B'],
        ],
        'Bachelor of Science in Information Technology' => [
            'First Year'  => ['BSIT-1A', 'BSIT-1B', 'BSIT-1C'],
            'Second Year' => ['BSIT-2A', 'BSIT-2B', 'BSIT-2C'],
            'Third Year'  => ['BSIT-3A', 'BSIT-3B'],
            'Fourth Year' => ['BSIT-4A', 'BSIT-4B'],
        ],
        'Bachelor of Science in Computer Engineering' => [
            'First Year'  => ['BSCpE-1A', 'BSCpE-1B', 'BSCpE-1C'],
            'Second Year' => ['BSCpE-2A', 'BSCpE-2B', 'BSCpE-2C'],
            'Third Year'  => ['BSCpE-3A', 'BSCpE-3B'],
            'Fourth Year' => ['BSCpE-4A', 'BSCpE-4B'],
        ],
    ];
}
