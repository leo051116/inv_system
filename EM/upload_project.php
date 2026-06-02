<?php
require __DIR__ . '/db.php';

$message = '';
$messageType = '';

// Handle the map project upload (basic insert).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'upload') {
    $title           = trim($_POST['title'] ?? '');
    $categoryId      = (int) ($_POST['category_id'] ?? 0) ?: null;
    $clientRequest   = trim($_POST['client_request'] ?? '');
    $storageLocation = trim($_POST['storage_location'] ?? '');
    $uploadDate      = $_POST['upload_date'] ?? null;
    $fileName        = $_FILES['map_file']['name'] ?? null;

    if ($title === '') {
        $message = 'Map Title is required.';
        $messageType = 'error';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO projects (title, category_id, client_request, file_name, storage_location, upload_date)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$title, $categoryId, $clientRequest, $fileName, $storageLocation, $uploadDate]);
            $message = 'Map project uploaded successfully.';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Error saving project: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Load categories for the dropdown.
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upload Map Project</title>
<style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; background: #e9eef3; margin: 0; padding: 30px; color: #222; }
    .card { max-width: 640px; margin: 0 auto; background: #fff; border-radius: 8px; padding: 28px 32px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
    h1 { font-size: 26px; margin: 0 0 6px; }
    .rule { height: 3px; background: #1a3e8c; margin-bottom: 22px; border-radius: 2px; }
    label { display: block; font-weight: bold; margin: 18px 0 6px; }
    .hint { color: #7a7a7a; font-size: 12px; margin-top: 4px; }
    input[type=text], input[type=date], textarea, select, .file-box {
        width: 100%; padding: 10px 12px; border: 1px solid #cfd6df; border-radius: 5px; font-size: 14px; background: #fff;
    }
    textarea { min-height: 90px; resize: vertical; }
    .btn { border: none; border-radius: 5px; cursor: pointer; font-size: 15px; }
    .btn-upload { width: 100%; background: #1f7a33; color: #fff; padding: 14px; font-weight: bold; margin-top: 22px; }
    .btn-upload:hover { background: #1a6a2c; }
    .btn-add { background: #1565d8; color: #fff; padding: 0 16px; white-space: nowrap; }
    .btn-add:hover { background: #1257bd; }
    .back { display: block; text-align: center; color: #1565d8; text-decoration: none; margin-top: 18px; }
    .back:hover { text-decoration: underline; }

    /* Category row: dropdown + add button */
    .cat-row { display: flex; gap: 10px; align-items: stretch; }
    .cat-dd { position: relative; flex: 1; }
    .cat-toggle {
        width: 100%; text-align: left; padding: 10px 34px 10px 12px; border: 1px solid #cfd6df; border-radius: 5px;
        background: #fff; cursor: pointer; font-size: 14px; position: relative;
    }
    .cat-toggle::after { content: '\25BC'; font-size: 10px; color: #555; position: absolute; right: 12px; top: 50%; transform: translateY(-50%); }
    .cat-toggle.placeholder { color: #8a8a8a; }
    .cat-menu {
        display: none; position: absolute; left: 0; right: 0; top: calc(100% + 4px); background: #fff;
        border: 1px solid #cfd6df; border-radius: 5px; box-shadow: 0 4px 12px rgba(0,0,0,.12); z-index: 50; max-height: 260px; overflow-y: auto;
    }
    .cat-menu.open { display: block; }
    .cat-item { display: flex; align-items: center; justify-content: space-between; padding: 9px 12px; cursor: pointer; }
    .cat-item:hover { background: #1565d8; color: #fff; }
    .cat-item .cat-name { flex: 1; }
    .cat-x {
        border: none; background: transparent; color: #c0392b; font-size: 16px; font-weight: bold; cursor: pointer;
        line-height: 1; padding: 2px 6px; border-radius: 4px;
    }
    .cat-item:hover .cat-x { color: #fff; }
    .cat-x:hover { background: rgba(192,57,43,.15); }
    .cat-item:hover .cat-x:hover { background: rgba(255,255,255,.25); }
    .cat-empty { padding: 10px 12px; color: #8a8a8a; }

    /* Modal */
    .overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); align-items: center; justify-content: center; z-index: 100; }
    .overlay.open { display: flex; }
    .modal { background: #fff; border-radius: 8px; padding: 22px 24px; width: 340px; box-shadow: 0 6px 24px rgba(0,0,0,.25); }
    .modal h3 { margin: 0 0 16px; font-size: 20px; }
    .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }
    .btn-cancel { background: #e2e2e2; color: #333; padding: 9px 16px; }
    .btn-confirm { background: #2ecc71; color: #fff; padding: 9px 18px; font-weight: bold; }
    .btn-confirm:hover { background: #27ae60; }

    .flash { padding: 12px 14px; border-radius: 5px; margin-bottom: 16px; font-size: 14px; }
    .flash.success { background: #e3f6e9; color: #1f7a33; border: 1px solid #b9e3c6; }
    .flash.error { background: #fcebea; color: #c0392b; border: 1px solid #f3c4c0; }
</style>
</head>
<body>
<div class="card">
    <h1>Upload Map Project</h1>
    <div class="rule"></div>

    <?php if ($message): ?>
        <div class="flash <?= htmlspecialchars($messageType) ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="form" value="upload">

        <label>Map Project File (Upload)</label>
        <input type="file" name="map_file" class="file-box">
        <div class="hint">Supported formats: GeoJSON, KML, Shapefiles, etc.</div>

        <label>Map Title</label>
        <input type="text" name="title" placeholder="e.g., Barangay Survey Map 2024">

        <label>Map Category</label>
        <div class="cat-row">
            <div class="cat-dd">
                <div class="cat-toggle placeholder" id="catToggle">(Select category)</div>
                <div class="cat-menu" id="catMenu">
                    <!-- options injected by JS -->
                </div>
            </div>
            <button type="button" class="btn btn-add" id="addNewBtn">+ Add New</button>
            <input type="hidden" name="category_id" id="categoryId" value="">
        </div>

        <label>Client Request / Description</label>
        <textarea name="client_request" placeholder="Enter client requirements, specific areas to map, or additional notes..."></textarea>

        <label>Upload Date</label>
        <input type="date" name="upload_date" value="<?= date('Y-m-d') ?>">

        <label>Storage Location (Save to)</label>
        <select name="storage_location">
            <option>Local Storage (Server)</option>
            <option>Google Drive</option>
            <option>External Drive</option>
        </select>
        <div class="hint">Select which drive/location to save the map file</div>

        <button type="submit" class="btn btn-upload">Upload Map Project</button>
    </form>

    <a href="dashboard.php" class="back">&larr; Back to Dashboard</a>
</div>

<!-- Add Category Modal -->
<div class="overlay" id="modalOverlay">
    <div class="modal">
        <h3>Add New Category</h3>
        <input type="text" id="newCatName" placeholder="Category name">
        <div class="modal-actions">
            <button type="button" class="btn btn-cancel" id="cancelAdd">Cancel</button>
            <button type="button" class="btn btn-confirm" id="confirmAdd">Add</button>
        </div>
    </div>
</div>

<script>
const API = 'categories.php';
let categories = <?= json_encode($categories, JSON_HEX_TAG | JSON_HEX_AMP) ?> || [];

const toggle   = document.getElementById('catToggle');
const menu     = document.getElementById('catMenu');
const hidden   = document.getElementById('categoryId');

function renderMenu() {
    menu.innerHTML = '';
    if (!categories.length) {
        const empty = document.createElement('div');
        empty.className = 'cat-empty';
        empty.textContent = 'No categories yet. Click "+ Add New".';
        menu.appendChild(empty);
        return;
    }
    categories.forEach(cat => {
        const row = document.createElement('div');
        row.className = 'cat-item';

        const name = document.createElement('span');
        name.className = 'cat-name';
        name.textContent = cat.name;
        name.addEventListener('click', () => selectCategory(cat));

        const x = document.createElement('button');
        x.type = 'button';
        x.className = 'cat-x';
        x.innerHTML = '&times;';
        x.title = 'Delete category';
        x.addEventListener('click', (e) => { e.stopPropagation(); deleteCategory(cat); });

        row.appendChild(name);
        row.appendChild(x);
        menu.appendChild(row);
    });
}

function selectCategory(cat) {
    toggle.textContent = cat.name;
    toggle.classList.remove('placeholder');
    hidden.value = cat.id;
    menu.classList.remove('open');
}

function deleteCategory(cat) {
    if (!confirm('Delete category "' + cat.name + '"?')) return;
    const body = new URLSearchParams({ action: 'delete', id: cat.id });
    fetch(API, { method: 'POST', body })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                categories = categories.filter(c => String(c.id) !== String(cat.id));
                if (String(hidden.value) === String(cat.id)) {
                    hidden.value = '';
                    toggle.textContent = '(Select category)';
                    toggle.classList.add('placeholder');
                }
                renderMenu();
            } else {
                alert(data.error || 'Failed to delete category.');
            }
        })
        .catch(() => alert('Network error while deleting category.'));
}

function addCategory(name) {
    const body = new URLSearchParams({ action: 'add', name });
    return fetch(API, { method: 'POST', body })
        .then(r => r.json().then(data => ({ ok: r.ok, data })));
}

toggle.addEventListener('click', () => menu.classList.toggle('open'));
document.addEventListener('click', (e) => {
    if (!e.target.closest('.cat-dd')) menu.classList.remove('open');
});

// Modal handling
const overlay    = document.getElementById('modalOverlay');
const newCatName = document.getElementById('newCatName');
document.getElementById('addNewBtn').addEventListener('click', () => {
    newCatName.value = '';
    overlay.classList.add('open');
    newCatName.focus();
});
document.getElementById('cancelAdd').addEventListener('click', () => overlay.classList.remove('open'));
overlay.addEventListener('click', (e) => { if (e.target === overlay) overlay.classList.remove('open'); });

document.getElementById('confirmAdd').addEventListener('click', () => {
    const name = newCatName.value.trim();
    if (!name) { alert('Please enter a category name.'); return; }
    addCategory(name).then(({ ok, data }) => {
        if (data.success) {
            categories.push(data.category);
            categories.sort((a, b) => a.name.localeCompare(b.name));
            renderMenu();
            selectCategory(data.category);
            overlay.classList.remove('open');
        } else {
            alert(data.error || 'Failed to add category.');
        }
    }).catch(() => alert('Network error while adding category.'));
});
newCatName.addEventListener('keydown', (e) => { if (e.key === 'Enter') document.getElementById('confirmAdd').click(); });

renderMenu();
</script>
</body>
</html>
