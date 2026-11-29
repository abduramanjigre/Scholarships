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
function optional_min_award() : ?float
{

  $value = $_GET['min_award'] ?? '';

  if ($value === ''){
    return null;
  }
  if (!is_string($value) || !is_numeric($value)){
    http_response_code(400);
    echo json_encode(['error' => 'min_award must be a non-negative number.']);
    exit;
  }
  $amount = (float) $value;

  if (!is_finite($amount) || $amount < 0 || $amount > 99999999.99){
    http_response_code(400);
    echo json_encode(['error' => 'min_award is outside the allowed range.']);
    exit;
  }
  return $amount;
}

function optional_deadline_before(): ?string
{
  $value = $_GET['deadline_before'] ?? '';

  if ($value === ''){
    return null;
  }
  if (!is_string($value)) {
    http_response_code(400);
    echo json_encode(['error' => 'deadline_before must use YYY-MM-DD.']);
    exit;
  }
  $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

  if(!$date || $date->format('Y-m-d') !== $value) {
    http_response_code(400);
    echo json_encode(['error' => 'deadline_before must be a valid YYY-MMM-DD date.']);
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
    $minAward = optional_min_award();
    $deadlineBefore = optional_deadline_before();
    $sort = $_GET['sort'] ?? 'name';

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
        $page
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
