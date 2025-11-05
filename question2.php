<?php
require_once 'config/database.php';
include 'includes/header.php';

$conn = getDBConnection();
$results = [];
$lga_info = null;
$selected_lga = isset($_GET['lga']) ? $_GET['lga'] : '';

// Get all LGAs in Delta State
$lga_query = "SELECT lga_id, lga_name FROM lga WHERE state_id = 25 ORDER BY lga_name";
$lgas = $conn->query($lga_query);

// If an LGA is selected, get summed results
if ($selected_lga) {
    // Get LGA information
    $lga_info_query = "SELECT lga_name FROM lga WHERE lga_id = ?";
    $stmt = $conn->prepare($lga_info_query);
    $stmt->bind_param("i", $selected_lga);
    $stmt->execute();
    $lga_info = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    // Get summed results for all polling units under this LGA
    $results_query = "SELECT apr.party_abbreviation, SUM(apr.party_score) as total_score
                      FROM announced_pu_results apr
                      INNER JOIN polling_unit pu ON apr.polling_unit_uniqueid = pu.uniqueid
                      WHERE pu.lga_id = ?
                      GROUP BY apr.party_abbreviation
                      ORDER BY total_score DESC";
    
    $stmt = $conn->prepare($results_query);
    $stmt->bind_param("i", $selected_lga);
    $stmt->execute();
    $results_data = $stmt->get_result();
    
    while ($row = $results_data->fetch_assoc()) {
        $results[] = $row;
    }
    $stmt->close();
    
    // Get count of polling units in this LGA
    $pu_count_query = "SELECT COUNT(*) as count FROM polling_unit WHERE lga_id = ?";
    $stmt = $conn->prepare($pu_count_query);
    $stmt->bind_param("i", $selected_lga);
    $stmt->execute();
    $pu_count_result = $stmt->get_result()->fetch_assoc();
    $polling_units_count = $pu_count_result['count'];
    $stmt->close();
}
?>

<div class="card">
    <h2 style="color: #2c3e50; margin-bottom: 10px;">📈 View LGA Summed Results</h2>
    <p style="color: #666; margin-bottom: 30px;">Select a Local Government Area to view the total summed results from all polling units</p>
    
    <form method="GET" action="">
        <div class="form-group">
            <label for="lga">Select Local Government Area (LGA):</label>
            <select name="lga" id="lga" required onchange="this.form.submit()">
                <option value="">-- Select an LGA --</option>
                <?php
                if ($lgas->num_rows > 0) {
                    while ($lga = $lgas->fetch_assoc()) {
                        $selected = ($lga['lga_id'] == $selected_lga) ? 'selected' : '';
                        echo "<option value='{$lga['lga_id']}' $selected>";
                        echo htmlspecialchars($lga['lga_name']);
                        echo "</option>";
                    }
                }
                ?>
            </select>
        </div>
    </form>
</div>

