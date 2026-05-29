<?php
require_once __DIR__ . '/../includes/auth.php';

require_role(['admin', 'owner', 'graphics_design']);

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

$errors = [];
$success = '';

$allowedBestFor = ['coach', 'players', 'goal_keeper', 'martial_art', 'church'];
$allowedColors = ['blue', 'red', 'yellow', 'white', 'black', 'purple', 'green', 'other'];
$canManageDesigns = has_role(['admin', 'graphics_design']);
$editId = (int) ($_GET['edit_id'] ?? ($_POST['design_id'] ?? 0));
$editDesign = null;

if ($editId > 0) {
    if (!$canManageDesigns) {
        http_response_code(403);
        echo '<div class="container py-5"><h1>Access denied</h1><p>Your account cannot edit designs.</p></div>';
        include __DIR__ . '/../includes/footer.php';
        exit;
    }

    $editStmt = $conn->prepare('SELECT * FROM designs WHERE id = ? LIMIT 1');
    $editStmt->bind_param('i', $editId);
    $editStmt->execute();
    $editDesign = $editStmt->get_result()->fetch_assoc();

    if (!$editDesign) {
        http_response_code(404);
        echo '<div class="container py-5"><h1>Design not found</h1></div>';
        include __DIR__ . '/../includes/footer.php';
        exit;
    }
}

function design_form_value($name, $editDesign)
{
    if (array_key_exists($name, $_POST)) {
        return $_POST[$name];
    }

    return $editDesign[$name] ?? '';
}

