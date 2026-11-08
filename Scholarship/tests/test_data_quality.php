<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/data_quality.php';

function contains_scholarship(array $rows, int $id): bool
{
    foreach ($rows as $row) {
        if ((int) $row['scholarship_id'] === $id) {
            return true;
        }
    }

    return false;
}

function check_quality(bool $condition, string $label): void
{
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;

    if (!$condition) {
        throw new RuntimeException('A data quality check failed.');
    }
}
$exitCode = 0;

try {
    // Stop if this is not the intended test database.
    $database = $pdo->query('SELECT DATABASE()')->fetchColumn();

    if ($database !== 'scholarships_team_test') {
        throw new RuntimeException(
            'This test must run against scholarships_team_test.'
        );
    }

    $providerId = $pdo->query(
        'SELECT provider_id FROM providers LIMIT 1'
    )->fetchColumn();

    $stateId = $pdo->query(
        'SELECT state_id FROM states LIMIT 1'
    )->fetchColumn();

    if (!$providerId || !$stateId) {
        throw new RuntimeException(
            'The test database needs at least one provider and state.'
        );
    }

    $pdo->beginTransaction();

    // A unique suffix prevents collisions with existing records.
    $suffix = bin2hex(random_bytes(6));
    $name = 'TEST Data Quality Scholarship ' . $suffix;

    $insert = $pdo->prepare("
        INSERT INTO scholarships (
            scholarship_name,
            provider_id,
            official_url,
            normalized_url,
            state_id,
            national_vs_local,
            middle_high_both,
            application_deadline,
            rolling_deadline,
            verification_date,
            status
        ) VALUES (
            :name,
            :provider_id,
            :official_url,
            :normalized_url,
            :state_id,
            'State/Local',
            'High School',
            '2000-01-01',
            0,
            '2000-01-01',
            'Active'
        )
    ");

    $ids = [];

    foreach (['first', 'second', 'unrelated'] as $part) {
        $url = 'https://example.com/data-quality-test/' . $suffix . '/' . $part;

        $insert->execute([
            ':name' => match ($part){
              'first' => $name,
              'second' => $name . 'Program',
              'unrelated' => 'ZZZ Culinary Arts Award',

            },
            ':provider_id' => (int) $providerId,
            ':official_url' => $url,
            ':normalized_url' => $url,
            ':state_id' => (int) $stateId,
        ]);

        $ids[] = (int) $pdo->lastInsertId();
    }

    $expired = find_expired_scholarships($pdo);
    $stale = find_stale_scholarships($pdo);
    $missing = find_missing_fields($pdo);
    $duplicates = find_possible_duplicates($pdo);

    check_quality(
        contains_scholarship($expired, $ids[0]),
        'Past fixed deadline is flagged'
    );

    check_quality(
        contains_scholarship($stale, $ids[0]),
        'Old verification date is flagged'
    );


      $missingRecord = null;
      foreach ($missing as $row) {
        if ((int) $row['scholarship_id'] === $ids[0]) {
          $missingRecord = $row;
          break;
        }
      }

      check_quality(
        $missingRecord !== null
        && (int) $missingRecord['missing_grades'] === 1
        && (int) $missingRecord['missing_fields'] === 1,
        'Missing grade and field reasons are flagged'



    );

    $pairFound = false;

    foreach ($duplicates as $pair) {
        if (
            (int) $pair['first_id'] === $ids[0]
            && (int) $pair['second_id'] === $ids[1]
        ) {
            $pairFound = true;
            break;
        }
    }

    check_quality(
        $pairFound,
        'Similar names with the same provider and different URLs are flagged'
    );
    $unrelatedPairFound = false;

    foreach ($duplicates as $pair) {
      $pairIds = [(int) $pair['first_id'], (int) $pair['second_id']];

      if (in_array($ids[0], $pairIds, true)
      && in_array($ids[2], $pairIds, true)) {
    $unrelatedPairFound = true;
    break;
  }
    }
    check_quality(
      !$unrelatedPairFound,
      'Unrelated names are not flagged as a duplicate pair'
    );

    echo 'All  checks passed.' . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Test stopped: ' . $error->getMessage() . PHP_EOL);
    $exitCode = 1;
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
        echo 'Temporary test records rolled back.' . PHP_EOL;
    }
    exit($exitCode);
}