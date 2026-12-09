<?php
include 'condb.php';

$response = ["success" => false, "message" => ""];

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $product_name = $_POST["product_name"];
        $description  = $_POST["description"];
        $price        = $_POST["price"];
        $stock        = $_POST["stock"];
        $category_id  = filter_var($_POST["category_id"] ?? null, FILTER_VALIDATE_INT);

        if (!$category_id) {
            http_response_code(400);
            $response["message"] = "กรุณาเลือกหมวดหมู่สินค้า";
            echo json_encode($response);
            exit;
        }

        $categoryStmt = $conn->prepare("SELECT 1 FROM categories WHERE category_id = ?");
        $categoryStmt->execute([$category_id]);
        if (!$categoryStmt->fetchColumn()) {
            http_response_code(400);
            $response["message"] = "ไม่พบหมวดหมู่สินค้าที่เลือก";
            echo json_encode($response);
            exit;
        }

        // ตรวจสอบว่ามีไฟล์ส่งมาหรือไม่
        if (isset($_FILES["image"]) && $_FILES["image"]["error"] === UPLOAD_ERR_OK) {
            $upload_dir = "./uploads/"; // โฟลเดอร์เก็บรูป
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $filename = time() . "_" . basename($_FILES["image"]["name"]);
            $target_file = $upload_dir . $filename;

            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                // บันทึกข่้อมูลลงฐานข้อมูล
                $stmt = $conn->prepare("INSERT INTO Products (product_name, description, price, stock, image, category_id) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$product_name, $description, $price, $stock, $filename, $category_id]);

                $response["success"] = true;
                $response["message"] = "บันทึกสินค้าเรียบร้อยแล้ว";
            } else {
                $response["message"] = "อัปโหลดไฟล์ไม่สำเร็จ";
            }
        } else {
            $response["message"] = "กรุณาเลือกรูปภาพ";
        }
    }
} catch (Exception $e) {
    $response["message"] = "Error: " . $e->getMessage();
}

echo json_encode($response);

