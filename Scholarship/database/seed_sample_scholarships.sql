-- Corrected sample scholarship seed
-- Run after schema_v1.sql and seed_reference_data.sql.


-- Pathways to Scholarships
-- Iteration 2
-- Discovery sources: BigFuture and Scholarship America
-- Official scholarship/application pages are stored in official_url.
USE scholarships;

START TRANSACTION;
-- ---------------------------------------------------------
-- Providers
INSERT INTO providers (provider_name, provider_type_id)
SELECT
    'National Society of High School Scholars',
    pt.provider_type_id
FROM provider_types pt
LEFT JOIN providers existing
    ON existing.provider_name = 'National Society of High School Scholars'
   AND existing.provider_type_id = pt.provider_type_id
WHERE pt.provider_type_name = 'Professional Association'
  AND existing.provider_id IS NULL;
INSERT INTO providers (provider_name, provider_type_id)
SELECT
    'CLA Foundation',
    pt.provider_type_id
FROM provider_types pt
LEFT JOIN providers existing
    ON existing.provider_name = 'CLA Foundation'
   AND existing.provider_type_id = pt.provider_type_id
WHERE pt.provider_type_name = 'Foundation/Nonprofit'
  AND existing.provider_id IS NULL;
INSERT INTO providers (provider_name, provider_type_id)
SELECT
    'Milliman',
    pt.provider_type_id
FROM provider_types pt
LEFT JOIN providers existing
    ON existing.provider_name = 'Milliman'
   AND existing.provider_type_id = pt.provider_type_id
WHERE pt.provider_type_name = 'Corporation'
  AND existing.provider_id IS NULL;
INSERT INTO providers (provider_name, provider_type_id)
SELECT
    'New York Life',
    pt.provider_type_id
FROM provider_types pt
LEFT JOIN providers existing
    ON existing.provider_name = 'New York Life'
   AND existing.provider_type_id = pt.provider_type_id
WHERE pt.provider_type_name = 'Corporation'
  AND existing.provider_id IS NULL;
INSERT INTO providers (provider_name, provider_type_id)
SELECT
    'Equitable Foundation',
    pt.provider_type_id
FROM provider_types pt
LEFT JOIN providers existing
    ON existing.provider_name = 'Equitable Foundation'
   AND existing.provider_type_id = pt.provider_type_id
WHERE pt.provider_type_name = 'Foundation/Nonprofit'
  AND existing.provider_id IS NULL;
INSERT INTO providers (provider_name, provider_type_id)
SELECT
    'Ellevation Education',
    pt.provider_type_id
FROM provider_types pt
LEFT JOIN providers existing
    ON existing.provider_name = 'Ellevation Education'
   AND existing.provider_type_id = pt.provider_type_id
WHERE pt.provider_type_name = 'Corporation'
  AND existing.provider_id IS NULL;
INSERT INTO providers (provider_name, provider_type_id)
SELECT
    'American Water',
    pt.provider_type_id
FROM provider_types pt
LEFT JOIN providers existing
    ON existing.provider_name = 'American Water'
   AND existing.provider_type_id = pt.provider_type_id
WHERE pt.provider_type_name = 'Corporation'
  AND existing.provider_id IS NULL;
INSERT INTO providers (provider_name, provider_type_id)
SELECT
    'Pull Up Fund',
    pt.provider_type_id
FROM provider_types pt
LEFT JOIN providers existing
    ON existing.provider_name = 'Pull Up Fund'
   AND existing.provider_type_id = pt.provider_type_id
WHERE pt.provider_type_name = 'Foundation/Nonprofit'
  AND existing.provider_id IS NULL;
INSERT INTO providers (provider_name, provider_type_id)
SELECT
    'Mitte Foundation',
    pt.provider_type_id
FROM provider_types pt
LEFT JOIN providers existing
    ON existing.provider_name = 'Mitte Foundation'
   AND existing.provider_type_id = pt.provider_type_id
WHERE pt.provider_type_name = 'Foundation/Nonprofit'
  AND existing.provider_id IS NULL;
INSERT INTO providers (provider_name, provider_type_id)
SELECT
    'K. Arnold Eklund Scholarship Fund',
    pt.provider_type_id
