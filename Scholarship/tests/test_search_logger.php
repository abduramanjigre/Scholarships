<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/search_logger.php';

$failures = 0;

function check(string $label, bool $ok): void
{
    global $failures;
    echo ($ok ? '[PASS] ' : '[FAIL] '), $label, PHP_EOL;
    if (!$ok) {
        $failures++;
    }
}

// Fake database connection: no MySQL server is needed.
class FakePDO extends PDO
{
    public string $sql = '';
    public array $params = [];
    public bool $shouldFail = false;

    public function __construct()
    {
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->sql = $query;
        return new FakePDOStatement($this);
    }
}

class FakePDOStatement extends PDOStatement
{
    private FakePDO $database;

    public function __construct(FakePDO $database)
    {
        $this->database = $database;
    }

    public function execute(?array $params = null): bool
    {
        if ($this->database->shouldFail) {
            throw new PDOException('Simulated database error');
        }

        $this->database->params = $params ?? [];
        return true;
    }
}

$db = new FakePDO();

// Test 1: A search with filters is logged.
$result = log_anonymous_search($db, 5, 2, 3);
check('Search with filters is logged', $result);

// Test 2: Search values are saved correctly.
check(
    'State, grade, and field filters are saved',
    $db->params === [
        ':state' => '5',
        ':grade' => '2',
        ':field' => '3',
    ]
);

// Test 3: Logging is anonymous and does not save keywords.
check(
    'SQL uses anonymous user and NULL search terms',
    preg_match('/VALUES\s*\(\s*NULL\s*,\s*NULL\s*,/i', $db->sql) === 1
);

// Test 4: Empty searches are not logged.
$db->sql = '';
$result = log_anonymous_search($db, null, null, null);
check('Empty search is not logged', $result === false && $db->sql === '');

// Test 5: Database errors do not break the search page.
$db->shouldFail = true;
$result = log_anonymous_search($db, 5, null, null);
check('Database error is handled safely', $result === false);

echo PHP_EOL;
echo $failures ? "$failures test(s) failed." : 'All tests passed.';
echo PHP_EOL;

exit($failures ? 1 : 0);
