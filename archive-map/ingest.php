<?php
declare(strict_types=1);

session_start();

if (!isset($_SESSION['user_id']) || !in_array((string)($_SESSION['user_role'] ?? ''), ['super_admin', 'staff_admin'], true)) {
  header('Location: /login');
  exit();
}

require __DIR__ . '/lib/archive_repository.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['ingest_csrf'])) {
    $_SESSION['ingest_csrf'] = bin2hex(random_bytes(16));
}
$csrfToken = (string)$_SESSION['ingest_csrf'];

$defaults = [
    'record_type' => 'item',
    'reference_code' => '',
    'item_title' => '',
    'description' => '',
    'range_code' => '',
    'shelf_code' => '',
    'container_id' => '',
    'collection' => '',
    'is_unboxed' => '0',
    'source_path' => 'manual-entry-web-form',
];

$form = $defaults;
$successMessage = '';
$errorMessage = '';
$insertedId = 0;

try {
    $pdo = archive_open_connection();
    $rangeOptions = archive_distinct_values($pdo, 'range_code', 128);
    $shelfOptions = archive_distinct_values($pdo, 'shelf_code', 400);
} catch (Throwable $error) {
    $pdo = null;
    $rangeOptions = [];
    $shelfOptions = [];
    $errorMessage = $error->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo instanceof PDO) {
    $submittedToken = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrfToken, $submittedToken)) {
        $errorMessage = 'Form session expired. Refresh and try again.';
    } else {
        foreach ($defaults as $key => $value) {
            $form[$key] = trim((string)($_POST[$key] ?? $value));
        }

        try {
            $insertedId = archive_insert_manual_record($pdo, $form);
            $successMessage = 'Record saved to archive_inventory.db as ID ' . $insertedId . '.';
            $form = $defaults;
        } catch (Throwable $error) {
            $errorMessage = $error->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Athenaeum Archive Map Search - Manual Ingest</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600;700&family=Literata:wght@400;500&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['IBM Plex Sans', 'Arial', 'sans-serif'],
            serif: ['Literata', 'Georgia', 'serif'],
            mono: ['IBM Plex Mono', 'Consolas', 'monospace'],
          },
        }
      }
    }
  </script>
  <link href="https://cdn.jsdelivr.net/npm/daisyui@4.10.2/dist/full.min.css" rel="stylesheet" type="text/css" />
  <style>
    [data-theme="parchment"] {
      color-scheme: light;
      --p: 61.6% 0.131 43;
      --pc: 97.5% 0.011 88;
      --s: 91.9% 0.017 93;
      --sc: 37.3% 0.012 92;
      --a: 68.1% 0.126 39;
      --ac: 98.1% 0.008 86;
      --n: 17.9% 0.01 94;
      --nc: 74.8% 0.018 88;
      --b1: 96.7% 0.013 92;
      --b2: 94.8% 0.013 89;
      --b3: 91.6% 0.017 93;
      --bc: 17.9% 0.01 94;
      --in: 63.4% 0.127 242;
      --inc: 97.2% 0.014 236;
      --su: 60.1% 0.096 148;
      --suc: 96.9% 0.012 152;
      --wa: 79.8% 0.112 84;
      --wac: 27.2% 0.036 83;
      --er: 51.1% 0.187 24;
      --erc: 96.8% 0.013 24;
      --rounded-box: 1rem;
      --rounded-btn: 0.75rem;
      --rounded-badge: 1.9rem;
      --animation-btn: 0.25s;
      --animation-input: 0.2s;
      --btn-focus-scale: 0.95;
      --border-btn: 1px;
      --tab-border: 1px;
      --tab-radius: 0.5rem;
    }
    html { scroll-behavior: smooth; }
    body {
      font-family: 'IBM Plex Sans', Arial, sans-serif;
      background:
        radial-gradient(circle at top left, rgba(201, 100, 66, 0.12), transparent 22%),
        radial-gradient(circle at bottom right, rgba(217, 119, 87, 0.08), transparent 18%),
        linear-gradient(180deg, #f5f4ed 0%, #f0eee6 100%);
      color: #141413;
    }
    h1, h2, h3, h4 {
      font-family: 'Literata', Georgia, serif;
      font-weight: 500;
      line-height: 1.2;
      color: #141413;
    }
    code, pre {
      font-family: 'IBM Plex Mono', Consolas, monospace;
    }
    .navbar {
      background: color-mix(in oklab, #f5f4ed 90%, white 10%);
      border-bottom: 1px solid #e8e6dc;
      box-shadow: none;
    }
    .glass-panel {
      background: rgba(250, 249, 245, 0.9);
      backdrop-filter: blur(8px);
      border: 1px solid #f0eee6;
      box-shadow: rgba(0, 0, 0, 0.05) 0 4px 24px;
    }
    .btn {
      border-radius: 12px;
      text-transform: none;
      font-weight: 500;
      box-shadow: #d1cfc5 0 0 0 1px;
    }
    .btn-primary {
      background: #c96442;
      border-color: #c96442;
      color: #faf9f5;
    }
    .btn-primary:hover {
      background: #b85737;
      border-color: #b85737;
    }
    .btn-secondary {
      background: #e8e6dc;
      border-color: #d1cfc5;
      color: #4d4c48;
    }
    .btn-ghost:hover {
      background: #e8e6dc;
      color: #141413;
    }
    .input, .select, .textarea {
      border-radius: 12px;
      border-color: #e8e6dc;
      background: #faf9f5;
      color: #141413;
    }
    .input:focus, .select:focus, .textarea:focus {
      border-color: #3898ec;
      outline: 2px solid color-mix(in srgb, #3898ec 25%, transparent);
      outline-offset: 0;
    }
    .footer {
      border-top: 1px solid #e8e6dc;
      background: #f5f4ed;
      color: #5e5d59;
    }
    .archive-map-kicker {
      font-size: 0.72rem;
      letter-spacing: 0.2em;
      text-transform: uppercase;
      color: #87867f;
      font-weight: 600;
    }
  </style>
</head>
<body class="min-h-screen bg-base-200 flex flex-col font-sans" data-theme="parchment">
  <div class="navbar bg-base-100/80 backdrop-blur-md shadow-sm border-b border-base-200 sticky top-0 z-50 px-4 md:px-8 h-16">
    <div class="flex-1">
      <a href="index.php" class="flex items-center gap-3 group">
        <div class="w-10 h-10 bg-primary rounded-xl flex items-center justify-center text-primary-content shadow-lg shadow-primary/20 group-hover:rotate-12 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" /></svg>
        </div>
        <div class="flex flex-col leading-none">
          <span class="text-lg font-black tracking-tighter uppercase whitespace-nowrap">Athenaeum Archive Map Search</span>
          <span class="text-[10px] uppercase tracking-widest opacity-50 font-bold">Research Portal</span>
        </div>
      </a>
    </div>
    <div class="flex-none">
      <div class="menu menu-horizontal p-0 gap-2 font-bold text-sm">
        <a href="/" class="btn btn-ghost btn-sm rounded-full">Portal</a>
        <a href="/booking/request" class="btn btn-ghost btn-sm rounded-full hidden md:flex">Booking</a>
        <a href="index.php" class="btn btn-ghost btn-sm rounded-full">Search</a>
        <a href="api.php" class="btn btn-ghost btn-sm rounded-full hidden sm:flex">JSON API</a>
      </div>
    </div>
  </div>

  <main class="flex-1">
    <div class="w-full max-w-7xl mx-auto p-4 md:p-6 lg:p-8 space-y-6">
    <section class="glass-panel rounded-3xl p-6 md:p-8 border border-white/40 bg-base-100 shadow-xl">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <p class="archive-map-kicker">Standalone Archive Tool</p>
          <h1 class="text-3xl md:text-4xl tracking-tight">Manual Ingest</h1>
          <p class="mt-2 text-base-content/70">Add records directly to the database using the same collection and container structure as the CSV import.</p>
        </div>
        <a href="index.php" class="btn btn-ghost rounded-full">Back to Search</a>
      </div>
    </section>

    <section class="rounded-3xl p-6 md:p-8 border border-white/40 bg-base-100 shadow-xl space-y-4">
      <h2 class="text-2xl font-black tracking-tight">Ingestion Options</h2>
      <div class="alert rounded-2xl bg-base-200/70 border border-base-300">
        <div class="text-sm leading-6">
          <div><strong>Option 1 (new):</strong> Use this form to insert records immediately.</div>
          <div><strong>Option 2 (existing):</strong> Rebuild from the CSV source using <code>python archive_search.py build</code>.</div>
        </div>
      </div>
    </section>

    <?php if ($errorMessage !== ''): ?>
      <div class="alert alert-error rounded-2xl shadow-md"><?= h($errorMessage) ?></div>
    <?php endif; ?>
    <?php if ($successMessage !== ''): ?>
      <div class="alert alert-success rounded-2xl shadow-md"><?= h($successMessage) ?></div>
    <?php endif; ?>

    <section class="rounded-3xl p-6 md:p-8 border border-white/40 bg-base-100 shadow-xl">
      <form method="post" class="grid grid-cols-1 md:grid-cols-12 gap-4">
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">

        <input type="hidden" name="record_type" value="item">

        <label class="form-control md:col-span-3">
          <div class="label"><span class="label-text font-semibold">Record type</span></div>
          <input class="input input-bordered rounded-2xl" type="text" value="item" readonly>
        </label>

        <label class="form-control md:col-span-4">
          <div class="label"><span class="label-text font-semibold">Reference Code</span></div>
          <input class="input input-bordered rounded-2xl" type="text" name="reference_code" value="<?= h($form['reference_code']) ?>" placeholder="Ref/Call Number">
        </label>

        <label class="form-control md:col-span-5">
          <div class="label"><span class="label-text font-semibold">Item Title</span></div>
          <input class="input input-bordered rounded-2xl" type="text" name="item_title" required value="<?= h($form['item_title']) ?>" placeholder="Record title">
        </label>

        <label class="form-control md:col-span-6">
          <div class="label"><span class="label-text font-semibold">Range / Aisle</span></div>
          <input list="range-codes" class="input input-bordered rounded-2xl" type="text" name="range_code" value="<?= h($form['range_code']) ?>" placeholder="A">
          <datalist id="range-codes">
            <?php foreach ($rangeOptions as $option): ?>
              <option value="<?= h($option) ?>"></option>
            <?php endforeach; ?>
          </datalist>
        </label>

        <label class="form-control md:col-span-6">
          <div class="label"><span class="label-text font-semibold">Shelf code</span></div>
          <input list="shelf-codes" class="input input-bordered rounded-2xl" type="text" name="shelf_code" value="<?= h($form['shelf_code']) ?>" placeholder="A:12">
          <datalist id="shelf-codes">
            <?php foreach ($shelfOptions as $option): ?>
              <option value="<?= h($option) ?>"></option>
            <?php endforeach; ?>
          </datalist>
        </label>

        <label class="form-control md:col-span-12">
          <div class="label cursor-pointer justify-start gap-3">
            <input class="checkbox checkbox-primary" type="checkbox" name="is_unboxed" value="1"<?= $form['is_unboxed'] === '1' ? ' checked' : '' ?>>
            <span class="label-text font-semibold">Unboxed item</span>
          </div>
          <div class="label"><span class="label-text-alt text-base-content/60">No fields are hidden. If checked, Description is required and Container ID / Collection should usually be left blank. If unchecked, Container ID is required and Collection is optional.</span></div>
        </label>

        <label class="form-control md:col-span-6">
          <div class="label"><span class="label-text font-semibold">Container / Box ID</span></div>
          <input class="input input-bordered rounded-2xl" type="text" name="container_id" value="<?= h($form['container_id']) ?>" placeholder="RGDOC 1020">
          <div class="label"><span class="label-text-alt text-base-content/60">Matches the CSV <strong>box</strong> column. Required unless Unboxed item is checked.</span></div>
        </label>

        <label class="form-control md:col-span-6">
          <div class="label"><span class="label-text font-semibold">Collection</span></div>
          <input class="input input-bordered rounded-2xl" type="text" name="collection" value="<?= h($form['collection']) ?>" placeholder="Felix McDonald Collection">
          <div class="label"><span class="label-text-alt text-base-content/60">Matches the CSV <strong>collection</strong> column. Shown with the container ID in search and paging slips.</span></div>
        </label>

        <label class="form-control md:col-span-12">
          <div class="label"><span class="label-text font-semibold">Description</span></div>
          <textarea class="textarea textarea-bordered rounded-2xl min-h-28" name="description" placeholder="Notes, date ranges, context"><?= h($form['description']) ?></textarea>
          <div class="label"><span class="label-text-alt text-base-content/60">Required when Unboxed item is checked.</span></div>
        </label>

        <input type="hidden" name="source_path" value="<?= h($form['source_path']) ?>">

        <div class="md:col-span-12 pt-2 flex flex-wrap gap-3">
          <button type="submit" class="btn btn-primary rounded-full px-8">Save Record</button>
          <a href="ingest.php" class="btn btn-ghost rounded-full px-6">Reset Form</a>
          <a href="index.php" class="btn btn-secondary rounded-full px-6">Return to Search</a>
        </div>
      </form>
    </section>
    </div>
  </main>

  <footer class="footer footer-center p-4 bg-base-300 text-base-content">
    <aside>
      <p>© <?= date('Y') ?> - Athenaeum Archive Map Search</p>
    </aside>
  </footer>

</body>
</html>