FROM provider_types pt
LEFT JOIN providers existing
    ON existing.provider_name = 'K. Arnold Eklund Scholarship Fund'
   AND existing.provider_type_id = pt.provider_type_id
WHERE pt.provider_type_name = 'Foundation/Nonprofit'
  AND existing.provider_id IS NULL;
-- ---------------------------------------------------------
-- 1. NSHSS + DECA Scholarship 2027
-- ---------------------------------------------------------
INSERT INTO scholarships (
    scholarship_name, provider_id, official_url, normalized_url,
    discovery_source, state_id, national_vs_local, middle_high_both,
    award_min, award_max, number_of_awards, renewable,
    application_open_date, application_deadline, rolling_deadline,
    residency_requirement, minimum_gpa, financial_need_required,
    essay_required, recommendation_required, transcript_test_required,
    community_service_requirement, leadership_requirement,
    other_eligibility_requirements, application_method, verification_date,
    notes, national_theme_id, status, created_at, updated_at
)
SELECT
    'NSHSS + DECA Scholarship 2027',
    p.provider_id,
    'https://www.nshss.org/scholarships/s/nshss-plus-deca-scholarship-2027/',
    'https://www.nshss.org/scholarships/s/nshss-plus-deca-scholarship-2027/',
    'BigFuture Scholarship Search',
    st.state_id,
    'National',
    'High School',
    1000.00,
    1000.00,
    3,
    'No',
    '2026-08-04',
    '2027-01-07',
    FALSE,
    'U.S. or international students',
    NULL,
    'No',
    'Yes',
    'Yes',
    'Yes',
    'No',
    'Yes',
    'High school junior or senior; must be a DECA member; intended major in marketing, finance, hospitality, or business',
    'Online Form',
    '2026-10-10',
    'Real scholarship record verified from the official NSHSS scholarship page.',
    nt.national_theme_id,
    'Active',
    NOW(),
    NOW()
FROM providers p
JOIN states st ON st.state_code = 'National'
JOIN national_themes nt ON nt.theme_name = 'Business, finance, and accounting'
LEFT JOIN scholarships existing
    ON existing.normalized_url = 'https://www.nshss.org/scholarships/s/nshss-plus-deca-scholarship-2027/'
    OR (existing.scholarship_name = 'NSHSS + DECA Scholarship 2027'
        AND existing.provider_id = p.provider_id)
WHERE p.provider_name = 'National Society of High School Scholars'
  AND existing.scholarship_id IS NULL;
-- ---------------------------------------------------------
-- 2. CLA Foundation Opportunity Scholarship Program
-- ---------------------------------------------------------
INSERT INTO scholarships (
    scholarship_name, provider_id, official_url, normalized_url,
    discovery_source, state_id, national_vs_local, middle_high_both,
    award_min, award_max, number_of_awards, renewable,
    application_deadline, rolling_deadline, residency_requirement,
    minimum_gpa, financial_need_required, essay_required,
    recommendation_required, transcript_test_required,
    other_eligibility_requirements, application_method, verification_date,
    notes, national_theme_id, status, created_at, updated_at
)
SELECT
    'CLA Foundation Opportunity Scholarship Program',
    p.provider_id,
    'https://scholarshipamerica.org/scholarship/claopportunityscholarship/',
    'https://scholarshipamerica.org/scholarship/claopportunityscholarship/',
    'Scholarship America',
    st.state_id,
    'National',
    'High School',
    15000.00,
    15000.00,
    69,
    'No',
    '2026-05-19',
    FALSE,
    'United States',
    2.50,
    'Yes',
    'Yes',
    'Yes',
    'Yes',
    'High school seniors are eligible; intended study may include accounting, business, finance, computer science, data science, cybersecurity, AI, and related fields',
    'Online Form',
    '2026-10-10',
    'Program is also open to some postsecondary students; this record is included because high school seniors are eligible.',
    nt.national_theme_id,
    'Active',
    NOW(),
    NOW()
