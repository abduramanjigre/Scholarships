<?php
declare(strict_types=1);

namespace ScholarshipImport;

final class Template
{
    public const FIELDS = [
        'scholarship_name' => 'Scholarship Name',
        'provider_name' => 'Scholarship Provider/Organization',
        'provider_type' => 'Provider Type',
        'official_url' => 'Official Scholarship URL',
        'discovery_source' => 'Discovery Source',
        'state_region' => 'State/Region',
        'national_vs_local' => 'National vs. State/Local',
        'grade_levels' => 'Eligible Grade Levels',
        'middle_high_both' => 'Middle School / High School / Both',
        'categories' => 'Scholarship Category',
        'fields_of_study' => 'Field/Area of Interest',
        'award_amount' => 'Award Amount',
        'number_of_awards' => 'Number of Awards (if known)',
        'renewable' => 'Renewable (Yes/No/Unknown)',
        'maximum_potential_value' => 'Maximum Potential Value',
        'application_open_date' => 'Application Open Date (if known)',
        'application_deadline' => 'Application Deadline',
        'residency_requirement' => 'Residency Requirement',
        'minimum_gpa' => 'Minimum GPA (if any)',
        'financial_need_required' => 'Financial Need Required (Yes/No/Unknown)',
        'essay_required' => 'Essay Required',
        'recommendation_required' => 'Recommendation Required',
        'transcript_test_required' => 'Transcript/Test Score Required',
        'community_service_requirement' => 'Community Service Requirement',
        'leadership_requirement' => 'Leadership Requirement',
        'other_eligibility_requirements' => 'Other Major Eligibility Requirements',
        'application_method' => 'Application Method',
        'verification_date' => 'Verification Date',
        'notes' => 'Notes',
    ];

    public static function text($value): string
    {
        if ($value === null) return '';

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (!is_scalar($value) || !preg_match('//u', (string)$value)) {
            throw new \InvalidArgumentException(
                'Cells must contain UTF-8 text, numbers, booleans, or null.'
            );
        }

        $text = str_replace(
            ["\xEF\xBB\xBF", "\xC2\xA0", "\xE2\x80\xAF"],
            ['', ' ', ' '],
            (string)$value
        );

        return preg_replace('/^\s+|\s+$/u', '', $text) ?? '';
    }

    public static function header(string $value): string
    {
        $value = preg_replace(
            '/\((?:if known|if any|yes\s*\/\s*no\s*\/\s*unknown)\)/i',
            '',
            self::text($value)
        ) ?? '';

        return strtolower(
            preg_replace('/[^a-zA-Z0-9]/', '', $value) ?? ''
        );
    }

    public static function missing($value): bool
    {
        return in_array(
            strtolower(self::text($value)),
            ['', 'unknown', 'n/a', 'na', 'not available', 'not listed'],
            true
        );
    }
}

final class DuplicateChecker
{
    private array $live = [];
    private array $seen = [];

    /*
     * Accept existing database records containing:
     * scholarship_id and official_url.
     *
     * A simple array of existing URL strings also works.
     */
    public function __construct(array $liveRecords = [])
    {
        foreach ($liveRecords as $record) {
            $url = is_array($record)
                ? ($record['official_url'] ?? '')
                : $record;
            $name = is_array($record)
                ? (string)($record['scholarship_name'] ?? '')
                : '';

            try {
                $key = self::key(self::normalize(Template::text($url)), $name);
            } catch (\InvalidArgumentException $e) {
                continue;
            }

            $this->live[$key] = [
                'type' => 'live',
                'scholarship_id' => is_array($record)
                    ? ($record['scholarship_id'] ?? null)
                    : null,
            ];
        }
    }

