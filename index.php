<?php
require_once 'config/database.php';
include 'includes/header.php';
?>

<div class="card">
    <h2 style="color: #2c3e50; margin-bottom: 20px;">Welcome to the Election Results Management System</h2>
    <p style="line-height: 1.8; color: #555; margin-bottom: 20px;">
        This system allows you to view and manage election results from the 2011 elections in Delta State, Nigeria.
        The database contains polling unit results across various wards and local government areas.
    </p>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 30px;">
        <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <h3 style="color: white; border-color: rgba(255,255,255,0.3);">📊 View Polling Unit Results</h3>
            <p style="margin-bottom: 15px;">View detailed results for any individual polling unit including votes for all political parties.</p>
            <a href="question1.php" style="background: white; color: #667eea; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">View Results →</a>
        </div>
        
        <div class="card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
            <h3 style="color: white; border-color: rgba(255,255,255,0.3);">📈 View LGA Total Results</h3>
            <p style="margin-bottom: 15px;">View summed total results for all polling units under any Local Government Area.</p>
            <a href="question2.php" style="background: white; color: #f5576c; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">View LGA Results →</a>
        </div>
        
        <div class="card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;">
            <h3 style="color: white; border-color: rgba(255,255,255,0.3);">➕ Add New Results</h3>
            <p style="margin-bottom: 15px;">Enter and store new polling unit results for all political parties in the system.</p>
            <a href="question3.php" style="background: white; color: #00f2fe; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">Add Results →</a>
        </div>
    </div>
</div>

<div class="card">
    <h3>📍 System Information</h3>
    <ul style="line-height: 2; color: #555;">
        <li><strong>State:</strong> Delta State (State ID: 25)</li>
        <li><strong>Election Year:</strong> 2011</li>
        <li><strong>Structure:</strong> Polling Units → Wards → LGAs → State</li>
    </ul>
</div>

<?php
// Get some statistics
$conn = getDBConnection();

$stats = [];

// Count polling units
$result = $conn->query("SELECT COUNT(*) as count FROM polling_unit");
$stats['polling_units'] = $result->fetch_assoc()['count'];

// Count LGAs
$result = $conn->query("SELECT COUNT(*) as count FROM lga");
$stats['lgas'] = $result->fetch_assoc()['count'];

// Count wards
$result = $conn->query("SELECT COUNT(*) as count FROM ward");
$stats['wards'] = $result->fetch_assoc()['count'];

// Count total results recorded
$result = $conn->query("SELECT COUNT(*) as count FROM announced_pu_results");
$stats['results'] = $result->fetch_assoc()['count'];

$conn->close();
?>

<div class="card">
    <h3>📊 Database Statistics</h3>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 20px;">
        <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <div style="font-size: 2.5em; color: #667eea; font-weight: bold;"><?php echo number_format($stats['polling_units']); ?></div>
            <div style="color: #555; margin-top: 10px;">Polling Units</div>
        </div>
        <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <div style="font-size: 2.5em; color: #f5576c; font-weight: bold;"><?php echo number_format($stats['wards']); ?></div>
            <div style="color: #555; margin-top: 10px;">Wards</div>
        </div>
        <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <div style="font-size: 2.5em; color: #00f2fe; font-weight: bold;"><?php echo number_format($stats['lgas']); ?></div>
            <div style="color: #555; margin-top: 10px;">Local Governments</div>
        </div>
        <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <div style="font-size: 2.5em; color: #43e97b; font-weight: bold;"><?php echo number_format($stats['results']); ?></div>
            <div style="color: #555; margin-top: 10px;">Results Recorded</div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>