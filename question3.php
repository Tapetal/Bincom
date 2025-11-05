<?php
require_once 'config/database.php';
include 'includes/header.php';

$conn = getDBConnection();
$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $polling_unit_uniqueid = $_POST['polling_unit_uniqueid'];
    $party_scores = $_POST['party_score'];
    
    $all_success = true;
    $conn->begin_transaction();
    
    try {
        foreach ($party_scores as $party => $score) {
            if ($score !== '' && $score >= 0) {
                $insert_query = "INSERT INTO announced_pu_results 
                                (polling_unit_uniqueid, party_abbreviation, party_score, entered_by_user, date_entered, user_ip_address) 
                                VALUES (?, ?, ?, 'Admin', NOW(), ?)";
                
                $stmt = $conn->prepare($insert_query);
                $user_ip = $_SERVER['REMOTE_ADDR'];
                $stmt->bind_param("isis", $polling_unit_uniqueid, $party, $score, $user_ip);
                
                if (!$stmt->execute()) {
                    $all_success = false;
                    break;
                }
                $stmt->close();
            }
        }
        
        if ($all_success) {
            $conn->commit();
            $success_message = "✅ Results successfully added for the selected polling unit!";
        } else {
            $conn->rollback();
            $error_message = "❌ Error: Failed to save some results. Please try again.";
        }
    } catch (Exception $e) {
        $conn->rollback();
        $error_message = "❌ Error: " . $e->getMessage();
    }
}

// Get all LGAs for the dropdown
$lga_query = "SELECT lga_id, lga_name FROM lga WHERE state_id = 25 ORDER BY lga_name";
$lgas = $conn->query($lga_query);

// Get all parties from existing results
$parties_query = "SELECT DISTINCT party_abbreviation FROM announced_pu_results ORDER BY party_abbreviation";
$parties_result = $conn->query($parties_query);
$parties = [];
while ($party = $parties_result->fetch_assoc()) {
    $parties[] = $party['party_abbreviation'];
}
?>

<div class="card">
    <h2 style="color: #2c3e50; margin-bottom: 10px;">➕ Add New Polling Unit Results</h2>
    <p style="color: #666; margin-bottom: 30px;">Enter election results for a new polling unit. All party scores will be recorded.</p>
    
    <?php if ($success_message): ?>
        <div class="alert alert-success">
            <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-error">
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>
</div>

<form method="POST" action="" id="resultsForm">
    <div class="card">
        <h3>📍 Step 1: Select Location</h3>
        
        <div class="form-group">
            <label for="lga">Local Government Area (LGA):</label>
            <select name="lga" id="lga" required onchange="loadWards()">
                <option value="">-- Select LGA --</option>
                <?php
                $lgas->data_seek(0);
                while ($lga = $lgas->fetch_assoc()) {
                    echo "<option value='{$lga['lga_id']}'>" . htmlspecialchars($lga['lga_name']) . "</option>";
                }
                ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="ward">Ward:</label>
            <select name="ward" id="ward" required onchange="loadPollingUnits()" disabled>
                <option value="">-- First select an LGA --</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="polling_unit_uniqueid">Polling Unit:</label>
            <select name="polling_unit_uniqueid" id="polling_unit_uniqueid" required disabled>
                <option value="">-- First select a Ward --</option>
            </select>
        </div>
    </div>
    
    <div class="card">
        <h3>🗳️ Step 2: Enter Party Scores</h3>
        <p style="color: #666; margin-bottom: 20px;">Enter the number of votes received by each party. Leave blank or enter 0 for parties with no votes.</p>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px;">
            <?php foreach ($parties as $party): ?>
                <div class="form-group">
                    <label for="party_<?php echo $party; ?>">
                        <strong style="color: #667eea;"><?php echo htmlspecialchars($party); ?></strong>
                    </label>
                    <input type="number" 
                           name="party_score[<?php echo $party; ?>]" 
                           id="party_<?php echo $party; ?>" 
                           min="0" 
                           value="0"
                           placeholder="Enter votes">
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div style="text-align: center; margin-top: 20px;">
        <button type="submit" style="padding: 15px 50px; font-size: 1.1em;">
            💾 Save Results
        </button>
        <button type="reset" style="background: #95a5a6; margin-left: 10px; padding: 15px 50px; font-size: 1.1em;">
            🔄 Reset Form
        </button>
    </div>
</form>

<script>
// Load wards based on selected LGA
function loadWards() {
    const lgaId = document.getElementById('lga').value;
    const wardSelect = document.getElementById('ward');
    const puSelect = document.getElementById('polling_unit_uniqueid');
    
    // Reset dependent dropdowns
    wardSelect.innerHTML = '<option value="">-- Loading... --</option>';
    wardSelect.disabled = true;
    puSelect.innerHTML = '<option value="">-- First select a Ward --</option>';
    puSelect.disabled = true;
    
    if (lgaId) {
        fetch('ajax/ajax_get_wards.php?lga_id=' + lgaId)
            .then(response => response.json())
            .then(data => {
                wardSelect.innerHTML = '<option value="">-- Select Ward --</option>';
                data.forEach(ward => {
                    wardSelect.innerHTML += `<option value="${ward.uniqueid}">${ward.ward_name}</option>`;
                });
                wardSelect.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                wardSelect.innerHTML = '<option value="">-- Error loading wards --</option>';
            });
    }
}

// Load polling units based on selected ward
function loadPollingUnits() {
    const wardId = document.getElementById('ward').value;
    const puSelect = document.getElementById('polling_unit_uniqueid');
    
    puSelect.innerHTML = '<option value="">-- Loading... --</option>';
    puSelect.disabled = true;
    
    if (wardId) {
        fetch('ajax/ajax_get_polling_units.php?uniquewardid=' + wardId)
            .then(response => response.json())
            .then(data => {
                if (Array.isArray(data) && data.length > 0) {
                    puSelect.innerHTML = '<option value="">-- Select Polling Unit --</option>';
                    data.forEach(pu => {
                        puSelect.innerHTML += `<option value="${pu.uniqueid}">${pu.polling_unit_name} (${pu.polling_unit_number})</option>`;
                    });
                    puSelect.disabled = false;
                } else {
                    puSelect.innerHTML = '<option value="">-- No polling units found for this ward --</option>';
                    puSelect.disabled = true;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                puSelect.innerHTML = '<option value="">-- Error loading polling units --</option>';
            });
    }
}

// Form validation
document.getElementById('resultsForm').addEventListener('submit', function(e) {
    const puSelect = document.getElementById('polling_unit_uniqueid');
    
    if (!puSelect.value) {
        e.preventDefault();
        alert('Please select a polling unit before submitting.');
        return false;
    }
    
    // Check if at least one party has votes
    const scores = document.querySelectorAll('input[name^="party_score"]');
    let hasVotes = false;
    scores.forEach(input => {
        if (parseInt(input.value) > 0) {
            hasVotes = true;
        }
    });
    
    if (!hasVotes) {
        const confirm = window.confirm('No votes entered for any party. Do you want to continue?');
        if (!confirm) {
            e.preventDefault();
            return false;
        }
    }
    
    return true;
});
</script>

<?php
$conn->close();
include 'includes/footer.php';
?>