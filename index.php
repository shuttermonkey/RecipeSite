<?php
// Ensure correct timezone for "last week" checks
@date_default_timezone_set('America/New_York');

$recipesDir = './recipes/';
$recipes = glob($recipesDir . '*.md');

$recipeList = [];
$allTags = [];

function parse_front_matter($content) {
    $meta = [
        'created' => null,
        'updated' => null,
        'tags' => []
    ];
    // Capture YAML front matter between first pair of --- lines, either at start or after first H1
    if (preg_match('/^(?:---\s*\n(.*?)\n---\s*|#.*?\n---\s*\n(.*?)\n---\s*)/s', $content, $m)) {
        $yaml = trim($m[1] ?: $m[2]);
        // Very light YAML parsing for key: value and arrays like [a, b, c]
        foreach (preg_split('/\r?\n/', $yaml) as $line) {
            if (!preg_match('/^([A-Za-z0-9_]+):\s*(.*)$/', trim($line), $kv)) continue;
            $key = strtolower($kv[1]);
            $val = trim($kv[2]);
            if ($key === 'tags') {
                // Expect forms like: [a, b, c] or []
                if (preg_match('/\[(.*)\]/', $val, $arr)) {
                    $items = array_filter(array_map(function($s){ return trim($s); }, preg_split('/\s*,\s*/', $arr[1])));
                    $meta['tags'] = $items;
                }
            } elseif ($key === 'created' || $key === 'updated') {
                // Expect YYYY-MM-DD
                $meta[$key] = $val !== '' ? $val : null;
            }
        }
    }
    return $meta;
}

function within_last_week($dateStr) {
    if (!$dateStr) return false;
    try {
        $d = new DateTime($dateStr);
    } catch (Exception $e) {
        return false;
    }
    $now = new DateTime('now');
    $diff = $now->diff($d);
    // If date is in the future, do not mark
    if ($d > $now) return false;
    return ($diff->days <= 30);
}

