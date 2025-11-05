<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$lga_id = isset($_GET['lga_id']) ? intval($_GET['lga_id']) : 0;

if ($lga_id > 0) {
    $conn = getDBConnection();
    
    $query = "SELECT uniqueid, ward_id, ward_name FROM ward WHERE lga_id = ? ORDER BY ward_name";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $lga_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $wards = [];
    while ($row = $result->fetch_assoc()) {
        $wards[] = [
            'uniqueid' => (int)$row['uniqueid'],
            'ward_id' => (int)$row['ward_id'],
            'ward_name' => $row['ward_name']
        ];
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode($wards);
} else {
    echo json_encode([]);
}
?>