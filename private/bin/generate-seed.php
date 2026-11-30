<?php
declare(strict_types=1);
// Development utility: rebuild the initial editorial SQL from the bundled content.
if (PHP_SAPI !== 'cli') exit(1);
$content = require dirname(__DIR__) . '/app/content.php';
function sql(mixed $value): string {
    if ($value === null) return 'NULL';
    if (is_int($value) || is_float($value)) return (string)$value;
    return "'" . addcslashes((string)$value, "\\'\0\n\r\032") . "'";
}
$out = ["-- Initial editorial seed. Run once after schema.sql on a new database.", '-- No administrator password, patient lead, review, rating or public price is seeded.', 'SET NAMES utf8mb4;', 'SET time_zone = \'+05:30\';', 'START TRANSACTION;'];
$out[] = 'INSERT INTO settings (setting_key,setting_value,setting_type,verification_note) VALUES
(\'clinic_name\',\'Sentra Clinic & Hospital\',\'text\',\'Official provider identity\'),
(\'phone_primary\',\'+91 93729 47075\',\'text\',\'Official primary phone and WhatsApp\'),
(\'phone_secondary\',\'022 4605 7489\',\'text\',\'Official landline\'),
(\'email\',\'sentramalad@gmail.com\',\'email\',\'Official contact email\'),
(\'address\',\'Shah Arcade 2, 002, First Floor, B Wing, Rani Sati Road, Malad East, Mumbai, Maharashtra 400097, India\',\'textarea\',\'Official Malad East address\'),
(\'parent_website\',\'https://sentraclinic.com/\',\'url\',\'Parent website\'),
(\'default_seo_title\',\'LASIK Surgery Mumbai | Sentra Clinic, Malad East\',\'text\',\'Default only; every public page has unique metadata\'),
(\'default_seo_description\',\'LASIK and refractive vision correction information, suitability assessment and appointments at Sentra Clinic & Hospital, Malad East.\',\'textarea\',\'Default description\'),
(\'verification_notes\',\'Confirm service/device availability, business hours, prices, credentials and named clinical review before launch.\',\'textarea\',\'Pre-launch editorial checklist\')
ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),setting_type=VALUES(setting_type),verification_note=VALUES(verification_note);';
foreach ($content['pages'] as $slug => $page) {
    $bodyParts = [];
    foreach (($page['sections'] ?? []) as $section) $bodyParts[] = '## ' . $section['heading'] . "\n\n" . $section['body'];
    $body = implode("\n\n", $bodyParts);
    $out[] = 'INSERT INTO pages (slug,h1,hero_subtitle,intro,body,page_template,status,canonical_url,seo_title,meta_description) VALUES (' . implode(',', [sql($slug),sql($page['h1']),sql($page['intro']),sql($page['intro']),sql($body),sql('clinical-page'),sql('published'),sql('https://lasiksurgerymumbai.net/' . $slug),sql($page['title']),sql($page['meta'])]) . ') ON DUPLICATE KEY UPDATE h1=VALUES(h1),hero_subtitle=VALUES(hero_subtitle),intro=VALUES(intro),body=VALUES(body),status=VALUES(status),canonical_url=VALUES(canonical_url),seo_title=VALUES(seo_title),meta_description=VALUES(meta_description);';
    $out[] = 'DELETE FROM content_blocks WHERE page_id=(SELECT id FROM pages WHERE slug=' . sql($slug) . ');';
    foreach (($page['sections'] ?? []) as $i => $section) {
        $out[] = 'INSERT INTO content_blocks (page_id,section_key,sequence,heading,body,visible) SELECT id,' . sql('section-' . ($i + 1)) . ',' . ($i + 1) . ',' . sql($section['heading']) . ',' . sql($section['body']) . ',1 FROM pages WHERE slug=' . sql($slug) . ';';
    }
}
$out[] = 'DELETE FROM faqs;';
foreach ($content['faqs'] as $i => [$group,$question,$answer]) {
    $out[] = 'INSERT INTO faqs (question,answer,grouping,page_slug,sort_order,status) VALUES (' . implode(',', [sql($question),sql($answer),sql($group), 'NULL', $i + 1, sql('published')]) . ');';
}
foreach ($content['articles'] as $article) {
    $published = $article['published_at'] ?? '2026-10-01 10:00:00';
    $out[] = 'INSERT INTO articles (slug,title,excerpt,body,category,author,reviewed_by,published_at,status,seo_title,seo_description) VALUES (' . implode(',', [sql($article['slug']),sql($article['title']),sql($article['excerpt']),sql($article['body']),sql($article['category']),sql($article['author'] ?? 'Sentra Editorial Team'),!empty($article['reviewed_by'])?sql($article['reviewed_by']):'NULL',sql($published),sql('published'),sql($article['seo_title'] ?? $article['title']),sql($article['seo_description'] ?? $article['excerpt'])]) . ') ON DUPLICATE KEY UPDATE title=VALUES(title),excerpt=VALUES(excerpt),body=VALUES(body),category=VALUES(category),author=VALUES(author),reviewed_by=VALUES(reviewed_by),published_at=VALUES(published_at),status=VALUES(status),seo_title=VALUES(seo_title),seo_description=VALUES(seo_description);';
}
$doctors = [
 ['dr-shraddha-sureka','Dr. Shraddha Sureka','Cornea & Refractive Surgery Specialist','Focused on refractive suitability, corneal health and personalised treatment discussions.','https://sentraclinic.com/'],
 ['dr-rohit-modi','Dr. Rohit Modi','Ophthalmologist · Retina & Comprehensive Eye Care','Broader eye-health assessment with an ophthalmology and retina focus.','https://sentraclinic.com/']
];
foreach ($doctors as [$slug,$name,$specialty,$description,$source]) {
    $out[] = 'INSERT INTO doctors (slug,name,specialty,credentials_text,description,portrait_media_id,source_reference,status) VALUES (' . implode(',', [sql($slug),sql($name),sql($specialty),sql(''),sql($description),'NULL',sql($source),sql('published')]) . ') ON DUPLICATE KEY UPDATE name=VALUES(name),specialty=VALUES(specialty),description=VALUES(description),source_reference=VALUES(source_reference),status=VALUES(status);';
}
$out[] = "INSERT INTO redirects (old_path,new_path,response_code,active) VALUES ('/lasik','/lasik-surgery-mumbai',301,1),('/contact','/contact-us',301,1),('/book','/book-lasik-evaluation',301,1) ON DUPLICATE KEY UPDATE new_path=VALUES(new_path),response_code=VALUES(response_code),active=1;";
$out[] = 'COMMIT;';
$file = dirname(__DIR__) . '/database/seed.sql';
file_put_contents($file, implode("\n", $out) . "\n");
echo "Wrote $file\n";