function save_compressed_design_image($sourcePath, $targetPath, &$errors)
{
    if (!function_exists('imagecreatefromstring')) {
        $errors[] = 'PHP GD image extension is required to compress uploaded designs.';
        return false;
    }

    $imageInfo = getimagesize($sourcePath);

    if ($imageInfo === false) {
        $errors[] = 'Uploaded file is not a valid image.';
        return false;
    }

    [$sourceWidth, $sourceHeight] = $imageInfo;
    $sourceData = file_get_contents($sourcePath);

    if ($sourceData === false) {
        $errors[] = 'Design image could not be read for compression.';
        return false;
    }

    $sourceImage = imagecreatefromstring($sourceData);

    if (!$sourceImage) {
        $errors[] = 'Design image could not be processed.';
        return false;
    }

    $maxDimension = 1200;
    $scale = min(1, $maxDimension / max($sourceWidth, $sourceHeight));
    $targetWidth = max(1, (int) round($sourceWidth * $scale));
    $targetHeight = max(1, (int) round($sourceHeight * $scale));
    $targetImage = imagecreatetruecolor($targetWidth, $targetHeight);

    if (!$targetImage) {
        imagedestroy($sourceImage);
        $errors[] = 'Design image could not be prepared for compression.';
        return false;
    }

    $white = imagecolorallocate($targetImage, 255, 255, 255);
    imagefilledrectangle($targetImage, 0, 0, $targetWidth, $targetHeight, $white);

    if (!imagecopyresampled($targetImage, $sourceImage, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight)) {
        imagedestroy($sourceImage);
        imagedestroy($targetImage);
        $errors[] = 'Design image could not be resized.';
        return false;
    }

    $saved = imagejpeg($targetImage, $targetPath, 82);

    imagedestroy($sourceImage);
    imagedestroy($targetImage);

    if (!$saved) {
        $errors[] = 'Compressed design image could not be saved.';
        return false;
    }

    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManageDesigns) {
        $errors[] = 'Only admins or graphics design users can save designs.';
    }

    $isEdit = $editDesign !== null;
    $codeNumber = trim($_POST['code_number'] ?? '');
    $bestFor = $_POST['best_for'] ?? '';
    $dominatingColor = $_POST['dominating_color'] ?? '';
    $secondaryColor = $_POST['secondary_color'] ?? '';
    $description = trim($_POST['description'] ?? '');

    $currentUser = current_user();
    $createdBy = $currentUser['id'] ?? null;

    if ($codeNumber === '') {
        $errors[] = 'Code number is required.';
    }

    if ($codeNumber !== '') {
        $stmt = $conn->prepare($isEdit
            ? 'SELECT id FROM designs WHERE code_number = ? AND id <> ? LIMIT 1'
            : 'SELECT id FROM designs WHERE code_number = ? LIMIT 1'
        );

        if ($stmt) {
            if ($isEdit) {
                $stmt->bind_param('si', $codeNumber, $editId);
            } else {
                $stmt->bind_param('s', $codeNumber);
            }
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $errors[] = 'This code number is already registered. Please use a different code number.';
            }

            $stmt->close();
        } else {
            $errors[] = 'Database error: ' . $conn->error;
        }
    }

    if (!in_array($bestFor, $allowedBestFor, true)) {
        $errors[] = 'Please select who this design is best for.';
    }

    if (!in_array($dominatingColor, $allowedColors, true)) {
        $errors[] = 'Please select a dominating color.';
    }

    if ($secondaryColor !== '' && !in_array($secondaryColor, $allowedColors, true)) {
        $errors[] = 'Please select a valid second color.';
    }

    if (!$isEdit && empty($_FILES['designed_image']['name'])) {
        $errors[] = 'Designed image is required.';
    }

    if ($createdBy === null) {
        $errors[] = 'User session problem. Please logout and login again.';
    }

    if (!$errors) {
        $ext = strtolower(pathinfo($_FILES['designed_image']['name'], PATHINFO_EXTENSION));

        if (!empty($_FILES['designed_image']['name']) && !in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $errors[] = 'Design image must be JPG, PNG, or WEBP.';
        } elseif (!empty($_FILES['designed_image']['name']) && $_FILES['designed_image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Design image could not be uploaded.';
        } else {
            $uploadDir = __DIR__ . '/../uploads/designs/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $target = null;
            $imagePath = $editDesign['image_path'] ?? '';
            $hasNewImage = !empty($_FILES['designed_image']['name']);

            if ($hasNewImage) {
                $safeCodeNumber = preg_replace('/[^a-zA-Z0-9_-]/', '_', $codeNumber);
                $fileName = $safeCodeNumber . '_' . uniqid('', true) . '.jpg';
                $target = $uploadDir . $fileName;

                if (save_compressed_design_image($_FILES['designed_image']['tmp_name'], $target, $errors)) {
                    $imagePath = '../uploads/designs/' . $fileName;
                }
            }

            if (!$errors) {
                $secondaryColorValue = $secondaryColor === '' ? null : $secondaryColor;

                $stmt = $conn->prepare($isEdit
                    ? 'UPDATE designs SET code_number = ?, best_for = ?, dominating_color = ?, secondary_color = ?, image_path = ?, description = ? WHERE id = ?'
                    : 'INSERT INTO designs (code_number, best_for, dominating_color, secondary_color, image_path, description, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)'
                );

                if ($stmt) {
                    if ($isEdit) {
                        $stmt->bind_param(
                            'ssssssi',
                            $codeNumber,
                            $bestFor,
                            $dominatingColor,
                            $secondaryColorValue,
                            $imagePath,
                            $description,
                            $editId
                        );
                    } else {
                        $stmt->bind_param(
                            'ssssssi',
                            $codeNumber,
                            $bestFor,
                            $dominatingColor,
                            $secondaryColorValue,
                            $imagePath,
                            $description,
                            $createdBy
                        );
                    }

                    if ($stmt->execute()) {
                        $savedDesignId = $isEdit ? $editId : $stmt->insert_id;
                        log_activity(
                            $isEdit ? 'Updated design' : 'Uploaded design',
                            'Design code ' . $codeNumber . ($isEdit ? ' updated.' : ' uploaded.'),
                            'design',
                            $savedDesignId
                        );

                        $success = $isEdit ? 'Design updated successfully.' : 'Design uploaded successfully.';

                        $_POST = [];

                        if ($isEdit) {
                            $editStmt = $conn->prepare('SELECT * FROM designs WHERE id = ? LIMIT 1');
                            $editStmt->bind_param('i', $editId);
                            $editStmt->execute();
                            $editDesign = $editStmt->get_result()->fetch_assoc();
                        }
                    } else {
                        if ($conn->errno === 1062) {
                            $errors[] = 'This code number is already registered. Please use a different code number.';
                        } else {
                            $errors[] = 'Design could not be saved: ' . $conn->error;
                        }

                        if ($target && is_file($target)) {
                            unlink($target);
                        }
                    }

                    $stmt->close();
                } else {
                    $errors[] = 'Database error: ' . $conn->error;

                    if ($target && is_file($target)) {
                        unlink($target);
                    }
                }
            }
        }
    }
}
?>

