<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/scholarship_search.php';
require_once __DIR__ .'/../includes/search_logger.php';

header('Content-Type: application/json; charset=utf-8');

/**
 * Read an optional positive integer filter from the URL.
 */
function optional_positive_id(string $name): ?int
{
    if (!isset($_GET[$name]) || $_GET[$name] === '') {
        return null;
    }

    $value = filter_var(
        $_GET[$name],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($value === false) {
        http_response_code(400);
        echo json_encode(['error' => "$name must be a positive ID."]);
        exit;
    }

    return $value;
}
/**
 * Read an optional Yes,No, or Unknown filter
 */
Function optional_yes_no_unknown(string $name): ?string
{
  if (!isset($_GET[$name]) || $_GET[$name] === ''){
    return null;
  }
  $value = $_GET[$name];

  if(!is_string($value) || !in_array($value,['Yes', 'No', 'Unknown'], true)) {
    http_response_code(400);
    echo json_encode([
      'error' => "$name must be Yes, No, or Unknown.",
    ]);
    exit;
  }
  return $value;
}
/**
 * Read an optional award amount filter (min_award or max_award).
 */
function optional_award(string $name): ?float
{
  $value = $_GET[$name] ?? '';

  if ($value === ''){
    return null;
  }
  if (!is_string($value) || !is_numeric($value)){
    http_response_code(400);
    echo json_encode(['error' => "$name must be a non-negative number."]);
    exit;
  }
  $amount = (float) $value;

  if (!is_finite($amount) || $amount < 0 || $amount > 99999999.99){
    http_response_code(400);
    echo json_encode(['error' => "$name is outside the allowed range."]);
    exit;
  }
  return $amount;
}

/**
 * Read an optional YYYY-MM-DD date filter (deadline_after or deadline_before).
 */
function optional_date(string $name): ?string
{
  $value = $_GET[$name] ?? '';

  if ($value === ''){
    return null;
  }
  $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;

  if (!$date || $date->format('Y-m-d') !== $value) {
    http_response_code(400);
    echo json_encode(['error' => "$name must be a valid YYYY-MM-DD date."]);
    exit;
  }
  return $value;
}

try {
    $stateId = optional_positive_id('state');
    $gradeId = optional_positive_id('grade');
    $fieldId = optional_positive_id('field');
    $categoryId = optional_positive_id('category');
    $keyword = $_GET['q'] ?? '';
    if (!is_string($keyword)) {
      http_response_code(400);
      echo json_encode(['error' => 'Keyword must be text.']);
      exit;
    }
    $renewable = optional_yes_no_unknown('renewable');
    $essay = optional_yes_no_unknown('essay');
    $financialNeed = optional_yes_no_unknown('financial_need');
    $minAward = optional_award('min_award');
    $maxAward = optional_award('max_award');
    $deadlineAfter = optional_date('deadline_after');
    $deadlineBefore = optional_date('deadline_before');
    $includeExpired = ($_GET['expired'] ?? '') === 'show';
    $sort = $_GET['sort'] ?? 'deadline';

    if (!is_string($sort) || !in_array($sort, ['name', 'deadline', 'award_high'], true)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid sort option.']);
        exit;
    }
    $page = optional_positive_id('page') ?? 1;

    if ($page > 100000) {
        http_response_code(400);
        echo json_encode(['error' => 'Page number is too large.']);
        exit;
    }

    $scholarships = search_scholarships(
        $pdo,
        $stateId,
        $gradeId,
        $fieldId,
        $keyword,
        $renewable,
        $essay,
        $financialNeed,
        $categoryId,
        $minAward,
        $deadlineBefore,
        $sort,
        $page,
        5,
        $maxAward,
        $deadlineAfter,
        $includeExpired
    );
    if ($page === 1) {
        log_anonymous_search($pdo, $stateId, $gradeId, $fieldId);
    }

    echo json_encode(
         $scholarships,
    JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
  );
} catch (Throwable $error) {
    error_log('Scholarship search failed: ' . $error->getMessage());
    http_response_code(500);

    echo json_encode([
        'error' => 'Unable to search scholarships.',
    ]);
}
