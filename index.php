<?php
include 'includes/header.php';
include 'includes/connect.php';

$allowedBestFor = ['coach', 'players', 'goal_keeper', 'martial_art', 'church'];
$allowedColors = ['blue', 'red', 'yellow', 'white', 'black', 'purple', 'green'];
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
        $row['public_image_path'] = str_replace('../', '', $row['image_path']);
        $designs[] = $row;
    }
}
?>
    <style>
      body,
      body * {
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        user-select: none;
      }

      body.content-hidden {
        -webkit-filter: blur(10px);
        filter: blur(10px);
        pointer-events: none;
      }

      img {
        -webkit-user-drag: none;
        pointer-events: none;
      }

      @media (max-width: 768px) {
        body.content-hidden {
          opacity: 0;
        }
      }

      @media print {
        body {
          display: none !important;
        }
      }
    </style>
  </head>
  <body>
    <div class="page-shell">
      <nav class="navbar navbar-expand-lg public-nav navbar-dark">
        <div class="container">
          <a class="brand-mark navbar-brand" href="index.php">
            <img class="system-logo" src="assets/img/kenan-logo.jpg" alt="Kenan logo">
            <span>Kenan Garment</span>
          </a>
          <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
          </button>
          <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
              <li class="nav-item"><a class="nav-link" href="#design-gallery">Design Gallery</a></li>
              <li class="nav-item"><a class="nav-link" href="admin/login.php">Staff Login</a></li>
              <li class="nav-item ms-lg-3">
                <div class="btn-group btn-group-sm mt-1" role="group" aria-label="<?php echo te('Language'); ?>">
                  <a class="btn btn-outline-light <?php echo current_lang() === 'en' ? 'active' : ''; ?>" href="<?php echo lang_switch_url('en'); ?>">EN</a>
                  <a class="btn btn-outline-light <?php echo current_lang() === 'am' ? 'active' : ''; ?>" href="<?php echo lang_switch_url('am'); ?>">አማ</a>
                </div>
              </li>
            </ul>
          </div>
        </div>
      </nav>

      <section class="page-hero">
        <div class="container">
          <div class="row align-items-center g-4">
            <div class="col-lg-7">
              <h1>Kenan Garment Design Gallery</h1>
              <p class="lead mt-3">Browse available sportswear designs by code, color, and purpose before placing an order with the front desk.</p>
            </div>
            <div class="col-lg-5 text-lg-end">
              <img src="assets/img/kenan-logo.jpg" class="bg-white p-3 rounded-3" alt="Kenan logo" style="width: 180px; max-width: 100%;">
            </div>
          </div>
        </div>
      </section>

      <main class="container py-5" id="design-gallery">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
          <div>
            <h2 class="section-title mb-1">Design Gallery</h2>
            <p class="text-muted mb-0">Public users can view designs only. Uploads are reserved for graphics design staff.</p>
          </div>
          <div class="soft-panel bg-white px-3 py-2">
            <strong><?php echo count($designs); ?></strong> designs available
          </div>
        </div>

        <?php if (!$designs): ?>
          <div class="alert alert-info">No designs uploaded yet.</div>
        <?php endif; ?>

        <form method="get" action="#design-gallery" class="card mb-4">
          <input type="hidden" name="lang" value="<?php echo htmlspecialchars(current_lang()); ?>">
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
                <a class="small text-muted" href="index.php#design-gallery">Clear filters</a>
              </div>
            </div>
          </div>
        </form>

        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
          <?php foreach ($designs as $design): ?>
            <div class="col">
              <div class="card design-card h-100">
                <img src="<?php echo htmlspecialchars($design['public_image_path']); ?>" class="card-img-top" alt="Design <?php echo htmlspecialchars($design['code_number']); ?>">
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
                  <button
                    type="button"
                    class="btn btn-outline-dark w-100"
                    data-bs-toggle="modal"
                    data-bs-target="#publicDesignModal"
                    data-code="<?php echo htmlspecialchars($design['code_number']); ?>"
                    data-image="<?php echo htmlspecialchars($design['public_image_path']); ?>"
                    data-meta="<?php echo htmlspecialchars(str_replace('_', ' ', $design['best_for']) . ' - ' . $design['dominating_color'] . (!empty($design['secondary_color']) ? ' / ' . $design['secondary_color'] : '')); ?>"
                    data-description="<?php echo htmlspecialchars($design['description'] ?? ''); ?>"
                  >
                    View
                  </button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </main>
    </div>

    <div class="modal fade" id="publicDesignModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <div>
              <h5 class="modal-title fw-bold" id="publicDesignModalTitle">Design</h5>
              <div class="text-muted small" id="publicDesignModalMeta"></div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <img src="" class="design-modal-img" id="publicDesignModalImage" alt="Selected design">
            <p class="mt-3 mb-0" id="publicDesignModalDescription"></p>
          </div>
        </div>
      </div>
    </div>

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        const publicDesignModal = document.getElementById('publicDesignModal');

        publicDesignModal.addEventListener('show.bs.modal', event => {
          const button = event.relatedTarget;
          document.getElementById('publicDesignModalTitle').textContent = button.dataset.code;
          document.getElementById('publicDesignModalMeta').textContent = button.dataset.meta;
          document.getElementById('publicDesignModalImage').src = button.dataset.image;
          document.getElementById('publicDesignModalDescription').textContent = button.dataset.description;
        });

        document.addEventListener('contextmenu', event => {
          event.preventDefault();
        });

        let restoreContentTimer;

        const clearClipboard = () => {
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText('').catch(() => {});
          }
        };

        const hideContent = () => {
          document.body.classList.add('content-hidden');
        };

        const showContent = () => {
          if (!document.hidden) {
            document.body.classList.remove('content-hidden');
          }
        };

        const hideContentTemporarily = () => {
          hideContent();
          window.clearTimeout(restoreContentTimer);
          restoreContentTimer = window.setTimeout(showContent, 1500);
        };

        const blockedShortcutPressed = event => {
          const key = (event.key || '').toLowerCase();
          const keyCode = event.keyCode || event.which;

          return (
            key === 'printscreen' ||
            keyCode === 44 ||
            key === 'f12' ||
            keyCode === 123 ||
            ((event.ctrlKey || event.metaKey) && !event.shiftKey && ['p', 's', 'u'].includes(key)) ||
            ((event.ctrlKey || event.metaKey) && event.shiftKey && key === 'i')
          );
        };

        const blockShortcut = event => {
          if (!blockedShortcutPressed(event)) {
            return;
          }

          event.preventDefault();
          event.stopPropagation();

          if ((event.key || '').toLowerCase() === 'printscreen' || event.keyCode === 44 || event.which === 44) {
            hideContentTemporarily();
            clearClipboard();
          }
        };

        document.addEventListener('keydown', blockShortcut, true);
        document.addEventListener('keyup', blockShortcut, true);

        document.addEventListener('visibilitychange', () => {
          if (document.hidden) {
            hideContent();
          } else {
            showContent();
          }
        });

        window.addEventListener('blur', hideContent);
        window.addEventListener('focus', showContent);
        window.addEventListener('pagehide', hideContent);
        window.addEventListener('pageshow', showContent);
        window.addEventListener('beforeprint', hideContent);
        window.addEventListener('afterprint', showContent);
      });
    </script>
  </body>
</html>