    public static function normalize(string $url): string
    {
        $url = Template::text($url);

        if (
            strlen($url) > 500
            || preg_match('/%(?![0-9a-fA-F]{2})/', $url)
            || filter_var($url, FILTER_VALIDATE_URL) === false
        ) {
            throw new \InvalidArgumentException(
                'Official URL must be a complete, well-formed HTTP or HTTPS URL '
                . '(maximum 500 bytes).'
            );
        }

        $parts = parse_url($url);

        if (
            $parts === false
            || !in_array(
                strtolower($parts['scheme'] ?? ''),
                ['http', 'https'],
                true
            )
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            throw new \InvalidArgumentException(
                'Official URL must use HTTP or HTTPS without embedded credentials.'
            );
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $port = $parts['port'] ?? null;

        $defaultPort =
            ($scheme === 'http' && $port === 80)
            || ($scheme === 'https' && $port === 443);

        $authority = $host;

        if ($port !== null && !$defaultPort) {
            $authority .= ':' . $port;
        }

        $query = [];

        foreach (explode('&', $parts['query'] ?? '') as $part) {
            if ($part === '') continue;

            $key = strtolower(
                urldecode(explode('=', $part, 2)[0])
            );

            $trackingKeys = [
                'gclid',
                'dclid',
                'fbclid',
                'msclkid',
                'mc_cid',
                'mc_eid',
                '_ga',
                'igshid',
            ];

            if (
                str_starts_with($key, 'utm_')
                || in_array($key, $trackingKeys, true)
            ) {
                continue;
            }

            $query[] = $part;
        }

        return $scheme
            . '://'
            . $authority
            . rtrim($parts['path'] ?? '', '/')
            . ($query ? '?' . implode('&', $query) : '');
    }

    public function reset(): void
    {
        $this->seen = [];
    }

    /*
     * Duplicate identity = normalized official URL + scholarship name.
     * Several different scholarships may share one provider page, so the
     * URL alone is not enough. Must match the active_key column in the
     * database: SHA2(CONCAT(normalized_url, '|', LOWER(TRIM(scholarship_name))), 256).
     */
    public static function key(string $normalizedUrl, string $name): string
    {
        return $normalizedUrl . '|' . mb_strtolower(trim($name));
    }

    /*
     * Invalid rows do not reserve their URL and block a later valid row.
     */
    public function check(
        string $url,
        array $source,
        bool $importable
    ): ?array {
        $duplicate = $this->live[$url] ?? $this->seen[$url] ?? null;

        if ($duplicate === null && $importable) {
            $this->seen[$url] = ['type' => 'batch'] + $source;
        }

        return $duplicate;
    }
}

final class FileReader
{
    /*
     * For uploaded files, pass a server-controlled temporary file path.
     */
    public static function csv(
        string $localPath,
        ?string $sourceName = null,
        ?int $maxRows = null
    ): array {
        $stream = fopen($localPath, 'rb');

        if ($stream === false) {
            throw new \RuntimeException('Cannot open CSV file.');
        }

        $rows = [];

        try {
            // Skip a UTF-8 BOM if present.
            if (fread($stream, 3) !== "\xEF\xBB\xBF") {
                rewind($stream);
            }

            while (
                ($row = fgetcsv($stream, 0, ',', '"', '')) !== false
            ) {
                if ($maxRows !== null && count($rows) >= $maxRows) {
                    throw new \RuntimeException('Maximum ' . $maxRows . ' CSV rows, including the header.');
                }
                $rows[] = $row;
            }
        } finally {
            fclose($stream);
        }

        return self::fromRows(
            $rows,
            $sourceName ?? basename($localPath)
        );
    }

