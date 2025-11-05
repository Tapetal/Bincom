<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$uniquewardid = isset($_GET['uniquewardid']) ? intval($_GET['uniquewardid']) : 0;

if ($uniquewardid > 0) {
    $conn = getDBConnection();
    
    $query = "SELECT uniqueid, polling_unit_name, polling_unit_number 
              FROM polling_unit 
              WHERE uniquewardid = ? 
              ORDER BY polling_unit_name";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $uniquewardid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $polling_units = [];
    while ($row = $result->fetch_assoc()) {
        $polling_units[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode($polling_units);
} else {
    echo json_encode([]);
}
?>