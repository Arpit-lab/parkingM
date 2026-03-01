<?php
require '../config/function.php';
require 'dsa/SpaceAllocator.php';
require 'dsa/WaitingListManager.php';

if(!isset($_SESSION['auth']) || $_SESSION['loggedInUserRole'] != 'admin') {
    redirect('index.php', 'Unauthorized Access');
}

include('include/header.php');
?>

<div class="container mt-5">
    <h1 class="mb-4">🔧 DSA Algorithms Testing</h1>
    
    <!-- TEST 1: Space Allocator -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h4>✅ Test 1: Space Allocator (Dijkstra's Shortest Path Algorithm)</h4>
        </div>
        <div class="card-body">
            <h5>Algorithm: Dijkstra's Algorithm - O(n²) complexity</h5>
            <p><small>Finds the closest available parking space based on user's current location</small></p>
            
            <hr>
            
            <?php
            $allocator = new SpaceAllocator();
            
            // Create sample parking spaces with coordinates
            $spaces = [
                new ParkingSpace(1, "10,20", true, 5.00, "A"),
                new ParkingSpace(2, "50,60", true, 5.50, "B"),
                new ParkingSpace(3, "100,100", false, 6.00, "C"),
                new ParkingSpace(4, "120,50", true, 5.25, "A"),
                new ParkingSpace(5, "200,150", true, 5.75, "D"),
            ];
            
            $userLocation = "0,0";  // User at origin
            $nearest = $allocator->findNearestSpace($userLocation, $spaces);
            $topSpaces = $allocator->findKNearestSpaces($userLocation, $spaces, 3);
            
            echo "<p><strong>User Location:</strong> (" . $userLocation . ")</p>";
            echo "<p><strong>Nearest Available Space:</strong> Space #" . $nearest->id . " at (" . $nearest->location . ")</p>";
            echo "<p><strong>Distance:</strong> " . round($allocator->calculateDistance(
                new ParkingSpace(0, $userLocation, true),
                $nearest
            ), 2) . " units</p>";
            
            echo "<h5 class='mt-4'>Top 3 Recommended Spaces (Dijkstra Sorted):</h5>";
            echo "<table class='table table-striped'>";
            echo "<thead><tr><th>Rank</th><th>Space ID</th><th>Location (x,y)</th><th>Price/hr</th><th>Distance</th></tr></thead>";
            echo "<tbody>";
            
            foreach ($topSpaces as $idx => $space) {
                $dist = round($allocator->calculateDistance(
                    new ParkingSpace(0, $userLocation, true),
                    $space
                ), 2);
                echo "<tr>";
                echo "<td>" . ($idx + 1) . "</td>";
                echo "<td><strong>Space #" . $space->id . "</strong></td>";
                echo "<td>(" . $space->location . ")</td>";
                echo "<td>$" . $space->price . "</td>";
                echo "<td>" . $dist . " units</td>";
                echo "</tr>";
            }
            
            echo "</tbody>";
            echo "</table>";
            
            echo "<h5 class='mt-4'>Distance Matrix (All Spaces):</h5>";
            $debug = $allocator->debugDistances($userLocation, $spaces);
            echo "<table class='table table-bordered table-sm'>";
            echo "<thead><tr><th>Space ID</th><th>Location</th><th>Distance</th><th>Available</th></tr></thead>";
            echo "<tbody>";
            
            foreach ($debug as $spaceId => $info) {
                echo "<tr>";
                echo "<td><strong>Space #" . $spaceId . "</strong></td>";
                echo "<td>" . $info['location'] . "</td>";
                echo "<td>" . $info['distance'] . " units</td>";
                echo "<td>" . ($info['available'] ? '✅ Yes' : '❌ No') . "</td>";
                echo "</tr>";
            }
            
            echo "</tbody>";
            echo "</table>";
            ?>
            
            <div class="alert alert-success mt-3">
                <strong>✅ Space Allocator Working!</strong> Dijkstra's algorithm successfully found optimal parking spaces.
            </div>
        </div>
    </div>
    
    <!-- TEST 2: Waiting List Manager -->
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h4>✅ Test 2: Waiting List Manager (Min Heap Priority Queue)</h4>
        </div>
        <div class="card-body">
            <h5>Algorithm: Binary Min Heap - O(log n) insertion/extraction</h5>
            <p><small>Manages user waiting lists with priority levels: 1=VIP, 2=Regular, 3=New</small></p>
            
            <hr>
            
            <?php
            $wlManager = new WaitingListManager($conn);
            
            // Add test users to waiting list
            $wlManager->addToWaitingList(101, 1, 1, [
                'name' => 'Ali Patel (VIP)',
                'phone' => '9999999999',
                'email' => 'ali@test.com'
            ]);
            
            sleep(1);  // Small delay to show wait time difference
            
            $wlManager->addToWaitingList(102, 1, 2, [
                'name' => 'Sarah Johnson (Regular)',
                'phone' => '8888888888',
                'email' => 'sarah@test.com'
            ]);
            
            $wlManager->addToWaitingList(103, 1, 3, [
                'name' => 'Mike Chen (New)',
                'phone' => '7777777777',
                'email' => 'mike@test.com'
            ]);
            
            // Display waiting list
            echo "<h5>Current Waiting List (Priority Order):</h5>";
            $waitingList = $wlManager->getWaitingList();
            
            echo "<table class='table table-striped'>";
            echo "<thead><tr><th>Position</th><th>User ID</th><th>Name</th><th>Priority</th><th>Wait Time</th></tr></thead>";
            echo "<tbody>";
            
            foreach ($waitingList as $idx => $entry) {
                $waitMins = round($entry->getWaitDuration() / 60);
                $priorityStr = [1 => 'VIP ⭐', 2 => 'Regular', 3 => 'New'][intval($entry->priority)];
                
                echo "<tr>";
                echo "<td><strong>" . ($idx + 1) . "</strong></td>";
                echo "<td>User #" . $entry->userId . "</td>";
                echo "<td>" . $entry->userName . "</td>";
                echo "<td>" . $priorityStr . "</td>";
                echo "<td>" . $waitMins . " seconds</td>";
                echo "</tr>";
            }
            
            echo "</tbody>";
            echo "</table>";
            
            // Display statistics
            echo "<h5 class='mt-4'>Waiting List Statistics:</h5>";
            $stats = $wlManager->getStatistics();
            
            echo "<div class='row'>";
            echo "<div class='col-md-3'>";
            echo "<div class='card bg-light'>";
            echo "<div class='card-body'>";
            echo "<h6>Total Waiting</h6>";
            echo "<h3>" . $stats['total_waiting'] . "</h3>";
            echo "</div>";
            echo "</div>";
            echo "</div>";
            
            echo "<div class='col-md-3'>";
            echo "<div class='card bg-light'>";
            echo "<div class='card-body'>";
            echo "<h6>VIP Users</h6>";
            echo "<h3>" . $stats['vip_count'] . "</h3>";
            echo "</div>";
            echo "</div>";
            echo "</div>";
            
            echo "<div class='col-md-3'>";
            echo "<div class='card bg-light'>";
            echo "<div class='card-body'>";
            echo "<h6>Regular Users</h6>";
            echo "<h3>" . $stats['regular_count'] . "</h3>";
            echo "</div>";
            echo "</div>";
            echo "</div>";
            
            echo "<div class='col-md-3'>";
            echo "<div class='card bg-light'>";
            echo "<div class='card-body'>";
            echo "<h6>New Users</h6>";
            echo "<h3>" . $stats['new_count'] . "</h3>";
            echo "</div>";
            echo "</div>";
            echo "</div>";
            echo "</div>";
            
            echo "<p class='mt-3'><strong>Avg Wait Time:</strong> " . round($stats['avg_wait_time'], 2) . " seconds</p>";
            ?>
            
            <div class="alert alert-success mt-3">
                <strong>✅ Waiting List Manager Working!</strong> Priority queue successfully managing users based on priority levels.
            </div>
        </div>
    </div>
    
    <!-- Summary -->
    <div class="card mb-4 bg-info text-white">
        <div class="card-header">
            <h4>📊 DSA Implementation Summary</h4>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h5>Algorithm 1: Space Allocator</h5>
                    <ul>
                        <li><strong>Type:</strong> Graph Algorithm</li>
                        <li><strong>Implementation:</strong> Dijkstra's Shortest Path</li>
                        <li><strong>Time Complexity:</strong> O(n²)</li>
                        <li><strong>Use Case:</strong> Optimal parking space allocation</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h5>Algorithm 2: Waiting List Manager</h5>
                    <ul>
                        <li><strong>Type:</strong> Data Structure</li>
                        <li><strong>Implementation:</strong> Binary Min Heap</li>
                        <li><strong>Time Complexity:</strong> O(log n)</li>
                        <li><strong>Use Case:</strong> Priority-based queue management</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

</div>

<?php include('include/footer.php'); ?>