    /*
     * Shared input for CSV and browser-parsed Excel rows.
     * Include the header in row 1 and retain blank rows.
     */
    public static function fromRows(
        array $rows,
        string $sourceName,
        string $dateSystem = '1900'
    ): array {
        if (!in_array($dateSystem, ['1900', '1904'], true)) {
            throw new \InvalidArgumentException(
                'Unsupported Excel date system.'
            );
        }

        if (
            !$rows
            || !array_is_list($rows)
            || !is_array($rows[0])
            || !array_is_list($rows[0])
        ) {
            throw new \InvalidArgumentException(
                'Supply a grid of rows with the template header in row 1.'
            );
        }

        $file = basename(str_replace('\\', '/', $sourceName));

        if (
            $file === ''
            || !preg_match('/\.(csv|xlsx)$/i', $file)
        ) {
            throw new \InvalidArgumentException(
                'Source filename must end in .csv or .xlsx.'
            );
        }

        $expected = [];

        foreach (Template::FIELDS as $key => $label) {
            $expected[Template::header($label)] = $key;
        }

        $columns = [];
        $used = [];

        foreach ($rows[0] as $index => $header) {
            $normalized = Template::header(
                Template::text($header)
            );

            $key = $expected[$normalized] ?? null;

            if ($key === null) {
                throw new \InvalidArgumentException(
                    'Unrecognized column: ' . Template::text($header)
                );
            }

            if (isset($used[$key])) {
                throw new \InvalidArgumentException(
                    'Repeated column: ' . Template::FIELDS[$key]
                );
            }

            $used[$key] = true;
            $columns[$index] = $key;
        }

        $missing = array_diff(
            array_keys(Template::FIELDS),
            array_keys($used)
        );

        if ($missing) {
            throw new \InvalidArgumentException(
                'Missing template columns: ' . implode(', ', $missing)
            );
        }

        $result = [
            'file_name' => $file,
            'date_system' => $dateSystem,
            'headers' => $rows[0],
            'rows' => [],
        ];

        foreach (array_slice($rows, 1) as $offset => $row) {
            if (!is_array($row) || !array_is_list($row)) {
                throw new \InvalidArgumentException(
                    'Each row must be an indexed array.'
                );
            }

            if (!array_filter(
                $row,
                static fn($value) => Template::text($value) !== ''
            )) {
                continue;
            }

            $raw = [];

            foreach ($columns as $index => $key) {
                Template::text($row[$index] ?? null);
                $raw[$key] = $row[$index] ?? null;
            }

            $structuralIssues = [];

            if (count($row) > count($columns)) {
                $structuralIssues[] = [
                    'field' => '_row',
                    'severity' => 'error',
                    'code' => 'extra_cells',
                    'message' =>
                        'More values than header columns; '
                        . 'check CSV quoting or Excel columns.',
                ];
            }

            $result['rows'][] = [
                'row_number' => $offset + 2,
                'raw_data' => $raw,
                'original_cells' => $row,
                'structural_issues' => $structuralIssues,
            ];
        }

        return $result;
    }
}

final class ScholarshipCleaner
{
    private const STATES = [
        'AL' => 'Alabama',
        'AK' => 'Alaska',
        'AZ' => 'Arizona',
        'AR' => 'Arkansas',
        'CA' => 'California',
        'CO' => 'Colorado',
        'CT' => 'Connecticut',
        'DE' => 'Delaware',
        'FL' => 'Florida',
        'GA' => 'Georgia',
        'HI' => 'Hawaii',
        'ID' => 'Idaho',
        'IL' => 'Illinois',
        'IN' => 'Indiana',
        'IA' => 'Iowa',
        'KS' => 'Kansas',
        'KY' => 'Kentucky',
        'LA' => 'Louisiana',
        'ME' => 'Maine',
        'MD' => 'Maryland',
        'MA' => 'Massachusetts',
        'MI' => 'Michigan',
        'MN' => 'Minnesota',
        'MS' => 'Mississippi',
        'MO' => 'Missouri',
        'MT' => 'Montana',
        'NE' => 'Nebraska',
        'NV' => 'Nevada',
        'NH' => 'New Hampshire',
        'NJ' => 'New Jersey',
        'NM' => 'New Mexico',
        'NY' => 'New York',
        'NC' => 'North Carolina',
        'ND' => 'North Dakota',
        'OH' => 'Ohio',
        'OK' => 'Oklahoma',
        'OR' => 'Oregon',
        'PA' => 'Pennsylvania',
        'RI' => 'Rhode Island',
        'SC' => 'South Carolina',
        'SD' => 'South Dakota',
        'TN' => 'Tennessee',
        'TX' => 'Texas',
        'UT' => 'Utah',
        'VT' => 'Vermont',
        'VA' => 'Virginia',
        'WA' => 'Washington',
        'WV' => 'West Virginia',
        'WI' => 'Wisconsin',
        'WY' => 'Wyoming',
    ];

    private array $issues = [];

    private function issue(
        string $field,
        string $severity,
        string $code,
        string $message
    ): void {
        $this->issues[] = compact(
            'field',
            'severity',
            'code',
            'message'
        );
    }

