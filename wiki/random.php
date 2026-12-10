<?php
// wiki/random.php — Redirects to a random canonical FredWiki article.

declare(strict_types=1);

require_once __DIR__ . '/lib/wiki.php';

$article = wiki_random_article(__DIR__ . '/data/articles');
if ($article) {
    $slug = $article['slug'] ?? $article['article_id'];
    header('Location: /' . rawurlencode($slug), true, 302);
    exit;
}

header('Location: /', true, 302);
exit;