<?php if ($lga_info): ?>
    <div class="card">
        <h3>📍 Local Government Area Information</h3>
        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-top: 15px;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                <div>
                    <strong style="color: #667eea;">LGA Name:</strong><br>
                    <span style="font-size: 1.3em; font-weight: bold;"><?php echo htmlspecialchars($lga_info['lga_name']); ?></span>
                </div>
                <div>
                    <strong style="color: #667eea;">State:</strong><br>
                    <span style="font-size: 1.1em;">Delta State</span>
                </div>
                <div>
                    <strong style="color: #667eea;">Polling Units:</strong><br>
                    <span style="font-size: 1.1em;"><?php echo $polling_units_count; ?> units</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <h3>🗳️ Summed Election Results - All Polling Units</h3>
        
        <?php if (count($results) > 0): ?>
            <?php
            $total_votes = array_sum(array_column($results, 'total_score'));
            ?>
            
            <div style="background: #e8f5e9; padding: 20px; border-radius: 8px; margin: 20px 0;">
                <div style="text-align: center;">
                    <strong style="font-size: 1.5em; color: #2c3e50;">Total Votes Across All Polling Units</strong><br>
                    <span style="font-size: 2.5em; color: #667eea; font-weight: bold;"><?php echo number_format($total_votes); ?></span>
                </div>
                <div style="text-align: center; margin-top: 10px; color: #666;">
                    <small>Aggregated from <?php echo $polling_units_count; ?> polling units in <?php echo htmlspecialchars($lga_info['lga_name']); ?></small>
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Party</th>
                        <th>Total Votes</th>
                        <th>Percentage</th>
                        <th>Vote Distribution</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rank = 1;
                    foreach ($results as $result): 
                        $percentage = $total_votes > 0 ? ($result['total_score'] / $total_votes) * 100 : 0;
                        $row_color = $rank == 1 ? 'background: #fff9e6;' : '';
                    ?>
                        <tr style="<?php echo $row_color; ?>">
                            <td>
                                <strong style="font-size: 1.2em; color: #667eea;"><?php echo $rank++; ?></strong>
                                <?php if ($rank == 2): ?>
                                    <span style="margin-left: 5px;">🏆</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong style="color: #2c3e50; font-size: 1.1em;">
                                    <?php echo htmlspecialchars($result['party_abbreviation']); ?>
                                </strong>
                            </td>
                            <td>
                                <strong style="font-size: 1.1em;">
                                    <?php echo number_format($result['total_score']); ?>
                                </strong>
                            </td>
                            <td>
                                <span style="font-weight: 600; color: #667eea;">
                                    <?php echo number_format($percentage, 2); ?>%
                                </span>
                            </td>
                            <td>
                                <div style="background: #e0e0e0; border-radius: 10px; height: 25px; overflow: hidden; position: relative;">
                                    <div style="background: linear-gradient(90deg, #667eea, #764ba2); width: <?php echo $percentage; ?>%; height: 100%; border-radius: 10px; transition: width 0.3s;"></div>
                                    <span style="position: absolute; right: 10px; top: 3px; font-size: 0.9em; color: #333; font-weight: 600;">
                                        <?php echo number_format($percentage, 1); ?>%
                                    </span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #f8f9fa; font-weight: bold;">
                        <td colspan="2" style="text-align: right; padding-right: 15px;">TOTAL:</td>
                        <td><strong style="font-size: 1.2em; color: #667eea;"><?php echo number_format($total_votes); ?></strong></td>
                        <td><strong>100.00%</strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
            
            <div style="margin-top: 30px;">
                <div style="padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px; color: white;">
                    <h4 style="margin-bottom: 15px; color: white; border: none;">🏆 Winner Summary</h4>
                    <div style="font-size: 1.1em;">
                        <strong><?php echo htmlspecialchars($results[0]['party_abbreviation']); ?></strong> leads with 
                        <strong><?php echo number_format($results[0]['total_score']); ?></strong> votes 
                        (<strong><?php echo number_format(($results[0]['total_score'] / $total_votes) * 100, 2); ?>%</strong>)
                    </div>
                    <?php if (count($results) > 1): ?>
                        <div style="margin-top: 10px; font-size: 0.95em; opacity: 0.9;">
                            Margin of victory: <strong><?php echo number_format($results[0]['total_score'] - $results[1]['total_score']); ?></strong> votes 
                            over <?php echo htmlspecialchars($results[1]['party_abbreviation']); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div style="margin-top: 20px; padding: 15px; background: #e3f2fd; border-radius: 8px; border-left: 5px solid #2196f3;">
                <strong>ℹ️ Note:</strong> These results are calculated by summing all polling unit results under 
                <strong><?php echo htmlspecialchars($lga_info['lga_name']); ?></strong> LGA. 
                This provides an accurate aggregation of all votes cast across the <?php echo $polling_units_count; ?> polling units.
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <strong>ℹ️ No results found</strong> for this Local Government Area.
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php
$conn->close();
include 'includes/footer.php';
?>