    public function clean(
        array $raw,
        string $dateSystem = '1900'
    ): array {
        $this->issues = [];
        $data = [];

        foreach (Template::FIELDS as $key => $label) {
            $data[$key] = Template::text($raw[$key] ?? null);
        }

        foreach ([
            'scholarship_name' => 255,
            'provider_name' => 255,
            'discovery_source' => 255,
        ] as $key => $limit) {
            if (strlen($data[$key]) > $limit) {
                $this->issue(
                    $key,
                    'error',
                    'too_long',
                    "Value exceeds the conservative {$limit}-byte import limit; "
                    . 'shorten it before import.'
                );
            }
        }

        foreach (['scholarship_name', 'provider_name'] as $key) {
            if (Template::missing($data[$key])) {
                $this->issue(
                    $key,
                    'error',
                    'required',
                    'This field is required by the live database.'
                );
            }
        }

        try {
            $data['normalized_url'] = DuplicateChecker::normalize(
                $data['official_url']
            );
        } catch (\InvalidArgumentException $e) {
            $data['normalized_url'] = null;

            $this->issue(
                'official_url',
                'error',
                'invalid_url',
                $e->getMessage()
            );
        }

        $data['provider_type'] = $this->choice(
            $data['provider_type'],
            [
                'Foundation/Nonprofit',
                'Corporation',
                'College/University',
                'Government Agency',
                'Professional Association',
                'Community Organization',
                'Other',
            ],
            'provider_type',
            'Other'
        );

        foreach ([
            'renewable',
            'financial_need_required',
            'essay_required',
            'recommendation_required',
            'transcript_test_required',
            'community_service_requirement',
            'leadership_requirement',
        ] as $key) {
            $data[$key] = $this->yesNo($data[$key], $key);
        }

        [
            $data['award_min'],
            $data['award_max'],
        ] = $this->money(
            $data['award_amount'],
            'award_amount'
        );

        [$minimum, $maximum] = $this->money(
            $data['maximum_potential_value'],
            'maximum_potential_value',
            false
        );

        $data['maximum_potential_value'] =
            $minimum === $maximum ? $minimum : null;

        if ($minimum !== $maximum) {
            $this->issue(
                'maximum_potential_value',
                'warning',
                'range_in_scalar',
                'A range cannot be stored in the single maximum-value column; '
                . 'original text is preserved.'
            );
        }

        $data['number_of_awards'] = $this->count(
            $data['number_of_awards']
        );

        $data['minimum_gpa'] = $this->gpa(
            $data['minimum_gpa']
        );

        $data['grade_levels'] = $this->grades(
            $data['grade_levels']
        );

        $school = $this->choice(
            $data['middle_high_both'],
            ['Middle School', 'High School', 'Both'],
            'middle_high_both'
        );

        if ($data['grade_levels']) {
            $middle = min($data['grade_levels']) < 9;
            $high = max($data['grade_levels']) >= 9;

            $inferred = $middle && $high
                ? 'Both'
                : ($middle ? 'Middle School' : 'High School');

            if ($school !== null && $school !== $inferred) {
                $this->issue(
                    'middle_high_both',
                    'warning',
                    'school_level_corrected',
                    'School level was corrected to match eligible grades.'
                );
            }

            $school = $inferred;
        }

        if ($school === null) {
            $this->issue(
                'middle_high_both',
                'error',
                'required_school_level',
                'Specify Middle School, High School, or Both, '
                . 'or supply recognized grades.'
            );
        }

        $data['middle_high_both'] = $school;

        [
            $data['state_code'],
            $data['national_vs_local'],
            $data['eligible_states'],
        ] = $this->geography(
            $data['state_region'],
            $data['residency_requirement'],
            $data['national_vs_local']
        );

        $data['rolling_deadline'] = (bool)preg_match(
            '/^(rolling|ongoing|year[ -]round|no fixed deadline)$/i',
            $data['application_deadline']
        );

        foreach ([
            'application_open_date',
            'application_deadline',
            'verification_date',
        ] as $key) {
            $data[$key] =
                $key === 'application_deadline'
                && $data['rolling_deadline']
                    ? null
                    : $this->date(
                        $raw[$key] ?? null,
                        $key,
                        $dateSystem,
                        $key === 'verification_date'
                    );
        }

        if (
            $data['application_open_date'] !== null
            && $data['application_deadline'] !== null
            && $data['application_open_date']
                > $data['application_deadline']
        ) {
            $this->issue(
                'application_deadline',
                'error',
                'date_order',
                'Deadline is before the application open date.'
            );
        }

        $data['application_method'] = $this->choice(
            $data['application_method'],
            ['Online Form', 'Email', 'Mail', 'Other'],
            'application_method'
        );

        $changes = [];

        foreach (Template::FIELDS as $key => $label) {
            if (($raw[$key] ?? null) !== $data[$key]) {
                $changes[$key] = [
                    'original' => $raw[$key] ?? null,
                    'cleaned' => $data[$key],
                ];
            }
        }

        return [
            'cleaned_data' => $data,
            'issues' => $this->issues,
            'changes' => $changes,
        ];
    }

    private function yesNo(
        string $value,
        string $field
    ): string {
        if (
            Template::missing($value)
            || strtolower($value) === 'unsure'
        ) {
            return 'Unknown';
        }

        $map = [
            'yes' => 'Yes',
            'y' => 'Yes',
            'true' => 'Yes',
            '1' => 'Yes',
            'no' => 'No',
            'n' => 'No',
            'false' => 'No',
            '0' => 'No',
        ];

        if (isset($map[strtolower($value)])) {
            return $map[strtolower($value)];
        }

        $this->issue(
            $field,
            'warning',
            'unclear_yes_no',
            'Unrecognized Yes/No value was stored as Unknown; '
            . 'review the original value.'
        );

        return 'Unknown';
    }

    private function choice(
        string $value,
        array $allowed,
        string $field,
        ?string $fallback = null
    ): ?string {
        foreach ($allowed as $option) {
            if (strcasecmp($option, $value) === 0) {
                return $option;
            }
        }

        if (!Template::missing($value) || $fallback !== null) {
            $this->issue(
                $field,
                'warning',
                'unrecognized_choice',
                'Unrecognized or missing value; review the original.'
            );
        }

        return $fallback;
    }

