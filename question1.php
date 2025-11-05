<?php
require_once 'config/database.php';
include 'includes/header.php';

$conn = getDBConnection();
$results = [];
$polling_unit_info = null;
$selected_pu = isset($_GET['polling_unit']) ? $_GET['polling_unit'] : '';

// ✅ Fixed query — use LGA join to filter Delta (state_id = 25)
$polling_units_query = "
    SELECT pu.uniqueid, pu.polling_unit_name, pu.polling_unit_number, pu.ward_id
    FROM polling_unit pu
    INNER JOIN lga l ON pu.lga_id = l.lga_id
    WHERE l.state_id = 25
    ORDER BY pu.polling_unit_name
";

$polling_units = $conn->query($polling_units_query);

// If a polling unit is selected, get its results
if ($selected_pu) {
    // Get polling unit information
    $pu_info_query = "
        SELECT pu.polling_unit_name, pu.polling_unit_number, 
               w.ward_name, l.lga_name
        FROM polling_unit pu
        LEFT JOIN ward w ON pu.uniquewardid = w.uniqueid
        LEFT JOIN lga l ON pu.lga_id = l.lga_id
        WHERE pu.uniqueid = ?
    ";
    
    $stmt = $conn->prepare($pu_info_query);
    $stmt->bind_param("i", $selected_pu);
    $stmt->execute();
    $polling_unit_info = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    // Get results for the selected polling unit
    $results_query = "
        SELECT party_abbreviation, SUM(party_score) AS party_score
        FROM announced_pu_results 
        WHERE polling_unit_uniqueid = ?
        GROUP BY party_abbreviation
        ORDER BY party_score DESC
    ";
    
    $stmt = $conn->prepare($results_query);
    $stmt->bind_param("i", $selected_pu);
    $stmt->execute();
    $results_data = $stmt->get_result();
    
    while ($row = $results_data->fetch_assoc()) {
        $results[] = $row;
    }
    $stmt->close();
}
?>

<div class="card">
    <h2 style="color: #2c3e50; margin-bottom: 10px;">📊 View Polling Unit Results</h2>
    <p style="color: #666; margin-bottom: 30px;">Select a polling unit to view its detailed election results</p>
    
    <form method="GET" action="">
        <div class="form-group">
            <label for="polling_unit">Select Polling Unit:</label>
            <select name="polling_unit" id="polling_unit" required onchange="this.form.submit()">
                <option value="">-- Select a Polling Unit --</option>
                <?php
                if ($polling_units && $polling_units->num_rows > 0) {
                    while ($pu = $polling_units->fetch_assoc()) {
                        $selected = ($pu['uniqueid'] == $selected_pu) ? 'selected' : '';
                        echo "<option value='{$pu['uniqueid']}' $selected>";
                        echo htmlspecialchars($pu['polling_unit_name']) . " (ID: {$pu['uniqueid']})";
                        echo "</option>";
                    }
                } else {
                    echo "<option disabled>No polling units found</option>";
                }
                ?>
            </select>
        </div>
    </form>
</div>

<?php if ($polling_unit_info): ?>
    <div class="card">
        <h3>📍 Polling Unit Information</h3>
        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-top: 15px;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                <div>
                    <strong style="color: #667eea;">Polling Unit Name:</strong><br>
                    <span style="font-size: 1.1em;"><?php echo htmlspecialchars($polling_unit_info['polling_unit_name']); ?></span>
                </div>
                <div>
                    <strong style="color: #667eea;">Polling Unit Number:</strong><br>
                    <span style="font-size: 1.1em;"><?php echo htmlspecialchars($polling_unit_info['polling_unit_number']); ?></span>
                </div>
                <div>
                    <strong style="color: #667eea;">Ward:</strong><br>
                    <span style="font-size: 1.1em;"><?php echo htmlspecialchars($polling_unit_info['ward_name']); ?></span>
                </div>
                <div>
                    <strong style="color: #667eea;">Local Government:</strong><br>
                    <span style="font-size: 1.1em;"><?php echo htmlspecialchars($polling_unit_info['lga_name']); ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <h3>🗳️ Election Results by Party</h3>
        
        <?php if (count($results) > 0): ?>
            <?php $total_votes = array_sum(array_column($results, 'party_score')); ?>
            
            <div style="background: #e8f5e9; padding: 15px; border-radius: 8px; margin: 20px 0; text-align: center;">
                <strong style="font-size: 1.3em; color: #2c3e50;">Total Votes: <?php echo number_format($total_votes); ?></strong>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Party</th>
                        <th>Votes</th>
                        <th>Percentage</th>
                        <th>Vote Bar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rank = 1;
                    foreach ($results as $result): 
                        $percentage = $total_votes > 0 ? ($result['party_score'] / $total_votes) * 100 : 0;
                    ?>
                        <tr>
                            <td><strong><?php echo $rank++; ?></strong></td>
                            <td><strong style="color: #667eea;"><?php echo htmlspecialchars($result['party_abbreviation']); ?></strong></td>
                            <td><strong><?php echo number_format($result['party_score']); ?></strong></td>
                            <td><?php echo number_format($percentage, 2); ?>%</td>
                            <td>
                                <div style="background: #e0e0e0; border-radius: 10px; height: 20px; overflow: hidden;">
                                    <div style="background: linear-gradient(90deg, #667eea, #764ba2); width: <?php echo $percentage; ?>%; height: 100%; border-radius: 10px;"></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="margin-top: 30px; padding: 20px; background: #fff3cd; border-radius: 8px; border-left: 5px solid #ffc107;">
                <strong>📌 Summary:</strong><br>
                <p style="margin-top: 10px; color: #555;">
                    Leading Party: <strong style="color: #667eea;"><?php echo htmlspecialchars($results[0]['party_abbreviation']); ?></strong> 
                    with <strong><?php echo number_format($results[0]['party_score']); ?></strong> votes 
                    (<?php echo number_format(($results[0]['party_score'] / $total_votes) * 100, 2); ?>%)
                </p>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <strong>ℹ️ No results found</strong> for this polling unit.
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php
$conn->close();
include 'includes/footer.php';
?>
