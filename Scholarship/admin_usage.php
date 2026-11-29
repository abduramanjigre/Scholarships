<?php

function admin_usage_reports(PDO $pdo): array
{
    $queries = [
        'Users by role' => [
            'Role',
            'Accounts',
            'SELECT r.role_name AS label, COUNT(u.user_id) AS total
             FROM roles r LEFT JOIN users u ON u.role_id = r.role_id
             GROUP BY r.role_id, r.role_name
             ORDER BY total DESC, label',
        ],
        'Most-saved scholarships' => [
            'Scholarship',
            'Profiles',
            'SELECT s.scholarship_name AS label, COUNT(*) AS total
             FROM profile_saved_scholarships ps
             JOIN scholarships s ON s.scholarship_id = ps.scholarship_id
             GROUP BY s.scholarship_id, s.scholarship_name
             ORDER BY total DESC, label, s.scholarship_id LIMIT 10',
        ],
        'Most-searched states' => [
            'State',
            'Searches',
            "SELECT st.state_name AS label, counts.total
             FROM states st
             JOIN (
                 SELECT state_filter, COUNT(*) AS total
                 FROM search_log WHERE state_filter IS NOT NULL GROUP BY state_filter
             ) counts ON CAST(counts.state_filter AS BINARY) = CAST(st.state_id AS BINARY)
             WHERE st.state_code <> 'National'
             ORDER BY total DESC, label LIMIT 10",
        ],
        'Most-searched fields' => [
            'Field of study',
            'Searches',
            'SELECT f.field_name AS label, counts.total
             FROM fields_of_study f
             JOIN (
                 SELECT field_filter, COUNT(*) AS total
                 FROM search_log WHERE field_filter IS NOT NULL GROUP BY field_filter
             ) counts ON CAST(counts.field_filter AS BINARY) = CAST(f.field_id AS BINARY)
             ORDER BY total DESC, label LIMIT 10',
        ],
    ];

    $reports = [];
    foreach ($queries as $title => [$labelHeading, $countHeading, $sql]) {
        $reports[$title] = [
            'label_heading' => $labelHeading,
            'count_heading' => $countHeading,
            'rows' => $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC),
        ];
    }
    return $reports;
}
