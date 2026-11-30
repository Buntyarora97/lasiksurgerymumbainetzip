-- Add editorial focus/supporting keywords to articles, safely repeatable.
SET @column_exists = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'articles'
    AND column_name = 'seo_keywords'
);
SET @migration_sql = IF(
  @column_exists = 0,
  'ALTER TABLE articles ADD COLUMN seo_keywords TEXT NULL AFTER seo_description',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;
