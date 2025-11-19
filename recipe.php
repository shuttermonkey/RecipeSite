<?php
// Try to load Parsedown (case-sensitive filesystems need the exact case)
$__pdPath = __DIR__ . '/vendor/parsedown.php';
if (file_exists($__pdPath)) {
    require_once $__pdPath;
}
$Parsedown = class_exists('Parsedown') ? new Parsedown() : null;

$name = basename($_GET['name']);
$file = "./recipes/$name.md";

if (!file_exists($file)) {
    die('Recipe not found.');
}

$content = file_get_contents($file);
// ── Strip YAML front matter (allowed at top or right after first H1) and collect tags
$__yamlTags = [];
$__yamlBlock = null;
if (preg_match('/^(?:---\s*\n(.*?)\n---\s*|#.*?\n---\s*\n(.*?)\n---\s*)/s', $content, $__m)) {
    $__yamlBlock = trim($__m[1] ?: $__m[2]);
    // Remove the YAML from the content so it does not render
    $content = preg_replace('/^(?:---\s*\n.*?\n---\s*|#.*?\n---\s*\n.*?\n---\s*)/s', '', $content, 1);
    // Parse minimal YAML: tags: [a, b, c] (created/updated available if needed later)
    foreach (preg_split('/\r?\n/', $__yamlBlock) as $__line) {
        if (!preg_match('/^([A-Za-z0-9_]+):\s*(.*)$/', trim($__line), $__kv)) continue;
        $__key = strtolower($__kv[1]);
        $__val = trim($__kv[2]);
        if ($__key === 'tags' && preg_match('/\[(.*)\]/', $__val, $__arr)) {
            $__yamlTags = array_filter(array_map('trim', preg_split('/\s*,\s*/', $__arr[1])));
        }
    }
}

if ($Parsedown) {
    $html = $Parsedown->text($content);
} else {
    // Minimal fallback: headers, paragraphs, unordered/ordered lists
    $tmp = htmlspecialchars($content, ENT_QUOTES);
    $tmp = preg_replace('/^######\s*(.+)$/m', '<h6>$1</h6>', $tmp);
    $tmp = preg_replace('/^#####\s*(.+)$/m',  '<h5>$1</h5>', $tmp);
    $tmp = preg_replace('/^####\s*(.+)$/m',   '<h4>$1</h4>', $tmp);
    $tmp = preg_replace('/^###\s*(.+)$/m',    '<h3>$1</h3>', $tmp);
    $tmp = preg_replace('/^##\s*(.+)$/m',     '<h2>$1</h2>', $tmp);
    $tmp = preg_replace('/^#\s*(.+)$/m',      '<h1>$1</h1>', $tmp);
    $lines = preg_split('/\r?\n/', $tmp);
    $out = [];
    $inUl = false; $inOl = false;
    foreach ($lines as $line) {
        if (preg_match('/^\s*\*\s+(.+)/', $line, $lm)) {
            if (!$inUl) { $out[] = '<ul>'; $inUl = true; }
            $out[] = '<li>'.$lm[1].'</li>';
            continue;
        } else if ($inUl) { $out[] = '</ul>'; $inUl = false; }

        if (preg_match('/^\s*\d+\.\s+(.+)/', $line, $lm)) {
            if (!$inOl) { $out[] = '<ol>'; $inOl = true; }
            $out[] = '<li>'.$lm[1].'</li>';
            continue;
        } else if ($inOl) { $out[] = '</ol>'; $inOl = false; }

        if ($line === '') { $out[] = '<p></p>'; } else { $out[] = $line; }
    }
    if ($inUl) $out[] = '</ul>'; if ($inOl) $out[] = '</ol>';
    $html = implode("\n", $out);
}

// 1. Wrap the first <h1> in <div id="header">
$html = preg_replace_callback(
    '/<h1>(.*?)<\/h1>/i',
    function ($matches) {
        return '<div id="header"><h1>' . $matches[1] . '</h1></div>';
    },
    $html,
    1 // only the first match
);


$html = preg_replace_callback(
    '/<h2>(.*?)<\/h2>(.*?)(?=<h2>|<\/body>|$)/is',
    function ($matches) {
        $title = strtolower(trim($matches[1]));
        $id = preg_replace('/[^a-z0-9]+/', '-', $title);
        $id = trim($id, '-');
        return '<div id="' . $id . '"><h2>' . $matches[1] . '</h2>' . $matches[2] . '</div>';
    },
    $html
);

$image = file_exists("./images/$name.jpg") ? "$name.jpg" : (file_exists("./images/$name.png") ? "$name.png" : '');
?>

<!DOCTYPE html>
<html>
<head>
  <title><?= htmlspecialchars($name) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
  <div class="hero-image-card">
      <p id="back">
        <a href="index.php">
  <svg aria-hidden="true" focusable="false" role="img"
       xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
    <path fill="currentColor"
          d="M257.5 445.1l-22.2 22.2c-9.4 9.4-24.6 9.4-33.9 0L7 273c-9.4-9.4-9.4-24.6 0-33.9L201.4 44.7c9.4-9.4 24.6-9.4 33.9 0l22.2 22.2c9.5 9.5 9.3 25-.4 34.3L136.6 216H424c13.3 0 24 10.7 24 24v32c0 13.3-10.7 24-24 24H136.6l120.5 114.8c9.8 9.3 10 24.8.4 34.3z">
    </path>
  </svg>

  <span style="margin-left:0.5rem;">Back to Index</span>
</a>
      </a>
    </p>
  <?php if ($image): ?>
    <img class="hero-image" src="images/<?= $image ?>" alt="<?= htmlspecialchars($name) ?>">
  <?php endif; ?>
  </div>


  <div class="recipe-content">
    <?= $html ?>
  </div>
</body>
<?php if (!empty($__yamlTags)): ?>
  <hr>
  <div class="tag-cloud" style="font-size: 0.85rem; line-height: 1.6; margin: 12px 16px;">
    <div style="margin-bottom: 8px; opacity: 0.75;">Tags:</div>
    <div>
      <?php foreach ($__yamlTags as $__tag): ?>
        <a href="index.php" class="tag-pill" data-tag="<?= htmlspecialchars(strtolower($__tag), ENT_QUOTES) ?>" style="display:inline-block; margin:4px 6px; padding:4px 8px; border:1px solid #ddd; border-radius:12px; text-decoration:none;">
          #<?= htmlspecialchars($__tag) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
  <script>
    // (Optional) If you later teach index.php to read ?q=, switch to linking with that param instead
    document.querySelectorAll('.tag-pill').forEach(p => {
      p.addEventListener('click', (e) => {
        e.preventDefault();
        const t = e.currentTarget.getAttribute('data-tag') || '';
        window.location.href = 'index.php?q=' + encodeURIComponent(t);
      });
    });
  </script>
<?php endif; ?>
</html>