FROM providers p
JOIN states st ON st.state_code = 'National'
JOIN national_themes nt ON nt.theme_name = 'Business, finance, and accounting'
LEFT JOIN scholarships existing
    ON existing.normalized_url = 'https://scholarshipamerica.org/scholarship/claopportunityscholarship/'
    OR (existing.scholarship_name = 'CLA Foundation Opportunity Scholarship Program'
        AND existing.provider_id = p.provider_id)
WHERE p.provider_name = 'CLA Foundation'
  AND existing.scholarship_id IS NULL;
-- ---------------------------------------------------------
-- 3. The Milliman Opportunity - U.S. Scholarship Program
-- ---------------------------------------------------------
INSERT INTO scholarships (
    scholarship_name, provider_id, official_url, normalized_url,
    discovery_source, state_id, national_vs_local, middle_high_both,
    award_min, award_max, renewable, application_deadline,
    rolling_deadline, residency_requirement, minimum_gpa,
    financial_need_required, essay_required, recommendation_required,
    transcript_test_required, other_eligibility_requirements,
    application_method, verification_date, notes, national_theme_id,
    status, created_at, updated_at
)
SELECT
    'The Milliman Opportunity - U.S. Scholarship Program',
    p.provider_id,
    'https://scholarshipamerica.org/scholarship/milliman-opportunity-us/',
    'https://scholarshipamerica.org/scholarship/milliman-opportunity-us/',
    'Scholarship America',
    st.state_id,
    'National',
    'High School',
    5000.00,
    5000.00,
    'No',
    '2026-11-11',
    FALSE,
    'Living in the United States',
    NULL,
    'Yes',
    'Yes',
    'No',
    'Yes',
    'High school senior or undergraduate; intended fields include actuarial science, computer science, data analytics, data science, economics, finance, mathematics, programming, or statistics',
    'Online Form',
    '2026-10-10',
    'Official page lists a 2026 deadline of November 11, 2026.',
    nt.national_theme_id,
    'Active',
    NOW(),
    NOW()
FROM providers p
JOIN states st ON st.state_code = 'National'
JOIN national_themes nt ON nt.theme_name = 'STEM general (math, physics, chemistry, biology)'
LEFT JOIN scholarships existing
    ON existing.normalized_url = 'https://scholarshipamerica.org/scholarship/milliman-opportunity-us/'
    OR (existing.scholarship_name = 'The Milliman Opportunity - U.S. Scholarship Program'
        AND existing.provider_id = p.provider_id)
WHERE p.provider_name = 'Milliman'
  AND existing.scholarship_id IS NULL;
-- ---------------------------------------------------------
-- 4. New York Life Golden Futures Scholarship
-- ---------------------------------------------------------
INSERT INTO scholarships (
    scholarship_name, provider_id, official_url, normalized_url,
    discovery_source, state_id, national_vs_local, middle_high_both,
    award_min, award_max, number_of_awards, renewable,
    rolling_deadline, residency_requirement, financial_need_required,
    essay_required, transcript_test_required, other_eligibility_requirements,
    application_method, verification_date, notes, national_theme_id,
    status, created_at, updated_at
)
SELECT
    'New York Life Golden Futures Scholarship',
    p.provider_id,
    'https://scholarshipamerica.org/scholarship/nyl-golden-futures/',
    'https://scholarshipamerica.org/scholarship/nyl-golden-futures/',
    'Scholarship America',
    st.state_id,
    'National',
    'High School',
    10000.00,
    20000.00,
    20,
    'No',
    FALSE,
    'Legal resident of the 50 United States or District of Columbia',
    'No',
    'Yes',
    'Yes',
    'High school juniors or seniors; applicants complete required New York Life Golden Futures game modules',
    'Online Form',
    '2026-10-10',
    'Eight $20,000 and twelve $10,000 awards are described on the official scholarship page.',
    nt.national_theme_id,
    'Active',
    NOW(),
    NOW()
FROM providers p
JOIN states st ON st.state_code = 'National'
JOIN national_themes nt ON nt.theme_name = 'Corporate-sponsored programs'
LEFT JOIN scholarships existing
    ON existing.normalized_url = 'https://scholarshipamerica.org/scholarship/nyl-golden-futures/'
    OR (existing.scholarship_name = 'New York Life Golden Futures Scholarship'
        AND existing.provider_id = p.provider_id)
