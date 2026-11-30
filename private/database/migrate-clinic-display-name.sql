-- Update public-facing provider text to the clinic's requested display name.
-- Idempotent; preserves leads, accounts, and non-public operational data.
START TRANSACTION;

UPDATE settings
SET setting_value = REPLACE(setting_value, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital')
WHERE setting_value LIKE '%Sentra Clinic & Hospital%';

UPDATE pages
SET h1 = REPLACE(h1, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    hero_subtitle = REPLACE(hero_subtitle, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    intro = REPLACE(intro, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    body = REPLACE(body, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    seo_title = REPLACE(seo_title, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    meta_description = REPLACE(meta_description, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital')
WHERE h1 LIKE '%Sentra Clinic & Hospital%'
   OR hero_subtitle LIKE '%Sentra Clinic & Hospital%'
   OR intro LIKE '%Sentra Clinic & Hospital%'
   OR body LIKE '%Sentra Clinic & Hospital%'
   OR seo_title LIKE '%Sentra Clinic & Hospital%'
   OR meta_description LIKE '%Sentra Clinic & Hospital%';

UPDATE content_blocks
SET eyebrow = REPLACE(eyebrow, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    heading = REPLACE(heading, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    body = REPLACE(body, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    cta_label = REPLACE(cta_label, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    cta_link = REPLACE(cta_link, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital')
WHERE eyebrow LIKE '%Sentra Clinic & Hospital%'
   OR heading LIKE '%Sentra Clinic & Hospital%'
   OR body LIKE '%Sentra Clinic & Hospital%'
   OR cta_label LIKE '%Sentra Clinic & Hospital%'
   OR cta_link LIKE '%Sentra Clinic & Hospital%';

UPDATE doctors
SET name = REPLACE(name, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    specialty = REPLACE(specialty, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    credentials_text = REPLACE(credentials_text, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    description = REPLACE(description, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    source_reference = REPLACE(source_reference, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital')
WHERE name LIKE '%Sentra Clinic & Hospital%'
   OR specialty LIKE '%Sentra Clinic & Hospital%'
   OR credentials_text LIKE '%Sentra Clinic & Hospital%'
   OR description LIKE '%Sentra Clinic & Hospital%'
   OR source_reference LIKE '%Sentra Clinic & Hospital%';

UPDATE articles
SET title = REPLACE(title, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    excerpt = REPLACE(excerpt, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    body = REPLACE(body, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    category = REPLACE(category, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    author = REPLACE(author, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    seo_title = REPLACE(seo_title, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    seo_description = REPLACE(seo_description, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    seo_keywords = REPLACE(seo_keywords, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital')
WHERE title LIKE '%Sentra Clinic & Hospital%'
   OR excerpt LIKE '%Sentra Clinic & Hospital%'
   OR body LIKE '%Sentra Clinic & Hospital%'
   OR category LIKE '%Sentra Clinic & Hospital%'
   OR author LIKE '%Sentra Clinic & Hospital%'
   OR seo_title LIKE '%Sentra Clinic & Hospital%'
   OR seo_description LIKE '%Sentra Clinic & Hospital%'
   OR seo_keywords LIKE '%Sentra Clinic & Hospital%';

UPDATE faqs
SET question = REPLACE(question, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    answer = REPLACE(answer, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    grouping = REPLACE(grouping, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital')
WHERE question LIKE '%Sentra Clinic & Hospital%'
   OR answer LIKE '%Sentra Clinic & Hospital%'
   OR grouping LIKE '%Sentra Clinic & Hospital%';

UPDATE testimonials
SET source = REPLACE(source, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    display_name = REPLACE(display_name, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    testimonial_text = REPLACE(testimonial_text, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    source_url = REPLACE(source_url, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital')
WHERE source LIKE '%Sentra Clinic & Hospital%'
   OR display_name LIKE '%Sentra Clinic & Hospital%'
   OR testimonial_text LIKE '%Sentra Clinic & Hospital%'
   OR source_url LIKE '%Sentra Clinic & Hospital%';

UPDATE procedure_prices
SET technique = REPLACE(technique, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    included_services = REPLACE(included_services, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    excluded_services = REPLACE(excluded_services, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital')
WHERE technique LIKE '%Sentra Clinic & Hospital%'
   OR included_services LIKE '%Sentra Clinic & Hospital%'
   OR excluded_services LIKE '%Sentra Clinic & Hospital%';

UPDATE media_assets
SET alt_text = REPLACE(alt_text, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital'),
    caption = REPLACE(caption, 'Sentra Clinic & Hospital', 'Sentra Eye Hospital')
WHERE alt_text LIKE '%Sentra Clinic & Hospital%'
   OR caption LIKE '%Sentra Clinic & Hospital%';

COMMIT;
