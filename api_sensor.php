<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

try {
    $conn = new mysqli("localhost", "root", "", "oseanografi");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
    exit();
}

require_once __DIR__ . '/auth.php';

cekToken($conn);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        if ($limit < 1 || $limit > 100) $limit = 10;

        $stmt = $conn->prepare("SELECT * FROM data_sensor ORDER BY waktu_rekam DESC LIMIT ?");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];

        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }

        echo json_encode(["status" => "success", "data" => $data]);
        $stmt->close();
        break;

    case 'POST':
        $json = file_get_contents('php://input');
        $data_telemetri = json_decode($json, true);

        $id_perangkat = $data_telemetri['id_perangkat'] ?? $_POST['id_perangkat'] ?? '';
        $suhu = $data_telemetri['suhu_air'] ?? $_POST['suhu_air'] ?? '';
        $gelombang = $data_telemetri['tinggi_gelombang'] ?? $_POST['tinggi_gelombang'] ?? '';
        $baterai = $data_telemetri['tegangan_baterai'] ?? $_POST['tegangan_baterai'] ?? '';

        if (empty($id_perangkat) || $suhu === '' || $gelombang === '' || $baterai === '') {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Payload tidak lengkap"]);
            break;
        }

        $stmt = $conn->prepare("INSERT INTO data_sensor (id_perangkat, suhu_air, tinggi_gelombang, tegangan_baterai) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sddd", $id_perangkat, $suhu, $gelombang, $baterai);

        if ($stmt->execute()) {
            echo json_encode(["status" => "success", "message" => "Data tersimpan"]);
        } else {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Gagal menyimpan"]);
        }
        $stmt->close();
        break;

    case 'PUT':
        $json = file_get_contents('php://input');
        $data_update = json_decode($json, true) ?? [];
        if (empty($data_update)) {
            parse_str($json, $data_update);
        }

        $id = $data_update['id'] ?? '';
        $suhu = $data_update['suhu_air'] ?? '';
        $gelombang = $data_update['tinggi_gelombang'] ?? '';

        if (empty($id) || $suhu === '' || $gelombang === '') {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "ID, suhu, gelombang wajib diisi"]);
            break;
        }

        $stmt = $conn->prepare("UPDATE data_sensor SET suhu_air = ?, tinggi_gelombang = ? WHERE id = ?");
        $stmt->bind_param("ddi", $suhu, $gelombang, $id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(["status" => "success", "message" => "Data dikalibrasi"]);
            } else {
                // 0 baris berubah: bisa karena ID tidak ada, atau nilainya sama dengan data lama
                $cek = $conn->prepare("SELECT id FROM data_sensor WHERE id = ?");
                $cek->bind_param("i", $id);
                $cek->execute();
                $ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($ada) {
                    echo json_encode(["status" => "success", "message" => "Tidak ada perubahan, nilai sama dengan data sebelumnya"]);
                } else {
                    http_response_code(404);
                    echo json_encode(["status" => "error", "message" => "Data dengan ID tersebut tidak ditemukan"]);
                }
            }
        } else {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Gagal mengubah data"]);
        }
        $stmt->close();
        break;

    case 'DELETE':
        $json = file_get_contents('php://input');
        $data_del = json_decode($json, true) ?? [];
        if (empty($data_del)) {
            parse_str($json, $data_del);
        }

        $id = $data_del['id'] ?? $_GET['id'] ?? '';

        if (empty($id)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "ID wajib diisi"]);
            break;
        }

        $stmt = $conn->prepare("DELETE FROM data_sensor WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            echo json_encode(["status" => "success", "message" => "Data dihapus"]);
        } else {
            http_response_code(404);
            echo json_encode(["status" => "error", "message" => "Data gagal dihapus / ID tidak ditemukan"]);
        }
        $stmt->close();
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method tidak diizinkan"]);
        break;
}

$conn->close();
?>