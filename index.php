<?php
// Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$db = "ecommerce_db";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My E-Commerce Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background-color: #3d0de9ff;
        }
        .navbar-brand, .nav-link {
            color: white !important;
        }
        .hero {
            background: url('photo/front1.jpeg') center/cover no-repeat;
            height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.6);
        }
        /* new: inner content with its own background image */
        .hero .content-card {
            width: 80%;
            max-width: 900px;
            padding: 2rem;
            border-radius: 12px;
            background: linear-gradient(rgba(0,0,0,0.35), rgba(0,0,0,0.35)), url('images/hero-inner.jpg') center/cover no-repeat;
            box-shadow: 0 6px 18px rgba(0,0,0,0.25);
        }
        .product-card img {
            height: 200px;
            object-fit: cover;
        }
    </style>
</head>
<body>

<!-- 🧭 Navbar -->
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand" href="#">DGS</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="#">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="#">Shop</a></li>
        <li class="nav-item"><a class="nav-link" href="#">Cart</a></li>
        <li class="nav-item"><a class="nav-link" href="#">Login/sign</li>
        <li class="nav-item"><a class="nav-link" href="#">search</li>
      </ul>
    </div>
  </div>
</nav>

<!-- 🌟 Hero Section -->
<div class="hero text-center">
    <div class="content-card">
        <h1>Welcome to our Dipendra Gendra Store</h1>
        <p>Shop our favorite products online easily</p>
        <a href="#" class="btn btn-primary">Shop Now</a>
    </div>
</div>

<!-- 🏷️ Categories Section -->
<div class="container mt-5">
    <h2 class="text-center mb-4">Shop by Category</h2>
    <div class="row">
        <?php
        $category_sql = "SELECT * FROM categories LIMIT 6";
        $category_result = $conn->query($category_sql);
        if ($category_result->num_rows > 0) {
            while ($cat = $category_result->fetch_assoc()) {
                echo '
                <div class="col-md-4 mb-4">
                    <div class="card text-center shadow-sm border-0">
                        <div class="card-body">         
                            <h5 class="card-title">'.htmlspecialchars($cat['category_name']).'</h5>
                            <p class="card-text">'.htmlspecialchars(substr($cat['description'], 0, 80)).'...</p>
                            <a href="shop.php?category='.$cat['category_id'].'" class="btn btn-outline-primary btn-sm">View Products</a>
                        </div>
                    </div>
                </div>';
            }
        } else {
            echo "<p class='text-center text-muted'>No categories found.</p>";
        }
        ?>
    </div>
</div>

<!-- 🛍️ Latest Products Section -->
<div class="container mt-5 mb-5">
    <h2 class="text-center mb-4">Latest Products</h2>
    <div class="row">
        <?php
        $product_sql = "SELECT * FROM products ORDER BY created_at DESC LIMIT 8";
        $product_result = $conn->query($product_sql);
        if ($product_result->num_rows > 0) {
            while ($product = $product_result->fetch_assoc()) {
                $image = $product['image'] ? $product['image'] : 'images/no-image.jpg';
                echo '
                <div class="col-md-3 mb-4">
                    <div class="card product-card shadow-sm border-0">
                        <img src="'.$image.'" class="card-img-top" alt="Product Image">
                        <div class="card-body text-center">
                            <h6 class="card-title">'.htmlspecialchars($product['name']).'</h6>
                            <p class="text-success fw-bold">Rs. '.number_format($product['price'], 2).'</p>
                            <a href="product.php?id='.$product['product_id'].'" class="btn btn-sm btn-primary">View Details</a>
                        </div>
                    </div>
                </div>';
            }
        } else {
            echo "<p class='text-center text-muted'>No products available yet.</p>";
        }
        ?>
    </div>
</div>

<!-- 📞 Footer -->
<footer class="bg-dark text-white text-center p-3">
    <p>Dipak gender store <br>    
    <p>&copy; <?php echo date('Y'); ?> MyShop | All Rights Reserved</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
