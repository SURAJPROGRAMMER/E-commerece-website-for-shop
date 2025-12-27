<?php
// Database connection (same credentials as index.php)
$host = "localhost";
$user = "root";
$pass = "";
$db   = "ecommerce_db";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// upload dir (ensure writable)
$uploadDir = __DIR__ . '/../uploads/categories/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$uploadWebPath = '/e-commerce/uploads/categories/'; // adjust if site root differs

function handleUploadedImage($file, $uploadDir) {
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if (!in_array(mime_content_type($file['tmp_name']), $allowed)) {
        return null;
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $name = time() . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dest = $uploadDir . $name;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return $name;
    }
    return null;
}

// Handle POST: add or update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['category_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $id   = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($name === '') {
        header('Location: category.php?msg=' . urlencode('Category name required'));
        exit;
    }

    // If updating and there's an existing image, fetch it
    $existingImage = null;
    if ($id > 0) {
        $s = $conn->prepare("SELECT image FROM categories WHERE category_id = ?");
        $s->bind_param('i', $id);
        $s->execute();
        $r = $s->get_result();
        $row = $r->fetch_assoc();
        $existingImage = $row['image'] ?? null;
        $s->close();
    }

    // handle new uploaded image (if any)
    $newImage = handleUploadedImage($_FILES['image'] ?? null, $uploadDir);

    if ($id > 0) {
        if ($newImage) {
            $stmt = $conn->prepare("UPDATE categories SET category_name = ?, description = ?, image = ? WHERE category_id = ?");
            $stmt->bind_param('sssi', $name, $desc, $newImage, $id);
        } else {
            $stmt = $conn->prepare("UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?");
            $stmt->bind_param('ssi', $name, $desc, $id);
        }
        $stmt->execute();
        $stmt->close();

        // delete old file if replaced
        if ($newImage && $existingImage) {
            $oldPath = $uploadDir . $existingImage;
            if (is_file($oldPath)) @unlink($oldPath);
        }

        header('Location: category.php?msg=' . urlencode('Category updated'));
        exit;
    } else {
        $stmt = $conn->prepare("INSERT INTO categories (category_name, description, image) VALUES (?, ?, ?)");
        $imgParam = $newImage ?: null;
        $stmt->bind_param('sss', $name, $desc, $imgParam);
        $stmt->execute();
        $stmt->close();
        header('Location: category.php?msg=' . urlencode('Category added'));
        exit;
    }
}

// Handle delete via GET
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delId = (int)$_GET['id'];
    if ($delId > 0) {
        // get image name
        $s = $conn->prepare("SELECT image FROM categories WHERE category_id = ?");
        $s->bind_param('i', $delId);
        $s->execute();
        $res = $s->get_result();
        $row = $res->fetch_assoc();
        $imageToDelete = $row['image'] ?? null;
        $s->close();

        $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
        $stmt->bind_param('i', $delId);
        $stmt->execute();
        $stmt->close();

        if ($imageToDelete) {
            $p = $uploadDir . $imageToDelete;
            if (is_file($p)) @unlink($p);
        }

        header('Location: category.php?msg=' . urlencode('Category deleted'));
        exit;
    }
}

// If editing, fetch data
$editCat = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $stmt = $conn->prepare("SELECT category_id, category_name, description, image FROM categories WHERE category_id = ?");
        $stmt->bind_param('i', $editId);
        $stmt->execute();
        $res = $stmt->get_result();
        $editCat = $res->fetch_assoc();
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
    <h2 class="text-center mb-4">Manage Categories</h2>

    <?php if (!empty($_GET['msg'])): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($_GET['msg']); ?></div>
    <?php endif; ?>

    <!-- Add / Edit Form -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="post" action="category.php" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?php echo $editCat ? (int)$editCat['category_id'] : 0; ?>">
                <div class="mb-3">
                    <label class="form-label">Category Name</label>
                    <input type="text" name="category_name" class="form-control" required value="<?php echo $editCat ? htmlspecialchars($editCat['category_name']) : ''; ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"><?php echo $editCat ? htmlspecialchars($editCat['description']) : ''; ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Image (optional)</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                    <?php if (!empty($editCat['image'])): ?>
                        <div class="mt-2">
                            <img src="<?php echo htmlspecialchars($uploadWebPath . $editCat['image']); ?>" alt="cat" style="max-width:150px;">
                            <p class="small text-muted">Uploading a new image will replace the existing one.</p>
                        </div>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary"><?php echo $editCat ? 'Update Category' : 'Add Category'; ?></button>
                <?php if ($editCat): ?>
                    <a href="category.php" class="btn btn-secondary ms-2">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <h4 class="mb-3">Existing Categories</h4>
    <div class="row">
        <?php
        $category_sql = "SELECT * FROM categories ORDER BY category_name";
        $category_result = $conn->query($category_sql);
        if ($category_result && $category_result->num_rows > 0) {
            while ($cat = $category_result->fetch_assoc()) {
                $name = htmlspecialchars($cat['category_name'] ?? 'Unnamed');
                $desc = htmlspecialchars(substr($cat['description'] ?? '', 0, 80));
                $id = (int)($cat['category_id'] ?? 0);
                echo '
                <div class="col-md-4 mb-4">
                    <div class="card text-center shadow-sm border-0 h-100">
                        <div class="card-body d-flex flex-column">         
                            <h5 class="card-title">'.$name.'</h5>
                            <p class="card-text mb-4">'.$desc.'...</p>
                            <div class="mt-auto">
                                <a href="category.php?edit='.$id.'" class="btn btn-outline-primary btn-sm me-2">Edit</a>
                                <a href="category.php?action=delete&id='.$id.'" class="btn btn-outline-danger btn-sm" onclick="return confirm(\'Delete this category?\')">Delete</a>
                            </div>
                        </div>
                    </div>
                </div>';
            }
        } else {
            echo "<p class='text-center text-muted'>No categories found.</p>";
        }
        // free result if set
        if (isset($category_result) && $category_result instanceof mysqli_result) {
            $category_result->free();
        }
        ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
// close connection
$conn->close();
?>