    private function money(
        string $value,
        string $field,
        bool $warnMissing = true
    ): array {
        if (
            Template::missing($value)
            || preg_match('/^(varies|variable|tbd)$/i', $value)
        ) {
            if ($warnMissing) {
                $this->issue(
                    $field,
                    'warning',
                    'missing_amount',
                    'Award amount is not published or is unknown.'
                );
            }

            return [null, null];
        }

        $number = '(?:\d{1,3}(?:,\d{3})+|\d+)(?:\.\d{1,2})?';
        $token = '(?:USD\s*)?\$?\s*(' . $number . ')(?:\s*USD)?';

        if (preg_match(
            '/^' . $token
            . '(?:\s*(?:-|–|—|to)\s*' . $token . ')?$/iu',
            $value,
            $matches
        )) {
            $minimum = (float)str_replace(',', '', $matches[1]);

            $maximum =
                isset($matches[2]) && $matches[2] !== ''
                    ? (float)str_replace(',', '', $matches[2])
                    : $minimum;

            if (
                $minimum > $maximum
                || $maximum > 99999999.99
            ) {
                $this->issue(
                    $field,
                    'error',
                    'invalid_money_range',
                    'Amount range is reversed or exceeds the database limit.'
                );

                return [null, null];
            }

            return [$minimum, $maximum];
        }

        $severity = preg_match(
            '/^[\s$\d,.+\-–—]+$/u',
            $value
        ) ? 'error' : 'warning';

        $this->issue(
            $field,
            $severity,
            'unparsed_money',
            'Amount could not be represented as exact dollars '
            . 'or a closed range; original text is preserved.'
        );

        return [null, null];
    }

    private function count(string $value): ?int
    {
        if (Template::missing($value)) return null;

        if (
            preg_match('/^\d+$/', $value)
            && (float)$value <= 2147483647
        ) {
            return (int)$value;
        }

        $this->issue(
            'number_of_awards',
            'warning',
            'unparsed_count',
            'Number of awards is not a nonnegative whole number; '
            . 'stored as unknown.'
        );

        return null;
    }

    private function gpa(string $value): ?float
    {
        if (Template::missing($value)) return null;

        if (!preg_match('/^\d(?:\.\d{1,2})?$/', $value)) {
            $this->issue(
                'minimum_gpa',
                'warning',
                'qualified_gpa',
                'GPA is not one exact number; '
                . 'retain and review the original qualification.'
            );

            return null;
        }

        $number = (float)$value;

        if ($number > 4) {
            $this->issue(
                'minimum_gpa',
                'warning',
                'weighted_gpa',
                'GPA exceeds 4.0; confirm the scale.'
            );
        }

        return $number;
    }

