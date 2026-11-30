<?php
declare(strict_types=1);

final class BlogController
{
    public function index(): void
    {
        $page = max(1, (int)($_GET['page'] ?? 1)); $search = Validator::text($_GET['q'] ?? '', 80);
        $data = Article::paginate($page, 9, $search);
        if ($page > $data['pages'] && $data['total'] > 0) { (new PageController())->notFound(); return; }
        $blueprint = SeoBlueprint::page('blog');
        $title = $page > 1 ? (($blueprint['title'] ?? 'LASIK Blog') . ' | Page ' . $page) : ($blueprint['title'] ?? 'LASIK Patient Education Blog');
        $description = $blueprint['description'] ?? 'Read balanced guides on LASIK eligibility, procedures, recovery and consultation questions.';
        $canonicalPath = 'blog' . ($page > 1 ? '?page=' . $page : '');
        page_view('pages/blog-list', ['meta' => [
            'title' => $title,
            'description' => $description,
            'keywords' => $page === 1 ? ($blueprint['keywords'] ?? '') : '',
            'exact_blueprint' => $page === 1 && $blueprint !== null,
            'canonical' => Seo::canonical($canonicalPath),
            'noindex' => $search !== '',
            'schema' => [Seo::webPage(['title' => $title, 'description' => $description, 'exact_blueprint' => $page === 1 && $blueprint !== null], $canonicalPath)],
            'breadcrumbs' => [['name' => 'Home', 'url' => config('base_url') . '/'], ['name' => 'Blog', 'url' => Seo::canonical('blog')]],
        ], 'pageHeading' => $blueprint['h1'] ?? 'LASIK Articles for Better Questions', 'pagination' => $data, 'search' => $search]);
    }
    public function show(string $slug): void
    {
        $article = Article::find($slug); if (!$article) { (new PageController())->notFound(); return; }
        $article['body'] = preg_replace(
            '/Medical note: This article is general education and has not yet received named clinician review\\.[^\\r\\n]*/iu',
            'Medical note: This is general education and does not replace personal advice from an ophthalmologist.',
            (string)$article['body']
        ) ?? (string)$article['body'];
        $blueprint = SeoBlueprint::article($slug);
        if ($blueprint) {
            $article['title'] = $blueprint['title'];
            $article['seo_title'] = $blueprint['meta_title'];
            $article['seo_description'] = $blueprint['description'];
            $article['seo_keywords'] = $blueprint['keywords'];
        }
        $articleTitle = $article['seo_title'] ?? ($article['title'] . ' | Sentra LASIK');
        $articleDescription = $article['seo_description'] ?? $article['excerpt'];
        $articleKeywords = trim((string)($article['seo_keywords'] ?? ''));
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $article['title'],
            'description' => $articleDescription,
            'datePublished' => date(DATE_ATOM, strtotime($article['published_at'])),
            'author' => ['@type' => 'Organization', 'name' => $article['author']],
            'publisher' => ['@id' => config('base_url') . '#clinic'],
            'mainEntityOfPage' => Seo::canonical('blog/' . $slug),
        ];
        if ($articleKeywords !== '') $schema['keywords'] = $articleKeywords;
        if (!empty($article['updated_at'])) $schema['dateModified'] = date(DATE_ATOM, strtotime($article['updated_at']));
        if (!empty($article['reviewed_by'])) $schema['reviewedBy'] = ['@type' => 'Person', 'name' => $article['reviewed_by']];
        $schemas = [Seo::webPage(['title' => $articleTitle, 'description' => $articleDescription, 'exact_blueprint' => $blueprint !== null], 'blog/' . $slug), $schema];
        $articleFaqs = Article::faqPairs((string)$article['body']);
        if ($articleFaqs && !empty($article['reviewed_by']) && !empty($article['reviewed_at'])) $schemas[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($faq) => ['@type' => 'Question', 'name' => $faq['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']]], $articleFaqs)];
        page_view('pages/blog-detail', ['meta' => [
            'title' => $articleTitle,
            'description' => $articleDescription,
            'canonical' => Seo::canonical('blog/' . $slug),
            'keywords' => $articleKeywords,
            'exact_blueprint' => $blueprint !== null,
            'og_type' => 'article',
            'schema' => $schemas,
            'breadcrumbs' => [['name' => 'Home', 'url' => config('base_url') . '/'], ['name' => 'Blog', 'url' => Seo::canonical('blog')], ['name' => $article['title'], 'url' => Seo::canonical('blog/' . $slug)]],
        ], 'article' => $article, 'related' => array_slice(Article::related($slug), 0, 2)]);
    }
}