WHERE p.provider_name = 'New York Life'
  AND existing.scholarship_id IS NULL;
-- ---------------------------------------------------------
-- 5. Equitable Excellence Scholarship Program
-- ---------------------------------------------------------
INSERT INTO scholarships (
    scholarship_name, provider_id, official_url, normalized_url,
    discovery_source, state_id, national_vs_local, middle_high_both,
    award_min, award_max, number_of_awards, renewable,
    maximum_potential_value, rolling_deadline, residency_requirement,
    minimum_gpa, financial_need_required, essay_required,
    transcript_test_required, leadership_requirement,
    other_eligibility_requirements, application_method, verification_date,
    notes, national_theme_id, status, created_at, updated_at
)
SELECT
    'Equitable Excellence Scholarship Program',
    p.provider_id,
    'https://scholarshipamerica.org/scholarship/equitableexcellence/',
    'https://scholarshipamerica.org/scholarship/equitableexcellence/',
    'Scholarship America',
    st.state_id,
    'National',
    'High School',
    5000.00,
    5000.00,
    100,
    'Yes',
    20000.00,
    FALSE,
    '50 U.S. states, District of Columbia, or Puerto Rico',
    2.50,
    'Yes',
    'Yes',
    'Yes',
    'Yes',
    'Current public high school senior; plans full-time enrollment in a U.S. two-year or four-year college',
    'Online Form',
    '2026-10-10',
    'Awards are $5,000 per year and renewable up to three additional years, for up to $20,000 total.',
    nt.national_theme_id,
    'Active',
    NOW(),
    NOW()
FROM providers p
JOIN states st ON st.state_code = 'National'
JOIN national_themes nt ON nt.theme_name = 'Corporate-sponsored programs'
LEFT JOIN scholarships existing
    ON existing.normalized_url = 'https://scholarshipamerica.org/scholarship/equitableexcellence/'
    OR (existing.scholarship_name = 'Equitable Excellence Scholarship Program'
        AND existing.provider_id = p.provider_id)
WHERE p.provider_name = 'Equitable Foundation'
  AND existing.scholarship_id IS NULL;
-- ---------------------------------------------------------
-- 6. Ellevation Education Scholarship Program
-- ---------------------------------------------------------
INSERT INTO scholarships (
    scholarship_name, provider_id, official_url, normalized_url,
    discovery_source, state_id, national_vs_local, middle_high_both,
    award_min, award_max, number_of_awards, renewable,
    rolling_deadline, residency_requirement, financial_need_required,
    other_eligibility_requirements, application_method, verification_date,
    notes, national_theme_id, status, created_at, updated_at
)
SELECT
    'Ellevation Education Scholarship Program',
    p.provider_id,
    'https://scholarshipamerica.org/scholarship/ellevationeducation/',
    'https://scholarshipamerica.org/scholarship/ellevationeducation/',
    'Scholarship America',
    st.state_id,
    'National',
    'High School',
    2000.00,
    2000.00,
    10,
    'No',
    FALSE,
    'National',
    'Unknown',
    'High school senior who has been enrolled as an English Language Learner during K-12 education',
    'Online Form',
    '2026-10-10',
    'One-time $2,000 award; up to ten awards.',
    nt.national_theme_id,
    'Active',
    NOW(),
    NOW()
FROM providers p
JOIN states st ON st.state_code = 'National'
JOIN national_themes nt ON nt.theme_name = 'Corporate-sponsored programs'
LEFT JOIN scholarships existing
    ON existing.normalized_url = 'https://scholarshipamerica.org/scholarship/ellevationeducation/'
    OR (existing.scholarship_name = 'Ellevation Education Scholarship Program'
        AND existing.provider_id = p.provider_id)
WHERE p.provider_name = 'Ellevation Education'
  AND existing.scholarship_id IS NULL;