    private function grades(string $value): array
    {
        if (Template::missing($value)) {
            $this->issue(
                'grade_levels',
                'warning',
                'missing_grades',
                'Eligible grades are unknown.'
            );

            return [];
        }

        $value = strtolower(
            str_replace(['–', '—'], '-', $value)
        );

        if ($value === 'high school') return [9, 10, 11, 12];
        if ($value === 'middle school') return [6, 7, 8];

        $value = preg_replace(
            '/\b(high school|grade levels?|grades?)\b/',
            '',
            $value
        );

        $value = str_replace(
            [
                'freshmen', 'freshman',
                'sophomores', 'sophomore',
                'juniors', 'junior',
                'seniors', 'senior',
            ],
            ['9', '9', '10', '10', '11', '11', '12', '12'],
            $value
        );

        $value = preg_replace(
            '/\b(\d+)(st|nd|rd|th)\b/',
            '$1',
            $value
        );

        $value = preg_replace('/\s*-\s*/', '-', $value);

        $tokens = preg_split(
            '/\s*(?:[,;\/&]|\band\b)\s*|\s+/',
            trim($value),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        $grades = [];

        foreach ($tokens as $token) {
            if (!preg_match(
                '/^(\d+)(?:-(\d+))?$/',
                $token,
                $matches
            )) {
                $this->issue(
                    'grade_levels',
                    'warning',
                    'unparsed_grades',
                    'Grade description needs review; '
                    . 'no partial grade list was guessed.'
                );

                return [];
            }

            $start = (int)$matches[1];
            $end = isset($matches[2])
                ? (int)$matches[2]
                : $start;

            if ($start < 6 || $end > 12 || $start > $end) {
                $this->issue(
                    'grade_levels',
                    'error',
                    'invalid_grades',
                    'Grades must be between 6 and 12, '
                    . 'with ranges in ascending order.'
                );

                return [];
            }

            $grades = array_merge(
                $grades,
                range($start, $end)
            );
        }

        $grades = array_values(array_unique($grades));
        sort($grades);

        return $grades;
    }

    private function date(
        $raw,
        string $field,
        string $system,
        bool $required
    ): ?string {
        $value = Template::text($raw);

        if (Template::missing($value)) {
            if ($required || $field === 'application_deadline') {
                $this->issue(
                    $field,
                    $required ? 'error' : 'warning',
                    'missing_date',
                    $required
                        ? 'Verification date is required by the database.'
                        : 'No fixed deadline was supplied.'
                );
            }

            return null;
        }

        // Numeric Excel dates from browser-parsed XLSX.
        if (is_int($raw) || is_float($raw)) {
            $serial = (int)floor((float)$raw);

            if (
                $serial < ($system === '1904' ? 0 : 1)
                || $serial > ($system === '1904' ? 2957003 : 2958465)
                || ($system === '1900' && $serial === 60)
            ) {
                $this->issue(
                    $field,
                    'error',
                    'invalid_excel_date',
                    'Excel date serial is outside the supported calendar.'
                );

                return null;
            }

            $base = $system === '1904'
                ? '1904-01-01'
                : ($serial < 60 ? '1899-12-31' : '1899-12-30');

            return (
                new \DateTimeImmutable(
                    $base,
                    new \DateTimeZone('UTC')
                )
            )->modify('+' . $serial . ' days')->format('Y-m-d');
        }

        foreach ([
            'Y-m-d',
            'n/j/Y',
            'm/d/Y',
            'F j, Y',
            'M j, Y',
            'j F Y',
            'j M Y',
        ] as $format) {
            $date = \DateTimeImmutable::createFromFormat(
                '!' . $format,
                $value,
                new \DateTimeZone('UTC')
            );

            $errors = \DateTimeImmutable::getLastErrors();

            if (
                $date !== false
                && (
                    $errors === false
                    || (
                        !$errors['warning_count']
                        && !$errors['error_count']
                    )
                )
                && (int)$date->format('Y') >= 1000
            ) {
                return $date->format('Y-m-d');
            }
        }

        $looksFullDate = preg_match(
            '/^\d{4}-\d{1,2}-\d{1,2}$'
            . '|^\d{1,2}\/\d{1,2}\/\d{4}$/',
            $value
        );

        $this->issue(
            $field,
            $required || $looksFullDate ? 'error' : 'warning',
            'unparsed_date',
            'Date is invalid or incomplete. Use YYYY-MM-DD, '
            . 'a U.S. date with a four-digit year, '
            . 'or an explicit month-name date.'
        );

        return null;
    }

    private function states(string $text): array
    {
        $result = [];

        $parts = preg_split(
            '/\s*(?:[,;\/|&]|\band\b|\bor\b)\s*/i',
            $text,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        foreach ($parts as $part) {
            foreach (self::STATES as $code => $name) {
                if (
                    strcasecmp(trim($part), $code) === 0
                    || strcasecmp(trim($part), $name) === 0
                ) {
                    $result[] = $code;
                }
            }
        }

        foreach (self::STATES as $code => $name) {
            if (
                preg_match(
                    '/\b' . preg_quote($name, '/') . '\b/i',
                    $text
                )
                || preg_match(
                    '/(?:^|[,;(\/|]\s*|\b(?:in|of)\s+)'
                    . $code
                    . '(?=$|[\s,;)\/|])/',
                    $text
                )
            ) {
                $result[] = $code;
            }
        }

        return array_values(array_unique($result));
    }

    private function geography(
        string $region,
        string $residency,
        string $declared
    ): array {
        $national = static fn(string $text): bool =>
            (bool)preg_match(
                '/\b(national|nationwide|united states|'
                . 'all (?:50 )?states|any state|multi[ -]state|'
                . 'two or more states|'
                . 'no residency (?:restrictions?|requirements?)|'
                . 'u\.?s\.?(?:a\.?)?)\b/i',
                $text
            );

        $residencyKnown = !Template::missing($residency);

        if (
            $residencyKnown
            && preg_match(
                '/\bor\s+(?:be\s+)?'
                . '(?:attend(?:ing)?|enroll(?:ed|ment)?|'
                . '(?:students?|enrollees?)\s+(?:at|in))\b/i',
                $residency
            )
        ) {
            $this->issue(
                'residency_requirement',
                'error',
                'ambiguous_coverage',
                'Residency and institution-based alternatives need '
                . 'an explicit eligible-state list before geographic classification.'
            );

            return [null, null, []];
        }

        // Institution location is different from resident-state eligibility.
        $clause = preg_split(
            '/\b(?:attend(?:ing)?|enroll(?:ed|ment)?|college|university)\b/i',
            $residency,
            2
        )[0];

        // Citizenship alone does not establish national resident eligibility.
        $clause = preg_replace(
            '/\b(?:u\.?s\.?(?:a\.?)?|united states)\s+citizens?'
            . '(?:\s+or\s+(?:legal|permanent)\s+residents?)?\b/i',
            '',
            $clause
        ) ?? $clause;

        if (
            !$national($clause)
            && preg_match(
                '/\b(except|excluding|not eligible|not open)\b/i',
                $clause
            )
        ) {
            $this->issue(
                'residency_requirement',
                'error',
                'residency_exclusion',
                'Supply a positive eligible-state list; '
                . 'residency exclusions alone cannot establish coverage.'
            );

            return [null, null, []];
        }

        $residentStates = $residencyKnown
            ? $this->states($clause)
            : [];

        $states = $residentStates ?: $this->states($region);

        if ($residencyKnown && $national($clause)) {
            $scope = 'National';
            $state = 'National';
            $states = [];
        } elseif ($states) {
            $scope = count($states) >= 2
                ? 'National'
                : 'State/Local';

            $state = $scope === 'National'
                ? 'National'
                : $states[0];
        } elseif (
            $national($region)
            || strcasecmp($declared, 'National') === 0
        ) {
            $scope = 'National';
            $state = 'National';
        } else {
            $this->issue(
                'state_region',
                'error',
                'unknown_coverage',
                'Identify eligible resident states. '
                . 'A regional label alone does not establish state coverage.'
            );

            return [null, null, []];
        }

        if (
            $declared !== ''
            && strcasecmp(
                str_replace(' ', '', $declared),
                str_replace(' ', '', $scope)
            ) !== 0
        ) {
            $this->issue(
                'national_vs_local',
                'warning',
                'scope_corrected',
                'Classification was corrected from eligible residency: '
                . 'two or more states is National; '
                . 'one state is State/Local.'
            );
        }

        return [$state, $scope, $states];
    }
}

/*
 * Maps free-text "Scholarship Category" / "Field/Area of Interest" cells to
 * the names in the categories / fields_of_study lookup tables.
 * Splits on ; and , only, because '&' and '/' appear inside real names
 * ("Healthcare & Medicine", "General/Undecided").
 */
final class TermMapper
{
    public const FIELD_SYNONYMS = [
        'any' => 'General/Undecided',
        'all' => 'General/Undecided',
        'all fields' => 'General/Undecided',
        'any field' => 'General/Undecided',
        'general' => 'General/Undecided',
        'undecided' => 'General/Undecided',
        'computer science' => 'Computer Science & IT',
        'it' => 'Computer Science & IT',
        'healthcare' => 'Healthcare & Medicine',
        'medicine' => 'Healthcare & Medicine',
        'business' => 'Business & Finance',
        'arts' => 'Arts & Humanities',
        'humanities' => 'Arts & Humanities',
    ];

    public const CATEGORY_SYNONYMS = [
        'merit' => 'Academic Merit',
        'academic' => 'Academic Merit',
        'need' => 'Financial Need',
        'need-based' => 'Financial Need',
        'arts' => 'Arts and Creativity',
        'cte' => 'Career and Technical Education',
        'any' => 'General',
    ];

    /**
     * @param string[] $allowed lookup-table names
     * @return array{0: string[], 1: string[]} [matched names, unmatched terms]
     */
    public static function map(string $raw, array $allowed, array $synonyms = []): array
    {
        $byLower = [];
        foreach ($allowed as $name) {
            $byLower[strtolower($name)] = $name;
        }

        $matched = [];
        $unmatched = [];

        foreach (preg_split('/\s*[;,]\s*/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $term) {
            // "Business & Finance (marketing/advertising)" -> "Business & Finance"
            $term = trim(preg_replace('/\s*\(.*?\)\s*/', ' ', $term) ?? $term);
            if ($term === '' || Template::missing($term)) continue;

            $key = strtolower($term);
            $name = $byLower[$key]
                ?? (isset($synonyms[$key]) ? ($byLower[strtolower($synonyms[$key])] ?? null) : null);

            if ($name === null) {
                $unmatched[] = $term;
            } elseif (!in_array($name, $matched, true)) {
                $matched[] = $name;
            }
        }

        return [$matched, $unmatched];
    }
}

final class ScholarshipValidator
{
    private DuplicateChecker $duplicates;
    private array $lookups;

    /*
     * $lookups (optional): ['categories' => [names], 'fields_of_study' => [names]]
     * When supplied, category/field text is mapped to lookup names and any
     * unmatched term becomes a Warning in the validation report.
     */
    public function __construct(array $liveRecords = [], array $lookups = [])
    {
        $this->duplicates = new DuplicateChecker($liveRecords);
        $this->lookups = $lookups;
    }

    private function mapTerms(array &$data, array &$issues): void
    {
        $defs = [
            'categories' => ['category_names', TermMapper::CATEGORY_SYNONYMS, 'Scholarship category'],
            'fields_of_study' => ['field_names', TermMapper::FIELD_SYNONYMS, 'Field of study'],
        ];

        foreach ($defs as $key => [$target, $synonyms, $label]) {
            if (!isset($this->lookups[$key])) continue;

            [$matched, $unmatched] = TermMapper::map(
                (string)($data[$key] ?? ''),
                $this->lookups[$key],
                $synonyms
            );

            $data[$target] = $matched;

            if ($unmatched) {
                $issues[] = [
                    'field' => $key,
                    'severity' => 'warning',
                    'code' => 'unmatched_term',
                    'message' => $label . ' not recognized: ' . implode(', ', $unmatched)
                        . '. Add it with the scholarship edit form after import.',
                ];
            } elseif (!$matched) {
                $issues[] = [
                    'field' => $key,
                    'severity' => 'warning',
                    'code' => 'missing_term',
                    'message' => $label . ' is missing.',
                ];
            }
        }
    }

    /*
     * Pass all pending files together to detect across-file duplicates.
     */
    public function validateFiles(array $files): array
    {
        $this->duplicates->reset();

        $report = [
            'rows' => [],
            'counts' => [
                'Ready' => 0,
                'Warning' => 0,
                'Duplicate' => 0,
                'Error' => 0,
            ],
            'files' => [],
        ];

        foreach ($files as $fileIndex => $file) {
            if (!isset(
                $file['file_name'],
                $file['date_system'],
                $file['rows']
            )) {
                throw new \InvalidArgumentException(
                    'Pass files returned by FileReader.'
                );
            }

            $counts = [
                'Ready' => 0,
                'Warning' => 0,
                'Duplicate' => 0,
                'Error' => 0,
            ];

            foreach ($file['rows'] as $input) {
                $cleaned = (new ScholarshipCleaner())->clean(
                    $input['raw_data'],
                    $file['date_system']
                );

                $issues = array_merge(
                    $input['structural_issues'],
                    $cleaned['issues']
                );

                $this->mapTerms($cleaned['cleaned_data'], $issues);

                $hasError = in_array(
                    'error',
                    array_column($issues, 'severity'),
                    true
                );

                $duplicate = null;
                $key = $cleaned['cleaned_data']['normalized_url'] === null
                    ? null
                    : DuplicateChecker::key(
                        $cleaned['cleaned_data']['normalized_url'],
                        (string)($cleaned['cleaned_data']['scholarship_name'] ?? '')
                    );

                if ($key !== null) {
                    $duplicate = $this->duplicates->check(
                        $key,
                        [
                            'file_name' => $file['file_name'],
                            'file_index' => $fileIndex,
                            'row_number' => $input['row_number'],
                        ],
                        !$hasError
                    );

                    if ($duplicate !== null) {
                        $issues[] = [
                            'field' => 'official_url',
                            'severity' => 'duplicate',
                            'code' => 'duplicate_url',
                            'message' => $duplicate['type'] === 'live'
                                ? 'A scholarship with the same name and official URL already exists in the live database.'
                                : 'Same scholarship name and official URL as another importable row '
                                    . 'in this batch.',
                        ];
                    }
                }

                if ($hasError) {
                    $status = 'Error';
                } elseif ($duplicate !== null) {
                    $status = 'Duplicate';
                } elseif (in_array(
                    'warning',
                    array_column($issues, 'severity'),
                    true
                )) {
                    $status = 'Warning';
                } else {
                    $status = 'Ready';
                }

                $report['rows'][] = [
                    'file_name' => $file['file_name'],
                    'file_index' => $fileIndex,
                    'row_number' => $input['row_number'],
                    'raw_data' => $input['raw_data'],
                    'original_cells' => $input['original_cells'],
                    'cleaned_data' => $cleaned['cleaned_data'],
                    'changes' => $cleaned['changes'],
                    'status' => $status,
                    'importable' => in_array(
                        $status,
                        ['Ready', 'Warning'],
                        true
                    ),
                    'issues' => $issues,
                    'duplicate_of' => $duplicate,
                ];

                $counts[$status]++;
                $report['counts'][$status]++;
            }

            $report['files'][] = [
                'file_name' => $file['file_name'],
                'file_index' => $fileIndex,
                'total_rows' => count($file['rows']),
                'counts' => $counts,
            ];
        }

        $report['total_rows'] = count($report['rows']);

        $report['importable_rows'] =
            $report['counts']['Ready']
            + $report['counts']['Warning'];

        return $report;
    }
}
