<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner', 'front_desk', 'graphics_design']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
$allowedBestFor = ['coach', 'players', 'goal_keeper', 'martial_art', 'church'];
$allowedColors = ['blue', 'red', 'yellow', 'white', 'black', 'purple', 'green', 'other'];
$search = trim($_GET['search'] ?? '');
$bestForFilter = $_GET['best_for'] ?? '';
$primaryColorFilter = $_GET['primary_color'] ?? '';
$secondaryColorFilter = $_GET['secondary_color'] ?? '';

$where = [];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = '(designs.code_number LIKE ? OR designs.description LIKE ?)';
    $searchTerm = '%' . $search . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
}

if (in_array($bestForFilter, $allowedBestFor, true)) {
    $where[] = 'designs.best_for = ?';
    $params[] = $bestForFilter;
    $types .= 's';
}

if (in_array($primaryColorFilter, $allowedColors, true)) {
    $where[] = 'designs.dominating_color = ?';
    $params[] = $primaryColorFilter;
    $types .= 's';
}

if (in_array($secondaryColorFilter, $allowedColors, true)) {
    $where[] = 'designs.secondary_color = ?';
    $params[] = $secondaryColorFilter;
    $types .= 's';
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$designs = [];
$sql = "
    SELECT designs.*, users.full_name AS designer_name
    FROM designs
    LEFT JOIN users ON users.id = designs.created_by
    $whereSql
    ORDER BY designs.created_at DESC
";
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $designs[] = $row;
    }
}
?>

<div class="album py-4 bg-body-tertiary">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="mb-0">Design Gallery</h2>
      <?php if (can_access('upload_design')): ?>
        <a class="btn btn-dark" href="designs.php">Upload design</a>
      <?php endif; ?>
    </div>

    <form method="get" class="card mb-4">
      <div class="card-body">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label">Search design</label>
            <input type="search" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Code or description">
          </div>
          <div class="col-md-2">
            <label class="form-label">Type</label>
            <select class="form-select" name="best_for">
              <option value="">All</option>
              <?php foreach ($allowedBestFor as $type): ?>
                <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $bestForFilter === $type ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars(str_replace('_', ' ', $type)); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Main color</label>
            <select class="form-select" name="primary_color">
              <option value="">All</option>
              <?php foreach ($allowedColors as $color): ?>
                <option value="<?php echo htmlspecialchars($color); ?>" <?php echo $primaryColorFilter === $color ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars(ucfirst($color)); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Second color</label>
            <select class="form-select" name="secondary_color">
              <option value="">All</option>
              <?php foreach ($allowedColors as $color): ?>
                <option value="<?php echo htmlspecialchars($color); ?>" <?php echo $secondaryColorFilter === $color ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars(ucfirst($color)); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2 d-grid">
            <button class="btn btn-dark" type="submit">Filter</button>
          </div>
          <div class="col-12">
            <a class="small text-muted" href="gallery.php">Clear filters</a>
          </div>
        </div>
      </div>
    </form>

    <?php if (!$designs): ?>
      <div class="alert alert-info">No designs uploaded yet.</div>
    <?php endif; ?>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-4">
      <?php foreach ($designs as $design): ?>
        <div class="col">
          <div class="card design-card h-100">
            <img src="<?php echo htmlspecialchars($design['image_path']); ?>" class="card-img-top" alt="Design <?php echo htmlspecialchars($design['code_number']); ?>">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                <h5 class="card-title fw-bold mb-0"><?php echo htmlspecialchars($design['code_number']); ?></h5>
                <span class="badge text-bg-light">
                  <?php echo htmlspecialchars($design['dominating_color']); ?>
                  <?php if (!empty($design['secondary_color'])): ?>
                    / <?php echo htmlspecialchars($design['secondary_color']); ?>
                  <?php endif; ?>
                </span>
              </div>
              <p class="text-muted mb-3">Best for <?php echo htmlspecialchars(str_replace('_', ' ', $design['best_for'])); ?></p>
              <?php if ($design['description'] !== ''): ?>
                <p class="card-text"><?php echo nl2br(htmlspecialchars($design['description'])); ?></p>
              <?php endif; ?>
              <div class="d-flex justify-content-between align-items-center gap-2 mt-3">
                <small class="text-body-secondary">By <?php echo htmlspecialchars($design['designer_name'] ?? 'Unknown'); ?></small>
                <div class="btn-group btn-group-sm">
                  <button
                    type="button"
                    class="btn btn-outline-dark"
                    data-bs-toggle="modal"
                    data-bs-target="#designModal"
                    data-code="<?php echo htmlspecialchars($design['code_number']); ?>"
                    data-image="<?php echo htmlspecialchars($design['image_path']); ?>"
                    data-meta="<?php echo htmlspecialchars(str_replace('_', ' ', $design['best_for']) . ' - ' . $design['dominating_color'] . (!empty($design['secondary_color']) ? ' / ' . $design['secondary_color'] : '')); ?>"
                    data-description="<?php echo htmlspecialchars($design['description'] ?? ''); ?>"
                  >
                    View
                  </button>
                  <?php if (has_role(['admin', 'graphics_design'])): ?>
                    <a class="btn btn-outline-dark" href="designs.php?edit_id=<?php echo (int) $design['id']; ?>">Edit</a>
                  <?php endif; ?>
                  <?php if (can_access('new_order')): ?>
                    <a class="btn btn-dark" href="neworders.php?design_id=<?php echo (int) $design['id']; ?>">Select for order</a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="modal fade" id="designModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title fw-bold" id="designModalTitle">Design</h5>
          <div class="text-muted small" id="designModalMeta"></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <img src="" class="design-modal-img" id="designModalImage" alt="Selected design">
        <p class="mt-3 mb-0" id="designModalDescription"></p>
      </div>
    </div>
  </div>
</div>

<script>
  const designModal = document.getElementById('designModal');
  designModal.addEventListener('show.bs.modal', event => {
    const button = event.relatedTarget;
    document.getElementById('designModalTitle').textContent = button.dataset.code;
    document.getElementById('designModalMeta').textContent = button.dataset.meta;
    document.getElementById('designModalImage').src = button.dataset.image;
    document.getElementById('designModalDescription').textContent = button.dataset.description;
  });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