-- ---------------------------------------------------------
-- 7. American Water Impact Scholarship Program
-- ---------------------------------------------------------
INSERT INTO scholarships (
    scholarship_name, provider_id, official_url, normalized_url,
    discovery_source, state_id, national_vs_local, middle_high_both,
    award_min, award_max, number_of_awards, renewable,
    maximum_potential_value, rolling_deadline, residency_requirement,
    minimum_gpa, financial_need_required, essay_required,
    recommendation_required, transcript_test_required,
    community_service_requirement, leadership_requirement,
    other_eligibility_requirements, application_method, verification_date,
    notes, national_theme_id, status, created_at, updated_at
)
SELECT
    'American Water Impact Scholarship Program',
    p.provider_id,
    'https://scholarshipamerica.org/scholarship/american-water/',
    'https://scholarshipamerica.org/scholarship/american-water/',
    'Scholarship America',
    st.state_id,
    'National',
    'High School',
    10000.00,
    10000.00,
    10,
    'Yes',
    40000.00,
    FALSE,
    'Available in multiple eligible U.S. states, including Ohio',
    3.00,
    'Yes',
    'Yes',
    'Yes',
    'Yes',
    'Yes',
    'Yes',
    'High school seniors, graduates, or undergraduates pursuing a non-medical STEM or business major in an eligible state',
    'Online Form',
    '2026-10-10',
    'Per project rules, this is treated as national because it is open in multiple states.',
    nt.national_theme_id,
    'Active',
    NOW(),
    NOW()
FROM providers p
JOIN states st ON st.state_code = 'National'
JOIN national_themes nt ON nt.theme_name = 'Environment, agriculture, and natural resources'
LEFT JOIN scholarships existing
    ON existing.normalized_url = 'https://scholarshipamerica.org/scholarship/american-water/'
    OR (existing.scholarship_name = 'American Water Impact Scholarship Program'
        AND existing.provider_id = p.provider_id)
WHERE p.provider_name = 'American Water'
  AND existing.scholarship_id IS NULL;
-- ---------------------------------------------------------
-- 8. Prince George's County, Maryland Youth AI Mastery Scholarship
-- ---------------------------------------------------------
INSERT INTO scholarships (
    scholarship_name, provider_id, official_url, normalized_url,
    discovery_source, state_id, national_vs_local, middle_high_both,
    award_min, award_max, number_of_awards, renewable,
    application_deadline, rolling_deadline, residency_requirement,
    minimum_gpa, financial_need_required,
    other_eligibility_requirements, application_method, verification_date,
    notes, status, created_at, updated_at
)
SELECT
    'Prince George''s County, Maryland Youth AI Mastery Scholarship',
    p.provider_id,
    'https://scholarshipamerica.org/scholarship/pgai/',
    'https://scholarshipamerica.org/scholarship/pgai/',
    'Scholarship America',
    st.state_id,
    'State/Local',
    'High School',
    2500.00,
    2500.00,
    170,
    'No',
    '2026-10-15',
    FALSE,
    'Prince George''s County, Maryland',
    2.50,
    'Unknown',
    'Current junior or senior at a Prince George''s County public high school; must enroll in an eligible UMGC AI or Machine Learning online certificate program',
    'Online Form',
    '2026-10-10',
    'Real local scholarship currently listed as open on Scholarship America as of verification date.',
    'Active',
    NOW(),
    NOW()
FROM providers p
JOIN states st ON st.state_code = 'MD'
LEFT JOIN scholarships existing
    ON existing.normalized_url = 'https://scholarshipamerica.org/scholarship/pgai/'
    OR (existing.scholarship_name = 'Prince George''s County, Maryland Youth AI Mastery Scholarship'
        AND existing.provider_id = p.provider_id)
WHERE p.provider_name = 'Pull Up Fund'
  AND existing.scholarship_id IS NULL;
