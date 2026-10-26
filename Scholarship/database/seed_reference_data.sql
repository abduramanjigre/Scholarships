-- Pathways to Scholarships: reference seed data
-- Run the schema first, then run this file once on empty lookup tables.
-- Next load providers, scholarships, and then grade/category/field links.
-- Scholarship relationship inserts belong in the scholarship data file.

USE scholarships;

START TRANSACTION;

-- 1. Roles
INSERT INTO roles (role_name) VALUES
('Visitor'),
('Student'),
('Parent'),
('Administrator'),
('Super-admin');

-- 2. Grade Levels
INSERT INTO grade_levels (grade_number) VALUES
(6),
(7),
(8),
(9),
(10),
(11),
(12);

-- 3. States
INSERT INTO states (state_code, state_name) VALUES
('AL', 'Alabama'),
('AK', 'Alaska'),
('AZ', 'Arizona'),
('AR', 'Arkansas'),
('CA', 'California'),
('CO', 'Colorado'),
('CT', 'Connecticut'),
('DE', 'Delaware'),
('FL', 'Florida'),
('GA', 'Georgia'),
('HI', 'Hawaii'),
('ID', 'Idaho'),
('IL', 'Illinois'),
('IN', 'Indiana'),
('IA', 'Iowa'),
('KS', 'Kansas'),
('KY', 'Kentucky'),
('LA', 'Louisiana'),
('ME', 'Maine'),
('MD', 'Maryland'),
('MA', 'Massachusetts'),
('MI', 'Michigan'),
('MN', 'Minnesota'),
('MS', 'Mississippi'),
('MO', 'Missouri'),
('MT', 'Montana'),
('NE', 'Nebraska'),
('NV', 'Nevada'),
('NH', 'New Hampshire'),
('NJ', 'New Jersey'),
('NM', 'New Mexico'),
('NY', 'New York'),
('NC', 'North Carolina'),
('ND', 'North Dakota'),
('OH', 'Ohio'),
('OK', 'Oklahoma'),
('OR', 'Oregon'),
('PA', 'Pennsylvania'),
('RI', 'Rhode Island'),
('SC', 'South Carolina'),
('SD', 'South Dakota'),
('TN', 'Tennessee'),
('TX', 'Texas'),
('UT', 'Utah'),
('VT', 'Vermont'),
('VA', 'Virginia'),
('WA', 'Washington'),
('WV', 'West Virginia'),
('WI', 'Wisconsin'),
('WY', 'Wyoming'),
('National', 'National');

-- 4. Provider Types
INSERT INTO provider_types (provider_type_name) VALUES
('Foundation/Nonprofit'),
('Corporation'),
('College/University'),
('Government Agency'),
('Professional Association'),
('Community Organization'),
('Other');

-- 5. National Themes
INSERT INTO national_themes (theme_name) VALUES
('Arts, music, and design'),
('Asian American and Pacific Islander heritage'),
('Black/African American heritage'),
('Business, finance, and accounting'),
('Community college, transfer, graduate, and adult/returning students'),
('Community service and volunteering'),
('Computer science, data science, and IT'),
('Corporate-sponsored programs'),
('Education and teaching'),
('Engineering'),
('Environment, agriculture, and natural resources'),
('First-generation college students'),
('Foster youth and independent students'),
('Health, nursing, and pre-med'),
('Hispanic/Latino heritage'),
('Humanities and social sciences'),
('Law, public service, and government'),
('Leadership and civic engagement'),
('LGBTQ+ students'),
('Military, veterans, and military families'),
('Native American and Indigenous'),
('Professional associations'),
('Religious and faith-based'),
('Rural and small-town students'),
('Skilled trades and technical programs'),
('STEM general (math, physics, chemistry, biology)'),
('Students with disabilities'),
('Women-focused'),
('Writing, journalism, and communications');

-- 6. Categories
INSERT INTO categories (category_name) VALUES
('Academic Merit'),
('Financial Need'),
('STEM'),
('Community Service'),
('Leadership'),
('Athletics'),
('Arts and Creativity'),
('Career and Technical Education'),
('General');

-- 7. Fields of Study
INSERT INTO fields_of_study (field_name) VALUES
('Computer Science & IT'),
('Engineering'),
('Healthcare & Medicine'),
('Business & Finance'),
('Education'),
('Natural Sciences'),
('Mathematics'),
('Arts & Humanities'),
('Social Sciences'),
('Skilled Trades'),
('General/Undecided');

-- 8. Placeholder Development User
INSERT INTO users (
    role_id,
    first_name,
    last_name,
    email,
    password_hash,
    status,
    created_at,
    updated_at
)
SELECT
    role_id,
    'Dev',
    'User',
    'dev@example.com',
    'PLACEHOLDER_PASSWORD_HASH',
    'Active',
    NOW(),
    NOW()
FROM roles
WHERE role_name = 'Administrator';

COMMIT;
