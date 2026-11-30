-- Idempotently add publication-review dates for existing MySQL/MariaDB installs.
SET @has_article_reviewed_at = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'articles' AND column_name = 'reviewed_at'
);
SET @article_review_sql = IF(
  @has_article_reviewed_at = 0,
  'ALTER TABLE articles ADD COLUMN reviewed_at DATE NULL AFTER reviewed_by',
  'SELECT 1'
);
PREPARE article_review_stmt FROM @article_review_sql;
EXECUTE article_review_stmt;
DEALLOCATE PREPARE article_review_stmt;

SET @has_faq_reviewed_by = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'faqs' AND column_name = 'reviewed_by'
);
SET @faq_review_by_sql = IF(
  @has_faq_reviewed_by = 0,
  'ALTER TABLE faqs ADD COLUMN reviewed_by VARCHAR(160) NULL AFTER status',
  'SELECT 1'
);
PREPARE faq_review_by_stmt FROM @faq_review_by_sql;
EXECUTE faq_review_by_stmt;
DEALLOCATE PREPARE faq_review_by_stmt;

SET @has_faq_reviewed_at = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'faqs' AND column_name = 'reviewed_at'
);
SET @faq_review_at_sql = IF(
  @has_faq_reviewed_at = 0,
  'ALTER TABLE faqs ADD COLUMN reviewed_at DATE NULL AFTER reviewed_by',
  'SELECT 1'
);
PREPARE faq_review_at_stmt FROM @faq_review_at_sql;
EXECUTE faq_review_at_stmt;
DEALLOCATE PREPARE faq_review_at_stmt;
