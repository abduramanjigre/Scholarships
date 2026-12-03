<?php

declare(strict_types=1);

/**
 * Find active scholarships, optionally filtered by state.
 * State searches also include national scholarships.
 * The IDs come from the state,grade_levels and field_of_study.
 */
function search_scholarships(
  PDO $pdo,
  ?int $stateId = null,
  ?int $gradeId = null,
  ?int $fieldId = null,
  string $keyword ='',
  ?string $renewable = null,
  ?string $essay = null,
  ?string $financialNeed = null,
  ?int $categoryId = null,
  ?float $minAward = null,
  ?string $deadlineBefore = null,
  ?string $sort = 'deadline',
  int $page = 1,
  int $perPage = 5,
  ?float $maxAward = null,
  ?string $deadlineAfter = null,
  bool $includeExpired = false
  ): array {

      $where = ["s.status = 'Active'"];

    // Expired scholarships are hidden unless the visitor asks to see them (FR-SRCH-06).
    if (!$includeExpired) {
        $where[] = "(
            s.rolling_deadline = 1
            OR s.application_deadline IS NULL
            OR s.application_deadline >= CURRENT_DATE
        )";
    }

    $params = [];

    if ($stateId !== null) {
        $where[] = "(s.state_id = :state_id OR st.state_code = 'National')";
        $params[':state_id'] = $stateId;
    }

    if ($gradeId !== null){
      $where[] = "
          EXISTS(
            SELECT 1
            FROM scholarship_grades AS sg
            WHERE sg.scholarship_id = s.scholarship_id
              AND sg.grade_level_id = :grade_id
            )
      ";
      $params[':grade_id'] = $gradeId;
    }

    if ($fieldId !==null){
      $where[] ="
        EXISTS (
          SELECT 1
          FROM scholarship_fields AS sf
          JOIN fields_of_study AS fs ON fs.field_id = sf.field_id
          WHERE sf.scholarship_id = s.scholarship_id
            AND (
              sf.field_id = :field_id
              OR fs.field_name = 'General/Undecided'
            )
          )
      ";
      $params[':field_id'] = $fieldId;
    }
    $keyword = trim($keyword);
    if ($keyword !== ''){
      $where[] = "(
        s.scholarship_name LIKE :keyword_name
        OR p.provider_name LIKE :keyword_provider
        OR s.notes LIKE :keyword_notes
        OR s.other_eligibility_requirements LIKE :keyword_requirements
      )";
      // Escape LIKE wildcards so a typed % or _ is matched literally.
      $like = '%' . addcslashes($keyword, '%_\\') . '%';
      $params[':keyword_name'] = $like;
      $params[':keyword_provider'] = $like;
      $params[':keyword_notes'] = $like;
      $params[':keyword_requirements'] = $like;

    }
    if ($renewable !==null) {
      $where[] = 's.renewable = :renewable';
      $params[':renewable'] = $renewable;
    }

    if ($essay !==null){
      $where[] = 's.essay_required = :essay';
      $params[':essay'] = $essay;
    }

    if ($financialNeed !==null) {
      $where[] = 's.financial_need_required = :financial_need';
      $params[':financial_need'] = $financialNeed;
    }

    if ($categoryId !== null) {
      $where[] = "
          EXISTS (
            SELECT 1
            FROM scholarship_categories AS sc
            WHERE sc.scholarship_id = s.scholarship_id
              AND sc.category_id = :category_id
          )
      ";
      $params[':category_id'] = $categoryId;

    }

    if ($minAward !==null){
      $where[] = 'COALESCE(s.award_max, s.award_min) >= :min_award';
      $params[':min_award'] = $minAward;
    }
    if ($maxAward !== null){
      $where[] = 'COALESCE(s.award_min, s.award_max) <= :max_award';
      $params[':max_award'] = $maxAward;
    }
    if ($deadlineAfter !== null){
      $where[] = 's.application_deadline >= :deadline_after';
      $params[':deadline_after'] = $deadlineAfter;
    }
    if ($deadlineBefore !== null){
      $where[] = 's.application_deadline <= :deadline_before';
      $params[':deadline_before'] = $deadlineBefore;
    }
    $orderBy = match ($sort) {
      'deadline' => 's.application_deadline IS NULL, s.application_deadline ASC, s.scholarship_name ASC, s.scholarship_id ASC',
      'award_high' => 'COALESCE(s.award_max, s.award_min) IS NULL, COALESCE(s.award_max, s.award_min) DESC, s.scholarship_name ASC, s.scholarship_id ASC',
      default => 's.scholarship_name ASC, s.scholarship_id ASC',
  };
    $sql = "
        SELECT
            s.scholarship_id,
            s.scholarship_name,
            s.award_min,
            s.award_max,
            s.application_deadline,
            s.rolling_deadline,
            s.renewable,
            s.essay_required,
            s.financial_need_required,
            s.official_url,
            p.provider_name,
            st.state_name,
            st.state_code
        FROM scholarships AS s
        JOIN providers AS p ON p.provider_id = s.provider_id
        JOIN states AS st ON st.state_id = s.state_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY " .$orderBy . "
    ";

       // Count all matching scholarships before limiting the results.
       $countSql = "
       SELECT COUNT(*)
       FROM scholarships AS s
       JOIN providers AS p ON p.provider_id = s.provider_id
       JOIN states AS st ON st.state_id = s.state_id
       WHERE " . implode(' AND ', $where);

   $countStatement = $pdo->prepare($countSql);
   $countStatement->execute($params);
   $total = (int) $countStatement->fetchColumn();

   // Fetch only the records for the requested page.
   $offset = ($page - 1) * $perPage;
   $sql .= " LIMIT :limit OFFSET :offset";

   $statement = $pdo->prepare($sql);

   foreach ($params as $name => $value) {
       $statement->bindValue($name, $value);
   }

   $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
   $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
   $statement->execute();

   return [
       'results' => $statement->fetchAll(PDO::FETCH_ASSOC),
       'total' => $total,
       'page' => $page,
       'per_page' => $perPage,
       'total_pages' => (int) ceil($total / $perPage),
   ];
}