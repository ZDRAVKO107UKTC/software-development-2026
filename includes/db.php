<?php
// Връзка с базата данни (SQLite чрез PDO - не изисква отделен сървър)
function getDb() {
    static $pdo = null;
    if ($pdo === null) {
        $dir = __DIR__ . '/../data';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $pdo = new PDO('sqlite:' . $dir . '/site.sqlite');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // създаваме таблицата, ако още я няма
        $pdo->exec("CREATE TABLE IF NOT EXISTS posts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            content TEXT NOT NULL,
            created TEXT NOT NULL
        )");
    }
    return $pdo;
}

// Оставя само форматирането, което редакторът прави. Всичко друго (скриптове, onerror, javascript: ...) отпада.
function cleanHtml(string $html): string {
    $allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'h1', 'h2', 'h3', 'ol', 'ul', 'li', 'a', 'span', 'blockquote', 'pre', 'code'];

    $doc = new DOMDocument();
    $doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_NOERROR | LIBXML_NOWARNING);
    $root = $doc->getElementsByTagName('div')->item(0);

    foreach (iterator_to_array((new DOMXPath($doc))->query('.//node()', $root)) as $node) {
        if ($node instanceof DOMText && !($node instanceof DOMCdataSection)) {
            continue;
        }
        if (!($node instanceof DOMElement) || in_array($node->nodeName, ['script', 'style'], true)) {
            $node->parentNode?->removeChild($node);
            continue;
        }
        if (!in_array($node->nodeName, $allowed, true)) {
            // непознат таг: махаме го, но пазим текста в него
            while ($node->firstChild) {
                $node->parentNode->insertBefore($node->firstChild, $node);
            }
            $node->parentNode->removeChild($node);
            continue;
        }
        foreach (iterator_to_array($node->attributes) as $attr) {
            $ok = match ($attr->name) {
                'href' => $node->nodeName === 'a' && preg_match('#^(https?://|mailto:)#i', $attr->value),
                'class' => preg_match('/^ql-[\w-]+( ql-[\w-]+)*$/', $attr->value),
                'data-list' => in_array($attr->value, ['ordered', 'bullet'], true),
                default => false,
            };
            if (!$ok) {
                $node->removeAttribute($attr->name);
            }
        }
    }

    $clean = '';
    foreach ($root->childNodes as $child) {
        $clean .= $doc->saveHTML($child);
    }
    return $clean;
}