-- ---------------------------------------------------------
-- 9. Roy F. and Joann Cole Mitte Foundation Scholarship Program
-- ---------------------------------------------------------
INSERT INTO scholarships (
    scholarship_name, provider_id, official_url, normalized_url,
    discovery_source, state_id, national_vs_local, middle_high_both,
    award_min, award_max, renewable, rolling_deadline,
    residency_requirement, minimum_gpa, financial_need_required,
    other_eligibility_requirements, application_method, verification_date,
    notes, status, created_at, updated_at
)
SELECT
    'Roy F. and Joann Cole Mitte Foundation Scholarship Program',
    p.provider_id,
    'https://scholarshipamerica.org/scholarship/mittefoundation/',
    'https://scholarshipamerica.org/scholarship/mittefoundation/',
    'Scholarship America',
    st.state_id,
    'State/Local',
    'High School',
    5000.00,
    10000.00,
    'Unknown',
    FALSE,
    'Specified counties in Texas',
    3.00,
    'Yes',
    'High school senior graduating in 2026 from an eligible Texas county; plans full-time undergraduate study in Texas',
    'Online Form',
    '2026-10-10',
    'Real Texas scholarship administered by Scholarship America.',
    'Active',
    NOW(),
    NOW()
FROM providers p
JOIN states st ON st.state_code = 'TX'
LEFT JOIN scholarships existing
    ON existing.normalized_url = 'https://scholarshipamerica.org/scholarship/mittefoundation/'
    OR (existing.scholarship_name = 'Roy F. and Joann Cole Mitte Foundation Scholarship Program'
        AND existing.provider_id = p.provider_id)
WHERE p.provider_name = 'Mitte Foundation'
  AND existing.scholarship_id IS NULL;
-- ---------------------------------------------------------
-- 10. K. Arnold Eklund Scholarship Program
-- ---------------------------------------------------------
INSERT INTO scholarships (
    scholarship_name, provider_id, official_url, normalized_url,
    discovery_source, state_id, national_vs_local, middle_high_both,
    award_min, award_max, number_of_awards, renewable,
    maximum_potential_value, rolling_deadline, residency_requirement,
    financial_need_required, transcript_test_required,
    leadership_requirement, other_eligibility_requirements,
    application_method, verification_date, notes, status,
    created_at, updated_at
)
SELECT
    'K. Arnold Eklund Scholarship Program',
    p.provider_id,
    'https://scholarshipamerica.org/scholarship/eklund/',
    'https://scholarshipamerica.org/scholarship/eklund/',
    'Scholarship America',
    st.state_id,
    'State/Local',
    'High School',
    2000.00,
    2000.00,
    2,
    'Yes',
    8000.00,
    FALSE,
    'DeLaSalle High School or Edison High School in Minneapolis, Minnesota',
    'Yes',
    'Yes',
    'Yes',
    'High school senior pursuing a program leading to a business-related career',
    'Online Form',
    '2026-10-10',
    'Award may renew for up to three additional years, subject to program requirements.',
    'Active',
    NOW(),
    NOW()
FROM providers p
JOIN states st ON st.state_code = 'MN'
LEFT JOIN scholarships existing
    ON existing.normalized_url = 'https://scholarshipamerica.org/scholarship/eklund/'
    OR (existing.scholarship_name = 'K. Arnold Eklund Scholarship Program'
        AND existing.provider_id = p.provider_id)
WHERE p.provider_name = 'K. Arnold Eklund Scholarship Fund'
  AND existing.scholarship_id IS NULL;
-- ---------------------------------------------------------
-- Grade-level links
-- ---------------------------------------------------------
-- Juniors and seniors
INSERT INTO scholarship_grades (scholarship_id, grade_level_id)
SELECT s.scholarship_id, g.grade_level_id
FROM scholarships s
JOIN grade_levels g ON g.grade_number IN (11, 12)
LEFT JOIN scholarship_grades existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.grade_level_id = g.grade_level_id
WHERE existing.scholarship_id IS NULL
  AND s.scholarship_name IN (
    'NSHSS + DECA Scholarship 2027',
    'New York Life Golden Futures Scholarship',
    'Prince George''s County, Maryland Youth AI Mastery Scholarship'
);
-- Seniors
INSERT INTO scholarship_grades (scholarship_id, grade_level_id)
SELECT s.scholarship_id, g.grade_level_id
FROM scholarships s
JOIN grade_levels g ON g.grade_number = 12
LEFT JOIN scholarship_grades existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.grade_level_id = g.grade_level_id
WHERE existing.scholarship_id IS NULL
  AND s.scholarship_name IN (
    'CLA Foundation Opportunity Scholarship Program',
    'The Milliman Opportunity - U.S. Scholarship Program',
    'Equitable Excellence Scholarship Program',
    'Ellevation Education Scholarship Program',
    'American Water Impact Scholarship Program',
    'Roy F. and Joann Cole Mitte Foundation Scholarship Program',
    'K. Arnold Eklund Scholarship Program'
);

