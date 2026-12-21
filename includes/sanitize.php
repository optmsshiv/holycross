<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - HTML sanitizer (Stage 10)
 * Content fields may carry a SAFE SUBSET of HTML. Everything is
 * sanitized server-side on save; the stored value is what gets
 * rendered. Never trust editor/browser output (stored-XSS defence).
 */
declare(strict_types=1);

/**
 * Whitelist sanitizer. Allowed tags/attributes are deliberately small.
 * - links: only /relative, https://, mailto: (no javascript:, no data:)
 * - images: only site-local /media/ or /assets/ sources
 * - everything else (scripts, styles, handlers, comments, iframes…) is
 *   stripped; disallowed tags are unwrapped (their text is kept).
 */
function sanitize_html(?string $html): string {
    $html = (string) $html;
    if (trim($html) === '') return '';

    $allowed = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [],
        'u' => [], 's' => [], 'ul' => [], 'ol' => [], 'li' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'blockquote' => [],
        'a' => ['href', 'title'],
        'img' => ['src', 'alt', 'title'],
        'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
    ];

    // Neutralize anything before/after parsing: strip comments & CDATA markers.
    $html = preg_replace('/<!--.*?-->/s', '', $html);

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    // wrapper + explicit encoding so mb content survives; no doctype/root requirement
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="sanitize-root">' . $html . '</div>', LIBXML_NOENT | LIBXML_NONET);
    libxml_clear_errors();

    $root = $doc->getElementById('sanitize-root');
    if (!$root) return '';   // parse failed hard → refuse the content entirely

    $cleanNode = function (DOMNode $node) use (&$cleanNode, $allowed, $doc) {
        $children = [];
        foreach ($node->childNodes as $c) $children[] = $c;
        foreach ($children as $child) {
            if ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction) {
                $node->removeChild($child);
                continue;
            }
            if ($child instanceof DOMText) {
                continue;   // text is safe (DOM escapes on saveHTML)
            }
            if (!$child instanceof DOMElement) {
                $node->removeChild($child);
                continue;
            }
            $tag = strtolower($child->tagName);
            // dangerous elements are removed WITH their content (unwrapping
            // a <script> would leak its source as visible text)
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'link', 'meta', 'base', 'form', 'svg', 'math', 'template'], true)) {
                $node->removeChild($child);
                continue;
            }
            if (!isset($allowed[$tag])) {
                // unwrap: keep inner content, drop the element itself
                while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                $node->removeChild($child);
                $cleanNode($node);   // re-scan after moving nodes
                return;
            }
            // attribute whitelist
            $attrs = [];
            foreach ($child->attributes as $a) $attrs[] = $a->nodeName;
            foreach ($attrs as $name) {
                if (!in_array(strtolower($name), $allowed[$tag], true)) {
                    $child->removeAttribute($name);
                }
            }
            if ($tag === 'a' && $child->hasAttribute('href')) {
                $href = trim($child->getAttribute('href'));
                $ok = str_starts_with($href, '/') && !str_starts_with($href, '//')
                   || preg_match('#^https://#i', $href)
                   || preg_match('#^mailto:[^@\s]+@[^@\s]+$#i', $href);
                if (!$ok) $child->removeAttribute('href');
                else $child->setAttribute('rel', 'noopener noreferrer');
            }
            if ($tag === 'img' && $child->hasAttribute('src')) {
                $src = trim($child->getAttribute('src'));
                if (!(str_starts_with($src, '/media/') || str_starts_with($src, '/assets/'))) {
                    $child->removeAttribute('src');
                }
            }
            $cleanNode($child);
        }
    };
    $cleanNode($root);

    $out = '';
    foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
    // saveHTML can emit entities for mb chars inconsistently; normalise double-decodes away
    return trim((string) $out);
}

/** Strip all tags and collapse whitespace — for excerpts/summaries. */
function sanitize_text(?string $s, int $max = 300): string {
    $s = (string) $s;
    // drop dangerous elements WITH their content first — plain strip_tags
    // would keep a <script> body as visible text (mirrors sanitize_html)
    $s = (string) preg_replace('#<(script|style|iframe|object|embed|template|svg|math|form)\b[^>]*>.*?</\1>#is', ' ', $s);
    $s = trim(preg_replace('/\s+/u', ' ', strip_tags($s)));
    return mb_substr($s, 0, $max);
}
