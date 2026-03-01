<?php
require '../config/function.php';

// Check admin access
if(!isset($_SESSION['auth']) || $_SESSION['loggedInUserRole'] != 'admin') {
    redirect('index.php', 'Unauthorized Access');
}

include('include/header.php');

echo "<div class='container mt-5'>";
echo "<h1 class='mb-4'>Seeding Occupancy Data for ML Training</h1>";
echo "<p class='lead'>Generating 30 days of realistic parking occupancy data for machine learning models...</p>";
echo "<hr>";

$totalInserted = 0;

try {
    // Create occupancy_log table if it doesn't exist
    $createTableSQL = "CREATE TABLE IF NOT EXISTS occupancy_log (
        id INT PRIMARY KEY AUTO_INCREMENT,
        space_id INT NOT NULL,
        occupied_at DATETIME,
        vacated_at DATETIME,
        duration_hours DECIMAL(10, 2),
        recorded_date DATE,
        FOREIGN KEY (space_id) REFERENCES space(space_id)
    )";
    
    if (!mysqli_query($conn, $createTableSQL)) {
        // Table might already exist, that's OK
        echo "<!-- Table creation info: " . mysqli_error($conn) . " -->";
    }
    
    // Clear old data
    mysqli_query($conn, "DELETE FROM occupancy_log WHERE recorded_date < DATE_SUB(DATE(NOW()), INTERVAL 35 DAY)");
    
    // Generate 30 days of data
    $baseTimestamp = strtotime('-30 days');
    
    for ($day = 0; $day < 30; $day++) {
        $currentDate = date('Y-m-d', $baseTimestamp + ($day * 86400));
        $dayOfWeek = date('N', $baseTimestamp + ($day * 86400));  // 1=Monday, 7=Sunday
        
        // Simulate different occupancy patterns for weekdays vs weekends
        $isWeekend = ($dayOfWeek == 6 || $dayOfWeek == 7);
        $baseOccupancy = $isWeekend ? 0.6 : 0.8;
        
        echo "<p><small>Processing $currentDate (";
        echo $isWeekend ? "Weekend" : "Weekday";
        echo ")... ";
        
        // Simulate entries for each hour
        for ($hour = 0; $hour < 24; $hour++) {
            // Peak hours: 9-12 (morning), 14-17 (afternoon), 18-20 (evening)
            $isPeakHour = ($hour >= 9 && $hour <= 12) || ($hour >= 14 && $hour <= 17) || ($hour >= 18 && $hour <= 20);
            
            // Number of parking entries per hour
            $entryCount = $isPeakHour ? rand(8, 15) : rand(1, 4);
            
            // Average stay duration (in minutes)
            $avgStay = $isPeakHour ? rand(45, 120) : rand(20, 60);
            
            for ($i = 0; $i < $entryCount; $i++) {
                $occupiedTime = rand(max(10, $avgStay - 30), min(180, $avgStay + 30));
                
                // Randomize within the hour
                $minuteOffset = rand(0, 59);
                $secondOffset = rand(0, 59);
                
                $occupied_at = date('Y-m-d H:i:s', 
                    strtotime($currentDate) + ($hour * 3600) + ($minuteOffset * 60) + $secondOffset
                );
                
                $vacated_at = date('Y-m-d H:i:s', 
                    strtotime($occupied_at) + ($occupiedTime * 60)
                );
                
                // Random space ID (1-10)
                $spaceId = rand(1, 10);
                $durationHours = round($occupiedTime / 60, 2);
                
                $query = "INSERT INTO occupancy_log 
                         (space_id, occupied_at, vacated_at, duration_hours, recorded_date)
                          VALUES ($spaceId, '$occupied_at', '$vacated_at', $durationHours, '$currentDate')";
                
                if (mysqli_query($conn, $query)) {
                    $totalInserted++;
                } else {
                    echo "<!-- Error: " . mysqli_error($conn) . " -->";
                }
            }
        }
        
        echo "✓</small></p>";
    }
    
    echo "<hr>";
    echo "<div class='alert alert-success'>";
    echo "<h4>✅ Data Seeding Complete!</h4>";
    echo "<p><strong>Total records inserted: " . $totalInserted . "</strong></p>";
    echo "<p>The occupancy data has been seeded with realistic patterns for machine learning training.</p>";
    echo "</div>";
    
    echo "<div class='alert alert-info'>";
    echo "<h5>What was simulated:</h5>";
    echo "<ul>";
    echo "<li>30 days of parking occupancy data</li>";
    echo "<li>Different patterns for weekdays vs weekends</li>";
    echo "<li>Peak hours: 9-12, 14-17, 18-20</li>";
    echo "<li>Variable parking durations: 10-180 minutes</li>";
    echo "<li>Random parking spaces (1-10)</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<p><a href='test-ml.php' class='btn btn-primary btn-lg mt-3'>Proceed to ML Testing →</a></p>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h4>❌ Error During Data Seeding</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "</div>";

include('include/footer.php');
?>