foreach ($recipes as $file) {
    $filename = basename($file, '.md');
    $content = file_get_contents($file);

    // Title (first Markdown H1)
    preg_match('/^#\s+(.+)$/m', $content, $title);

    // Info section (keep existing pattern for backward compatibility)
    preg_match('/##\s+info\s+\* Prep and cooking time: (.+)\s+\* (\d+) servings/i', $content, $info);

    // Parse YAML front matter
    $fm = parse_front_matter($content);
    $tags = array_map('trim', $fm['tags']);

    // Backward-compatibility: If no front-matter tags, try legacy ## tags section with (tag)
    if (empty($tags)) {
        if (preg_match('/##\s*tags\b(.*)/is', $content, $m)) {
            if (preg_match_all('/\(([^)]+)\)/', $m[1], $tagMatches)) {
                $tags = array_map('trim', $tagMatches[1]);
            }
        }
    }

    // Build unique tag list (case-insensitive, keep first-seen display case)
    foreach ($tags as $t) {
        $lk = strtolower($t);
        if (!isset($allTags[$lk])) $allTags[$lk] = $t;
    }

    // Determine badges based on created/updated within last week
    $badge = '';
    if (within_last_week($fm['created'])) {
        $badge = 'new';
    } elseif (within_last_week($fm['updated'])) {
        $badge = 'updated';
    }

    $recipeList[] = [
        'title' => $title[1] ?? $filename,
        'slug' => $filename,
        'time' => $info[1] ?? '',
        'servings' => $info[2] ?? '',
        'image' => file_exists("./images/$filename.jpg") ? "$filename.jpg" : (file_exists("./images/$filename.png") ? "$filename.png" : ''),
        'tags' => $tags,
        'dataTags' => implode(',', array_map('strtolower', $tags)),
        'badge' => $badge
    ];
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Recipe Index</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="assets/styles.css">
  <style>
    /* minimal inline additions for badge rendering */
    .polaroid-photo { position: relative; }
    .badge-overlay { position:absolute; top:6px; left:6px; width:40px; height:auto; display:block; }
  </style>
</head>
<body>
 <header class="topbar">
  <div class="topbar-title"><a href="index.php">Family Recipes</a></div>
  <div class="topbar-actions">
    <input type="text" id="searchBox" placeholder="Filter by name or tag..." onkeyup="filterRecipes()">
    <button class="filter-button" title="Filter">
      &#x1F50D;
    </button>
  </div>
</header>

<div class="polaroid-grid">
  <?php foreach ($recipeList as $recipe): ?>
    <div class="polaroid-card" data-title="<?= strtolower($recipe['title']) ?>" data-tags="<?= htmlspecialchars($recipe['dataTags'], ENT_QUOTES) ?>">
      <a href="recipe.php?name=<?= urlencode($recipe['slug']) ?>">
        <div class="polaroid-photo">
          <?php if ($recipe['image']): ?>
            <img src="images/<?= $recipe['image'] ?>" alt="<?= $recipe['title'] ?>">
          <?php endif; ?>
          <?php if ($recipe['badge'] === 'new'): ?>
            <img class="badge-overlay" src="images/new.png" alt="New">
          <?php elseif ($recipe['badge'] === 'updated'): ?>
            <img class="badge-overlay" src="images/updated.png" alt="Updated">
          <?php endif; ?>
        </div>
        <div class="polaroid-caption"><?= $recipe['title'] ?></div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<hr>
<div class="tag-cloud" style="font-size: 0.85rem; line-height: 1.6; margin: 12px 16px;">
  <?php if (!empty($allTags)): ?>
    <?php ksort($allTags); ?>
    <div style="margin-bottom: 8px; opacity: 0.75;">Browse by tag:</div>
    <div>
      <?php foreach ($allTags as $lk => $display): ?>
        <a href="#" class="tag-pill" data-tag="<?= htmlspecialchars($lk, ENT_QUOTES) ?>" style="display:inline-block; margin:4px 6px; padding:4px 8px; border:1px solid #ddd; border-radius:12px; text-decoration:none;">
          #<?= htmlspecialchars($display) ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
function normalizeTagInput(s) {
  return (s || '')
    .toLowerCase()
    .replace(/[()#]/g, '')
    .trim();
}

function filterRecipes() {
  const raw = document.getElementById('searchBox').value;
  const needle = normalizeTagInput(raw);
  const cards = document.querySelectorAll('.polaroid-card');

  if (!needle) {
    cards.forEach(card => { card.style.display = ''; });
    return;
  }

  cards.forEach(card => {
    const title = (card.dataset.title || '');
    const tags = (card.dataset.tags || '');
    const tagList = tags ? tags.split(',').map(t => t.trim()) : [];

    const matchTitle = title.includes(needle);
    const matchTag = needle && tagList.some(t => t.startsWith(needle));

    card.style.display = (matchTitle || matchTag) ? '' : 'none';
  });

  // Filter tag pills in the tag cloud (show only tags that start with the needle)
  const pills = document.querySelectorAll('.tag-pill');
  if (!needle) {
    pills.forEach(p => p.style.display = '');
  } else {
    pills.forEach(p => {
      const t = (p.getAttribute('data-tag') || '').toLowerCase();
      p.style.display = t.startsWith(needle) ? '' : 'none';
    });
  }
}

// Make tag pills clickable to apply the filter
window.addEventListener('DOMContentLoaded', () => {
  // Prefill search from URL ?q=... and apply filter
  const params = new URLSearchParams(window.location.search);
  const q = params.get('q');
  if (q) {
    const box = document.getElementById('searchBox');
    box.value = q;
    filterRecipes();
    window.scrollTo({ top: 0, behavior: 'instant' });
    // Remove ?q= from the URL after applying the filter
    const url = new URL(window.location.href);
    url.searchParams.delete('q');
    const newSearch = url.searchParams.toString();
    const newUrl = url.pathname + (newSearch ? '?' + newSearch : '') + url.hash;
    window.history.replaceState({}, '', newUrl);
  }

  document.querySelectorAll('.tag-pill').forEach(pill => {
    pill.addEventListener('click', (e) => {
      e.preventDefault();
      const tag = e.currentTarget.getAttribute('data-tag') || '';
      const box = document.getElementById('searchBox');
      box.value = tag;
      filterRecipes();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  });
});
</script>
</body>
</html>