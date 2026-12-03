<?php
/**
 * Cleans the HTML written in the admin editor: only the tags and attributes of an article survive.
 * Posts are sanitised when they are saved, so pages can print them as they are.
 */

declare(strict_types=1);

function sanitize_html(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }

    // tag => allowed attributes
    $allowed = [
        'p' => [], 'br' => [], 'hr' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'code' => [], 'pre' => [], 'kbd' => [], 'blockquote' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'h2' => [], 'h3' => [], 'h4' => [],
        'a' => ['href', 'title'],
        'img' => ['src', 'alt', 'width', 'height'],
        'figure' => [], 'figcaption' => [],
        'div' => ['class'],
    ];
    $dropWithContent = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'template', 'noscript', 'link', 'meta', 'head', 'title'];

    $doc = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="ea-root">' . $html . '</div>', LIBXML_NONET | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $root = $doc->getElementById('ea-root');
    if (!$root) {
        return '';
    }
    sanitize_node($root, $allowed, $dropWithContent);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    // empty paragraphs left by editors
    $out = preg_replace('#<p>(\s|&nbsp;|<br\s*/?>)*</p>#u', '', (string)$out);
    return trim((string)$out);
}

function sanitize_node(DOMNode $node, array $allowed, array $dropWithContent): void
{
    foreach (iterator_to_array($node->childNodes) as $child) {
        if ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction || $child instanceof DOMCdataSection) {
            $node->removeChild($child);
            continue;
        }
        if (!($child instanceof DOMElement)) {
            continue;
        }
        $tag = strtolower($child->tagName);
        if (in_array($tag, $dropWithContent, true)) {
            $node->removeChild($child);
            continue;
        }
        sanitize_node($child, $allowed, $dropWithContent);

        if (!isset($allowed[$tag])) {
            // unknown tag: keep what is inside it
            while ($child->firstChild) {
                $node->insertBefore($child->firstChild, $child);
            }
            $node->removeChild($child);
            continue;
        }

        foreach (iterator_to_array($child->attributes) as $attribute) {
            if (!in_array(strtolower($attribute->name), $allowed[$tag], true)) {
                $child->removeAttribute($attribute->name);
            }
        }

        if ($tag === 'a') {
            $href = sanitize_url($child->getAttribute('href'), ['http', 'https', 'mailto']);
            if ($href === '') {
                $child->removeAttribute('href');
            } else {
                $child->setAttribute('href', $href);
                if (preg_match('#^https?://#i', $href)) {
                    $child->setAttribute('rel', 'noopener');
                    $child->setAttribute('target', '_blank');
                }
            }
        } elseif ($tag === 'img') {
            $src = sanitize_url($child->getAttribute('src'), ['https']);
            if ($src === '') {
                $node->removeChild($child);
                continue;
            }
            $child->setAttribute('src', $src);
            $child->setAttribute('loading', 'lazy');
            if (!$child->hasAttribute('alt')) {
                $child->setAttribute('alt', '');
            }
            foreach (['width', 'height'] as $size) {
                if ($child->hasAttribute($size) && !ctype_digit($child->getAttribute($size))) {
                    $child->removeAttribute($size);
                }
            }
        } elseif ($tag === 'div') {
            // the only div of an article is the image gallery
            if ($child->getAttribute('class') !== 'gallery') {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
            }
        }
    }
}

/** A link is kept when it is relative to the site (/…, #…) or uses one of the allowed schemes. */
function sanitize_url(string $url, array $schemes): string
{
    $url = trim(preg_replace('/[\x00-\x20]+/', '', $url) ?? '');
    if ($url === '') {
        return '';
    }
    if ($url[0] === '#' || ($url[0] === '/' && !str_starts_with($url, '//'))) {
        return $url;
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, $schemes, true) ? $url : '';
}
