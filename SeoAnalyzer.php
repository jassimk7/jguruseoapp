// File: src/SeoAnalyzer.php
<?php
// Minimal analyzer with meta + heading extraction and basic checks.

class SeoAnalyzer {
    public static function fetchUrl(string $url, int $timeout = 5): ?string {
        if (!preg_match('#^https?://#', $url)) return null;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_USERAGENT, 'MiniSurferBot/1.0');
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $html = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code >= 200 && $code < 400 && $html) return $html;
        return null;
    }

    public static function htmlToText(string $html): string {
        $html = preg_replace('#<script.*?>.*?</script>#is', '', $html);
        $html = preg_replace('#<style.*?>.*?</style>#is', '', $html);
        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }

    public static function extractMetaAndHeadings(string $html): array {
        $out = [
            'meta_title' => null,
            'meta_description' => null,
            'title_len' => 0,
            'meta_len' => 0,
            'headings' => [ 'h1'=>[], 'h2'=>[], 'h3'=>[], 'h4'=>[], 'h5'=>[], 'h6'=>[] ],
            'h1_count' => 0,
            'hints' => [],
        ];

        // Title
        if (preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m)) {
            $title = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES|ENT_HTML5, 'UTF-8'));
            $out['meta_title'] = $title;
            $out['title_len'] = mb_strlen($title);
        }

        // Meta description (first meta name="description")
        if (preg_match('#<meta\s+[^>]*name=["\']description["\'][^>]*>#is', $html, $m)) {
            if (preg_match('#content=["\'](.*?)["\']#is', $m[0], $c)) {
                $desc = trim(html_entity_decode($c[1], ENT_QUOTES|ENT_HTML5, 'UTF-8'));
                $out['meta_description'] = $desc;
                $out['meta_len'] = mb_strlen($desc);
            }
        } else {
            // also try meta description with attributes in any order
            if (preg_match('#<meta[^>]*content=["\'](.*?)["\'][^>]*name=["\']description["\'][^>]*>#is', $html, $m2)) {
                $desc = trim(html_entity_decode($m2[1], ENT_QUOTES|ENT_HTML5, 'UTF-8'));
                $out['meta_description'] = $desc;
                $out['meta_len'] = mb_strlen($desc);
            }
        }

        // Headings extraction
        foreach (range(1,6) as $n) {
            $tag = "h$n";
            if (preg_match_all("#<{$tag}[^>]*>(.*?)</{$tag}>#is", $html, $mh)) {
                foreach ($mh[1] as $htext) {
                    $clean = trim(html_entity_decode(strip_tags($htext), ENT_QUOTES|ENT_HTML5, 'UTF-8'));
                    if ($clean === '') continue;
                    $out['headings'][$tag][] = $clean;
                }
            }
        }
        $out['h1_count'] = count($out['headings']['h1']);

        // Simple hints
        if (empty($out['meta_title'])) $out['hints'][] = 'Missing <title> tag.';
        else {
            if ($out['title_len'] < 30) $out['hints'][] = 'Title is short (<30 chars).';
            if ($out['title_len'] > 70) $out['hints'][] = 'Title is long (>70 chars).';
        }
        if (empty($out['meta_description'])) $out['hints'][] = 'Missing meta description.';
        else {
            if ($out['meta_len'] < 70) $out['hints'][] = 'Meta description is short (<70 chars).';
            if ($out['meta_len'] > 160) $out['hints'][] = 'Meta description is long (>160 chars).';
        }
        if ($out['h1_count'] === 0) $out['hints'][] = 'No H1 found — consider adding one.';
        if ($out['h1_count'] > 1) $out['hints'][] = 'Multiple H1 tags found — usually only one is recommended.';

        return $out;
    }

    public static function analyze(string $text, ?string $keyword = null): array {
        $text = trim($text);
        $wordList = preg_split('/\s+/u', mb_strtolower($text));
        $wordList = array_filter($wordList, function($w){ return preg_match('/\p{L}/u', $w); });
        $wordCount = count($wordList);

        $freq = [];
        foreach ($wordList as $w) {
            $w = preg_replace('/[^\p{L}\p{N}\'-]/u', '', $w);
            if ($w === '') continue;
            $freq[$w] = ($freq[$w] ?? 0) + 1;
        }
        arsort($freq);
        $topWords = array_slice($freq, 0, 20, true);

        $keywordCount = 0;
        $keywordDensity = 0.0;
        if ($keyword) {
            $k = mb_strtolower($keyword);
            $escaped = preg_quote($k, '/');
            if (preg_match_all("/\b{$escaped}\b/iu", $text, $m)) {
                $keywordCount = count($m[0]);
            }
            if ($wordCount > 0) $keywordDensity = round(100 * $keywordCount / $wordCount, 3);
        }

        $sentenceCount = max(1, preg_match_all('/[.!?]+/', $text));
        $syllableCount = self::estimateSyllables(implode(' ', array_keys($freq)));
        $flesch = 206.835 - 1.015 * ($wordCount / $sentenceCount) - 84.6 * ($syllableCount / max(1, $wordCount));
        $flesch = round($flesch, 2);

        $suggestions = [];
        if ($wordCount < 300) $suggestions[] = 'Content is short — aim for 800+ words on competitive pages.';
        if ($keyword && $keywordDensity < 0.5) $suggestions[] = 'Target keyword density is low — use the keyword more naturally.';
        if ($flesch < 50) $suggestions[] = 'Text is hard to read — short sentences and simpler words improve readability.';
        if (empty($suggestions)) $suggestions[] = 'Content looks OK; consider adding headings, images, and internal links.';

        return [
            'word_count' => $wordCount,
            'keyword' => $keyword,
            'keyword_count' => $keywordCount,
            'keyword_density_percent' => $keywordDensity,
            'top_words' => array_slice($topWords, 0, 15, true),
            'flesch_reading_ease' => $flesch,
            'suggestions' => $suggestions,
        ];
    }

    private static function estimateSyllables(string $text): int {
        $words = preg_split('/\s+/', $text);
        $sy = 0;
        foreach ($words as $w) {
            $w = strtolower($w);
            $w = preg_replace('/[^a-z]/', '', $w);
            if ($w === '') continue;
            $w = preg_replace('/e$/', '', $w);
            preg_match_all('/[aeiouy]+/', $w, $m);
            $count = count($m[0]);
            $sy += max(1, $count);
        }
        return $sy;
    }

     public static function getSerpResultsViaSerpApi(string $keyword, int $limit = 5, string $apiKey = null): array {
        if (empty($apiKey)) return [];
        $q = urlencode($keyword);
        // SerpAPI Google JSON endpoint pattern
        $url = "https://serpapi.com/search.json?q={$q}&engine=google&num={$limit}&api_key=" . urlencode($apiKey);
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_USERAGENT, 'MiniSurferBot/1.0');
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code < 200 || $code >= 400 || !$resp) return [];

        $json = json_decode($resp, true);
        if (!is_array($json)) return [];
        $out = [];
        // SerpAPI 'organic_results' usually holds results
        if (!empty($json['organic_results']) && is_array($json['organic_results'])) {
            foreach ($json['organic_results'] as $r) {
                if (count($out) >= $limit) break;
                $title = $r['title'] ?? ($r['position'] ?? '');
                $link = $r['link'] ?? ($r['url'] ?? '');
                if (!empty($link)) $out[] = ['title' => $title, 'link' => $link];
            }
        }
        return $out;
    }

    /**
     * Lightweight DuckDuckGo HTML parse to extract organic result links.
     * This is a fragile fallback and may break / be rate-limited.
     */
    public static function getSerpResultsDuckDuckGo(string $keyword, int $limit = 5): array {
        $q = urlencode($keyword);
        $ddgUrl = "https://html.duckduckgo.com/html/?q={$q}";
        $ch = curl_init($ddgUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_USERAGENT, 'MiniSurferBot/1.0');
        // DuckDuckGo requires some headers sometimes
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: text/html']);
        $html = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code < 200 || $code >= 400 || !$html) return [];

        $out = [];
        // Parse result anchors from the HTML view (search for result links)
        // This regex targets <a rel="nofollow" class="result__a" href="...">Title</a> or generic anchors.
        // It's intentionally permissive but fragile.
        if (preg_match_all('#<a[^>]+class=["\'][^"\']*result__a[^"\']*["\'][^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#is', $html, $m)) {
            foreach ($m[1] as $i => $link) {
                if (count($out) >= $limit) break;
                $title = strip_tags($m[2][$i] ?? '');
                // duckduckgo sometimes returns redirects — use url as-is
                $out[] = ['title' => trim(html_entity_decode($title)), 'link' => $link];
            }
        } else {
            // fallback: generic anchors inside results
            if (preg_match_all('#<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#is', $html, $ma)) {
                foreach ($ma[1] as $i => $link) {
                    if (count($out) >= $limit) break;
                    $title = strip_tags($ma[2][$i] ?? '');
                    // Heuristic: accept http(s) links not pointing to DuckDuckGo
                    if (preg_match('#^https?://#', $link) && !preg_match('#duckduckgo\.com#i', $link)) {
                        $out[] = ['title' => trim(html_entity_decode($title)), 'link' => $link];
                    }
                }
            }
        }
        // normalize unique by link
        $uniq = [];
        $final = [];
        foreach ($out as $r) {
            $l = strtok($r['link'], '#'); // drop fragment for uniqueness
            if (isset($uniq[$l])) continue;
            $uniq[$l] = true;
            $final[] = $r;
            if (count($final) >= $limit) break;
        }
        return $final;
    }

    /**
     * High-level wrapper to get top competitor results.
     * Will use SerpAPI if $apiKey provided, else fall back to DuckDuckGo parsing.
     * Returns array of ['title'=>'', 'link'=>'', 'source'=>'serpapi|duckduckgo'].
     */
    public static function getTopCompetitors(string $keyword, int $limit = 5, ?string $apiKey = null): array {
        $res = [];
        if (!empty($apiKey)) {
            $res = self::getSerpResultsViaSerpApi($keyword, $limit, $apiKey);
            if (!empty($res)) {
                // tag source
                return array_map(function($r){ $r['source']='serpapi'; return $r; }, $res);
            }
        }
        // fallback
        $res = self::getSerpResultsDuckDuckGo($keyword, $limit);
        return array_map(function($r){ $r['source']='duckduckgo'; return $r; }, $res);
    }

}