-- ---------------------------------------------------------
-- Category links
-- ---------------------------------------------------------

INSERT INTO scholarship_categories (scholarship_id, category_id)
SELECT s.scholarship_id, l.category_id
FROM scholarships s
JOIN categories l ON l.category_name IN ('Leadership')
LEFT JOIN scholarship_categories existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.category_id = l.category_id
WHERE s.scholarship_name = 'NSHSS + DECA Scholarship 2027'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_categories (scholarship_id, category_id)
SELECT s.scholarship_id, l.category_id
FROM scholarships s
JOIN categories l ON l.category_name IN ('Financial Need')
LEFT JOIN scholarship_categories existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.category_id = l.category_id
WHERE s.scholarship_name = 'CLA Foundation Opportunity Scholarship Program'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_categories (scholarship_id, category_id)
SELECT s.scholarship_id, l.category_id
FROM scholarships s
JOIN categories l ON l.category_name IN ('Financial Need', 'STEM')
LEFT JOIN scholarship_categories existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.category_id = l.category_id
WHERE s.scholarship_name = 'The Milliman Opportunity - U.S. Scholarship Program'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_categories (scholarship_id, category_id)
SELECT s.scholarship_id, l.category_id
FROM scholarships s
JOIN categories l ON l.category_name IN ('General')
LEFT JOIN scholarship_categories existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.category_id = l.category_id
WHERE s.scholarship_name = 'New York Life Golden Futures Scholarship'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_categories (scholarship_id, category_id)
SELECT s.scholarship_id, l.category_id
FROM scholarships s
JOIN categories l ON l.category_name IN ('Financial Need', 'Leadership')
LEFT JOIN scholarship_categories existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.category_id = l.category_id
WHERE s.scholarship_name = 'Equitable Excellence Scholarship Program'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_categories (scholarship_id, category_id)
SELECT s.scholarship_id, l.category_id
FROM scholarships s
JOIN categories l ON l.category_name IN ('General')
LEFT JOIN scholarship_categories existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.category_id = l.category_id
WHERE s.scholarship_name = 'Ellevation Education Scholarship Program'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_categories (scholarship_id, category_id)
SELECT s.scholarship_id, l.category_id
FROM scholarships s
JOIN categories l ON l.category_name IN ('Financial Need', 'STEM', 'Community Service', 'Leadership')
LEFT JOIN scholarship_categories existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.category_id = l.category_id
WHERE s.scholarship_name = 'American Water Impact Scholarship Program'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_categories (scholarship_id, category_id)
SELECT s.scholarship_id, l.category_id
FROM scholarships s
JOIN categories l ON l.category_name IN ('STEM')
LEFT JOIN scholarship_categories existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.category_id = l.category_id
WHERE s.scholarship_name = 'Prince George''s County, Maryland Youth AI Mastery Scholarship'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_categories (scholarship_id, category_id)
SELECT s.scholarship_id, l.category_id
FROM scholarships s
JOIN categories l ON l.category_name IN ('Financial Need')
LEFT JOIN scholarship_categories existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.category_id = l.category_id
WHERE s.scholarship_name = 'Roy F. and Joann Cole Mitte Foundation Scholarship Program'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_categories (scholarship_id, category_id)
SELECT s.scholarship_id, l.category_id
FROM scholarships s
JOIN categories l ON l.category_name IN ('Financial Need', 'Leadership')
LEFT JOIN scholarship_categories existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.category_id = l.category_id
WHERE s.scholarship_name = 'K. Arnold Eklund Scholarship Program'
  AND existing.scholarship_id IS NULL;

-- ---------------------------------------------------------
-- Field-of-study links
-- ---------------------------------------------------------
-- General/Undecided is the project fallback when no field restriction is listed.