<div class="container">
  <div class="py-3 text-center">
    <img class="d-block mx-auto mb-4 system-logo" src="../assets/img/kenan-logo.jpg" alt="Kenan logo">
    <h2><?php echo $editDesign ? 'Edit Graphics Design' : 'Upload Graphics Design'; ?></h2>
  </div>

  <?php foreach ($errors as $error): ?>
    <div class="alert alert-danger">
      <?php echo htmlspecialchars($error); ?>
    </div>
  <?php endforeach; ?>

  <?php if ($success !== ''): ?>
    <div class="alert alert-success">
      <?php echo htmlspecialchars($success); ?>
    </div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="row g-3">
    <?php if ($editDesign): ?>
      <input type="hidden" name="design_id" value="<?php echo (int) $editDesign['id']; ?>">
    <?php endif; ?>

    <div class="col-md-4">
      <label class="form-label">Code number</label>
      <input 
        type="text" 
        class="form-control" 
        name="code_number" 
        value="<?php echo htmlspecialchars(design_form_value('code_number', $editDesign)); ?>" 
        required
      >
    </div>

    <div class="col-md-4">
      <label class="form-label">Best for</label>
      <select class="form-select" name="best_for" required>
        <option value="">Select type</option>
        <?php foreach ($allowedBestFor as $type): ?>
          <option 
            value="<?php echo htmlspecialchars($type); ?>"
            <?php echo (design_form_value('best_for', $editDesign) === $type) ? 'selected' : ''; ?>
          >
            <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $type))); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-4">
      <label class="form-label">Dominating color</label>
      <select class="form-select" name="dominating_color" required>
        <option value="">Select color</option>
        <?php foreach ($allowedColors as $color): ?>
          <option 
            value="<?php echo htmlspecialchars($color); ?>"
            <?php echo (design_form_value('dominating_color', $editDesign) === $color) ? 'selected' : ''; ?>
          >
            <?php echo htmlspecialchars(ucfirst($color)); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-4">
      <label class="form-label">Second color</label>
      <select class="form-select" name="secondary_color">
        <option value="">No second color</option>
        <?php foreach ($allowedColors as $color): ?>
          <option 
            value="<?php echo htmlspecialchars($color); ?>"
            <?php echo (design_form_value('secondary_color', $editDesign) === $color) ? 'selected' : ''; ?>
          >
            <?php echo htmlspecialchars(ucfirst($color)); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-4">
      <label class="form-label">Designed image</label>
      <input 
        class="form-control" 
        type="file" 
        name="designed_image" 
        accept="image/*" 
        <?php echo $editDesign ? '' : 'required'; ?>
      >
      <?php if ($editDesign && !empty($editDesign['image_path'])): ?>
        <div class="form-text">Leave empty to keep the current image.</div>
        <img src="<?php echo htmlspecialchars($editDesign['image_path']); ?>" class="img-fluid rounded border mt-2" style="max-height: 160px;" alt="Current design">
      <?php endif; ?>
    </div>

    <div class="col-md-8">
      <label class="form-label">Description</label>
      <textarea 
        class="form-control" 
        name="description" 
        rows="3"
      ><?php echo htmlspecialchars(design_form_value('description', $editDesign)); ?></textarea>
    </div>

    <div class="col-12">
      <button class="btn btn-dark btn-lg" type="submit"><?php echo $editDesign ? 'Update design' : 'Upload design'; ?></button>
      <a class="btn btn-outline-secondary btn-lg" href="gallery.php">View gallery</a>
      <?php if ($editDesign): ?>
        <a class="btn btn-outline-secondary btn-lg" href="designs.php">Upload new</a>
      <?php endif; ?>
    </div>

  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
