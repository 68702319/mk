<?php

include 'condb.php';

$action = $_POST['action'] ?? null;
$categoryExists = static function ($categoryId) use ($conn) {
    $stmt = $conn->prepare("SELECT 1 FROM categories WHERE category_id = :category_id");
    $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
    $stmt->execute();
    return (bool) $stmt->fetchColumn();
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action) {
    // เพิ่ม / แก้ไข / ลบ
    switch($action) {

        case 'add':
            $product_name = $_POST['product_name'];
            $description = $_POST['description'];
            $price = $_POST['price'];
            $stock = $_POST['stock'];
            $category_id = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);

            if (!$category_id || !$categoryExists($category_id)) {
                echo json_encode(["error" => "กรุณาเลือกหมวดหมู่สินค้าที่ถูกต้อง"]);
                break;
            }

            // อัพโหลดไฟล์รูป
            $filename = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                $targetDir = "uploads/";
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                $filename = time() . '_' . basename($_FILES['image']['name']);
                $targetFile = $targetDir . $filename;
                move_uploaded_file($_FILES['image']['tmp_name'], $targetFile);
            }

            $sql = "INSERT INTO products (product_name, description, price, stock, image, category_id)
                    VALUES (:product_name, :description, :price, :stock, :image, :category_id)";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':product_name', $product_name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':price', $price);
            $stmt->bindParam(':stock', $stock);
            $stmt->bindParam(':image', $filename);
            $stmt->bindValue(':category_id', $category_id, PDO::PARAM_INT);

            if ($stmt->execute()) {
                echo json_encode(["message" => "เพิ่มสินค้าสำเร็จ"]);
            } else {
                echo json_encode(["error" => "เพิ่มสินค้าล้มเหลว"]);
            }
            break;

        case 'update':
            $product_id = $_POST['product_id'];
            $product_name = $_POST['product_name'];
            $description = $_POST['description'];
            $price = $_POST['price'];
            $stock = $_POST['stock'];
            $category_id = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);

            if (!$category_id || !$categoryExists($category_id)) {
                echo json_encode(["error" => "กรุณาเลือกหมวดหมู่สินค้าที่ถูกต้อง"]);
                break;
            }

            // อัพโหลดไฟล์รูป
            if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                $targetDir = "uploads/";
                $filename = time() . '_' . basename($_FILES['image']['name']);
                $targetFile = $targetDir . $filename;
                move_uploaded_file($_FILES['image']['tmp_name'], $targetFile);
                $imageSQL = ", image = :image";
            } else {
                $imageSQL = "";
            }

            $sql = "UPDATE products SET 
                        product_name = :product_name,
                        description = :description,
                        price = :price,
                        stock = :stock,
                        category_id = :category_id
                        $imageSQL
                    WHERE product_id = :product_id";
            $stmt = $conn->prepare($sql);

            $stmt->bindParam(':product_name', $product_name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':price', $price);
            $stmt->bindParam(':stock', $stock);
            $stmt->bindValue(':category_id', $category_id, PDO::PARAM_INT);
            $stmt->bindParam(':product_id', $product_id);
            if (isset($filename)) $stmt->bindParam(':image', $filename);

            if ($stmt->execute()) {
                echo json_encode(["message" => "แก้ไขสินค้าสำเร็จ"]);
            } else {
                echo json_encode(["error" => "แก้ไขสินค้าล้มเหลว"]);
            }
            break;

      case 'delete':
    $product_id = $_POST['product_id'];

    // 🔍 ดึงชื่อไฟล์รูปจากฐานข้อมูลก่อนลบ
    $stmt = $conn->prepare("SELECT image FROM products WHERE product_id = :product_id");
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product && !empty($product['image'])) {
        $filePath = "uploads/" . $product['image'];
        // 🧹 ลบไฟล์รูปถ้ามีอยู่จริง
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    // 🔥 ลบข้อมูลสินค้าออกจากฐานข้อมูล
    $stmt = $conn->prepare("DELETE FROM products WHERE product_id = :product_id");
    $stmt->bindParam(':product_id', $product_id);

    if ($stmt->execute()) {
        echo json_encode(["message" => "ลบสินค้าสำเร็จ และลบรูปภาพออกจากโฟลเดอร์แล้ว"]);
    } else {
        echo json_encode(["error" => "ลบสินค้าล้มเหลว"]);
    }
    break;


        default:
            echo json_encode(["error" => "Action ไม่ถูกต้อง"]);
            break;
    }

} else {
    // GET: ดึงข้อมูลสินค้า
    $stmt = $conn->prepare("SELECT products.*, categories.category_name
                            FROM products
                            LEFT JOIN categories ON products.category_id = categories.category_id
                            ORDER BY products.product_id ASC");
    if ($stmt->execute()) {
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(["success" => true, "data" => $products]);
    } else {
        echo json_encode(["success" => false, "data" => []]);
    }
}
?>