INSERT INTO scholarship_fields (scholarship_id, field_id)
SELECT s.scholarship_id, l.field_id
FROM scholarships s
JOIN fields_of_study l ON l.field_name IN ('Business & Finance')
LEFT JOIN scholarship_fields existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.field_id = l.field_id
WHERE s.scholarship_name = 'NSHSS + DECA Scholarship 2027'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_fields (scholarship_id, field_id)
SELECT s.scholarship_id, l.field_id
FROM scholarships s
JOIN fields_of_study l ON l.field_name IN ('Business & Finance', 'Computer Science & IT')
LEFT JOIN scholarship_fields existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.field_id = l.field_id
WHERE s.scholarship_name = 'CLA Foundation Opportunity Scholarship Program'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_fields (scholarship_id, field_id)
SELECT s.scholarship_id, l.field_id
FROM scholarships s
JOIN fields_of_study l ON l.field_name IN ('Computer Science & IT', 'Business & Finance', 'Mathematics', 'Social Sciences')
LEFT JOIN scholarship_fields existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.field_id = l.field_id
WHERE s.scholarship_name = 'The Milliman Opportunity - U.S. Scholarship Program'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_fields (scholarship_id, field_id)
SELECT s.scholarship_id, l.field_id
FROM scholarships s
JOIN fields_of_study l ON l.field_name IN ('General/Undecided')
LEFT JOIN scholarship_fields existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.field_id = l.field_id
WHERE s.scholarship_name = 'New York Life Golden Futures Scholarship'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_fields (scholarship_id, field_id)
SELECT s.scholarship_id, l.field_id
FROM scholarships s
JOIN fields_of_study l ON l.field_name IN ('General/Undecided')
LEFT JOIN scholarship_fields existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.field_id = l.field_id
WHERE s.scholarship_name = 'Equitable Excellence Scholarship Program'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_fields (scholarship_id, field_id)
SELECT s.scholarship_id, l.field_id
FROM scholarships s
JOIN fields_of_study l ON l.field_name IN ('General/Undecided')
LEFT JOIN scholarship_fields existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.field_id = l.field_id
WHERE s.scholarship_name = 'Ellevation Education Scholarship Program'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_fields (scholarship_id, field_id)
SELECT s.scholarship_id, l.field_id
FROM scholarships s
JOIN fields_of_study l ON l.field_name IN ('Computer Science & IT', 'Engineering', 'Natural Sciences', 'Mathematics', 'Business & Finance')
LEFT JOIN scholarship_fields existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.field_id = l.field_id
WHERE s.scholarship_name = 'American Water Impact Scholarship Program'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_fields (scholarship_id, field_id)
SELECT s.scholarship_id, l.field_id
FROM scholarships s
JOIN fields_of_study l ON l.field_name IN ('Computer Science & IT')
LEFT JOIN scholarship_fields existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.field_id = l.field_id
WHERE s.scholarship_name = 'Prince George''s County, Maryland Youth AI Mastery Scholarship'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_fields (scholarship_id, field_id)
SELECT s.scholarship_id, l.field_id
FROM scholarships s
JOIN fields_of_study l ON l.field_name IN ('General/Undecided')
LEFT JOIN scholarship_fields existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.field_id = l.field_id
WHERE s.scholarship_name = 'Roy F. and Joann Cole Mitte Foundation Scholarship Program'
  AND existing.scholarship_id IS NULL;

INSERT INTO scholarship_fields (scholarship_id, field_id)
SELECT s.scholarship_id, l.field_id
FROM scholarships s
JOIN fields_of_study l ON l.field_name IN ('Business & Finance')
LEFT JOIN scholarship_fields existing
    ON existing.scholarship_id = s.scholarship_id
   AND existing.field_id = l.field_id
WHERE s.scholarship_name = 'K. Arnold Eklund Scholarship Program'
  AND existing.scholarship_id IS NULL;

-- Match the app's URL normalization (DuplicateChecker::normalize strips the
-- trailing slash), so duplicate checks recognize these sample records.
UPDATE scholarships
SET normalized_url = TRIM(TRAILING '/' FROM normalized_url)
WHERE normalized_url LIKE '%/';

COMMIT;
