<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

try {
    $conn = new mysqli("localhost", "root", "", "oseanografi");
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Koneksi database gagal"
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "status" => "error",
        "message" => "Gunakan method POST"
    ]);
    exit();
}

$conn->query("DELETE FROM api_tokens WHERE waktu_kadaluarsa < NOW()");

$token = bin2hex(random_bytes(32));

$stmt = $conn->prepare(
    "INSERT INTO api_tokens
    (token, waktu_dibuat, waktu_kadaluarsa)
    VALUES (?, NOW(), DATE_ADD(NOW(), INTERVAL 120 SECOND))"
);

$stmt->bind_param("s", $token);

if ($stmt->execute()) {

    $result = $conn->query(
        "SELECT waktu_kadaluarsa
         FROM api_tokens
         WHERE id = " . $conn->insert_id
    );

    $data = $result->fetch_assoc();

    echo json_encode([
        "status" => "success",
        "message" => "Token berhasil dibuat",
        "token" => $token,
        "masa_aktif" => "120 detik",
        "waktu_kadaluarsa" => $data['waktu_kadaluarsa']
    ], JSON_PRETTY_PRINT);

} else {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Gagal membuat token"
    ]);
}

$stmt->close();
$conn->close();
?>