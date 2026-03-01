# 🅿️ Parking Management System - Complete Setup & Enhancement Plan

## 📋 TABLE OF CONTENTS
1. [MAMP Setup for Mac](#mamp-setup-for-mac)
2. [Database Setup](#database-setup)
3. [Current Application Analysis](#current-application-analysis)
4. [DSA Integration Strategy](#dsa-integration-strategy)
5. [ML Integration Strategy](#ml-integration-strategy)
6. [Implementation Roadmap](#implementation-roadmap)
7. [Testing Instructions](#testing-instructions)

---

## 🖥️ MAMP SETUP FOR MAC

### Step 1: Install MAMP
1. Download MAMP from: https://www.mamp.info/en/mac/
2. Install and open MAMP
3. Click "Start Servers" button

### Step 2: Verify MAMP is Running
- **Apache Port**: http://localhost:8888
- **PHP Version**: Check MAMP Preferences
- **MySQL Port**: 3306 (default)

### Step 3: Access PhpMyAdmin
- URL: `http://localhost:8888/phpmyadmin/`
- Username: `root`
- Password: `root`

### Step 4: Copy Project to MAMP
```bash
# Move the project to MAMP's document root
cp -r /Users/arpitbasnet/Desktop/Parking-Management-System /Applications/MAMP/htdocs/
```

### Step 5: Access Your Application
```
http://localhost:8888/Parking-Management-System/
```

### Current Config Files (Already Updated for MAMP):
- ✅ `/config/dbcon.php` - Updated with MAMP credentials
- ✅ `/user/include/dbcon.php` - Updated with MAMP credentials

**MAMP Credentials:**
- User: `root`
- Password: `root`
- Port: `3306`
- Host: `localhost`

---

## 🗄️ DATABASE SETUP

### Create the Database Schema

1. **Open PhpMyAdmin**: http://localhost:8888/phpmyadmin/
2. **Create Database**: Click "New" → Enter `parkingdb` → Create
3. **Execute the following SQL**:

```sql
-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100),
    username VARCHAR(50) UNIQUE,
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(15),
    password VARCHAR(100),
    role ENUM('admin', 'user'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Vehicle Categories
CREATE TABLE category (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100),
    category_description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Vehicles/Parking Slots
CREATE TABLE tblvehicle (
    ID INT PRIMARY KEY AUTO_INCREMENT,
    ParkingNumber VARCHAR(50),
    OwnerName VARCHAR(100),
    RegistrationNumber VARCHAR(50),
    CheckInDate DATETIME,
    CheckOutDate DATETIME DEFAULT NULL,
    Status VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Parking Spaces
CREATE TABLE space (
    space_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    category_id INT,
    location VARCHAR(255),
    lat DOUBLE,
    lng DOUBLE,
    vehicletype VARCHAR(50),
    price_per_hour DECIMAL(10, 2),
    total_spaces INT,
    available_spaces INT,
    status INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (category_id) REFERENCES category(id)
);

-- User Bookings
CREATE TABLE userspace (
    booking_id INT PRIMARY KEY AUTO_INCREMENT,
    userid INT NOT NULL,
    spaceid INT NOT NULL,
    status INT DEFAULT 1,
    booking_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    checkout_date DATETIME DEFAULT NULL,
    FOREIGN KEY (userid) REFERENCES users(id),
    FOREIGN KEY (spaceid) REFERENCES space(space_id)
);

-- Pricing History (for ML)
CREATE TABLE pricing_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    space_id INT NOT NULL,
    price DECIMAL(10, 2),
    demand_level INT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (space_id) REFERENCES space(space_id)
);

-- Occupancy Log (for ML prediction)
CREATE TABLE occupancy_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    space_id INT NOT NULL,
    occupied_at DATETIME,
    vacated_at DATETIME,
    duration_hours DECIMAL(10, 2),
    recorded_date DATE,
    FOREIGN KEY (space_id) REFERENCES space(space_id)
);

-- Anomaly Detection Log
CREATE TABLE anomaly_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    space_id INT,
    vehicle_id INT,
    anomaly_type VARCHAR(50),
    description TEXT,
    detected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample Users
INSERT INTO users (name, username, email, phone, password, role) VALUES
('Admin User', 'admin', 'admin@parking.com', '1234567890', 'admin123', 'admin'),
('John Doe', 'john', 'john@parking.com', '9876543210', 'john123', 'user'),
('Jane Smith', 'jane', 'jane@parking.com', '9123456780', 'jane123', 'user');
```

---

## 📊 CURRENT APPLICATION ANALYSIS

### Architecture Overview:

```
┌─────────────────────────────────────────┐
│     PARKING MANAGEMENT SYSTEM           │
├─────────────────────────────────────────┤
│  Frontend (HTML/CSS/Bootstrap)          │
├────────────────┬────────────────────────┤
│   ADMIN PANEL  │    USER PANEL          │
├────────────────┼────────────────────────┤
│• Manage Users  │• Browse Spaces         │
│• Track Vehicle │• Book Spaces           │
│• Quick Reports │• Cancel Bookings       │
│• Categories    │• View Bookings         │
└────────────────┴────────────────────────┘
           │
    ┌──────▼──────────┐
    │  PHP Backend    │
    │ (functions.php) │
    └──────┬──────────┘
           │
    ┌──────▼───────────┐
    │ MySQL Database   │
    │    (parkingdb)   │
    └──────────────────┘
```

### Current Database Tables:
- **users**: Authentication & user management
- **category**: Vehicle/parking categories
- **tblvehicle**: Vehicle check-in/out tracking
- **space**: Available parking spaces
- **userspace**: Booking history

### Limitations (WITHOUT DSA/ML):
- ❌ No optimal space allocation algorithm
- ❌ No demand forecasting
- ❌ No dynamic pricing
- ❌ No anomaly detection
- ❌ No intelligent search optimization
- ❌ Linear search complexity

---

## 🔧 DSA INTEGRATION STRATEGY

### **DSA Algorithm #1: GRAPH-BASED SPACE ALLOCATION**
**Problem**: Find optimal parking space allocation considering distance and availability

**Implementation**: 
- Use **Graph** data structure to represent parking lot layout
- Use **Dijkstra's Algorithm** for shortest path to available space
- Use **Priority Queue** for efficient space ordering

**Location**: Create `/admin/dsa/SpaceAllocator.php`

```php
<?php
/**
 * SpaceAllocator using Dijkstra's Algorithm
 * Finds the closest available parking space
 */

class ParkingSpace {
    public $id;
    public $location;
    public $available;
    
    function __construct($id, $location, $available) {
        $this->id = $id;
        $this->location = $location;
        $this->available = $available;
    }
}

class SpaceAllocator {
    private $graph = [];  // Adjacency matrix
    private $spaces = [];
    
    // Calculate distance between spaces using coordinates
    public function calculateDistance($space1, $space2) {
        $x1 = intval(explode(',', $space1->location)[0]);
        $y1 = intval(explode(',', $space1->location)[1]);
        $x2 = intval(explode(',', $space2->location)[0]);
        $y2 = intval(explode(',', $space2->location)[1]);
        
        return sqrt(pow($x2 - $x1, 2) + pow($y2 - $y1, 2));
    }
    
    // Dijkstra's Algorithm for shortest path
    public function findNearestSpace($currentLocation, $availableSpaces) {
        $distances = array_fill_keys(array_keys($availableSpaces), PHP_INT_MAX);
        $distances[0] = 0;
        $visited = [];
        
        while (count($visited) < count($availableSpaces)) {
            $minDist = PHP_INT_MAX;
            $minIdx = -1;
            
            foreach ($availableSpaces as $idx => $space) {
                if (!isset($visited[$idx]) && $distances[$idx] < $minDist) {
                    $minDist = $distances[$idx];
                    $minIdx = $idx;
                }
            }
            
            if ($minIdx == -1) break;
            $visited[$minIdx] = true;
            
            foreach ($availableSpaces as $idx => $space) {
                if (!isset($visited[$idx])) {
                    $dist = $this->calculateDistance(
                        $availableSpaces[$minIdx], 
                        $availableSpaces[$idx]
                    );
                    if ($distances[$minIdx] + $dist < $distances[$idx]) {
                        $distances[$idx] = $distances[$minIdx] + $dist;
                    }
                }
            }
        }
        
        $minDist = PHP_INT_MAX;
        $nearestIdx = -1;
        foreach ($distances as $idx => $dist) {
            if ($dist < $minDist && $availableSpaces[$idx]->available) {
                $minDist = $dist;
                $nearestIdx = $idx;
            }
        }
        
        return $nearestIdx >= 0 ? $availableSpaces[$nearestIdx] : null;
    }
}
?>
```

**Benefits**:
- ✅ O(n²) optimal space allocation
- ✅ Reduced search time for users
- ✅ Better space utilization

---

### **DSA Algorithm #2: HEAP FOR PRIORITY QUEUE (WAITING LIST)**
**Problem**: Manage waiting list efficiently - first come, first served with priority levels

**Implementation**: 
- Use **Binary Heap** (Max/Min Heap) data structure
- Prioritize VIP/recurring users
- Track waiting time

**Location**: Create `/admin/dsa/WaitingListManager.php`

```php
<?php
/**
 * WaitingListManager using Min Heap (Priority Queue)
 * Manages user waiting list for parking spaces
 */

class WaitingListEntry {
    public $userId;
    public $priority;  // 1: VIP, 2: Regular, 3: New
    public $waitTime;  // Unix timestamp
    
    function __construct($userId, $priority = 2) {
        $this->userId = $userId;
        $this->priority = $priority;
        $this->waitTime = time();
    }
}

class MinHeap {
    private $heap = [];
    
    public function push($entry) {
        $this->heap[] = $entry;
        $this->bubbleUp(count($this->heap) - 1);
    }
    
    public function pop() {
        if (empty($this->heap)) return null;
        
        $min = $this->heap[0];
        $this->heap[0] = array_pop($this->heap);
        
        if (!empty($this->heap)) {
            $this->bubbleDown(0);
        }
        
        return $min;
    }
    
    private function bubbleUp($idx) {
        while ($idx > 0) {
            $parentIdx = intval(($idx - 1) / 2);
            
            if ($this->compare($parentIdx, $idx) > 0) {
                $this->swap($parentIdx, $idx);
                $idx = $parentIdx;
            } else {
                break;
            }
        }
    }
    
    private function bubbleDown($idx) {
        $count = count($this->heap);
        
        while (true) {
            $smallest = $idx;
            $left = 2 * $idx + 1;
            $right = 2 * $idx + 2;
            
            if ($left < $count && $this->compare($left, $smallest) < 0) {
                $smallest = $left;
            }
            
            if ($right < $count && $this->compare($right, $smallest) < 0) {
                $smallest = $right;
            }
            
            if ($smallest != $idx) {
                $this->swap($idx, $smallest);
                $idx = $smallest;
            } else {
                break;
            }
        }
    }
    
    private function compare($i, $j) {
        $entry1 = $this->heap[$i];
        $entry2 = $this->heap[$j];
        
        // Compare by priority (lower is higher priority), then by wait time
        if ($entry1->priority != $entry2->priority) {
            return $entry1->priority - $entry2->priority;
        }
        return $entry1->waitTime - $entry2->waitTime;
    }
    
    private function swap($i, $j) {
        $temp = $this->heap[$i];
        $this->heap[$i] = $this->heap[$j];
        $this->heap[$j] = $temp;
    }
    
    public function isEmpty() {
        return empty($this->heap);
    }
}

class WaitingListManager {
    private $pq;
    
    function __construct() {
        $this->pq = new MinHeap();
    }
    
    public function addToWaitingList($userId, $priority = 2) {
        $entry = new WaitingListEntry($userId, $priority);
        $this->pq->push($entry);
        return "User #$userId added to waiting list with priority: $priority";
    }
    
    public function getNextUser() {
        return $this->pq->pop();
    }
    
    public function hasWaitingUsers() {
        return !$this->pq->isEmpty();
    }
}
?>
```

**Benefits**:
- ✅ O(log n) insertion and extraction
- ✅ Fair waiting system
- ✅ Priority-based allocation

---

## 🤖 ML INTEGRATION STRATEGY

### **ML Model #1: DEMAND FORECASTING**
**Problem**: Predict parking demand to optimize pricing and availability

**Tech**: PHP + Simple Linear Regression

**Location**: Create `/admin/ml/DemandForecaster.php`

```php
<?php
/**
 * Demand Forecasting using Linear Regression
 * Predicts occupancy based on historical data
 */

class DemandForecaster {
    private $conn;
    private $historicalData = [];
    
    function __construct($dbConnection) {
        $this->conn = $dbConnection;
        $this->loadHistoricalData();
    }
    
    private function loadHistoricalData() {
        $query = "SELECT 
                    HOUR(occupied_at) as hour,
                    COUNT(*) as occupancy
                  FROM occupancy_log
                  WHERE recorded_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                  GROUP BY hour
                  ORDER BY hour";
        
        $result = mysqli_query($this->conn, $query);
        while ($row = mysqli_fetch_assoc($result)) {
            $this->historicalData[] = [
                'x' => intval($row['hour']),
                'y' => intval($row['occupancy'])
            ];
        }
    }
    
    // Linear Regression: y = mx + b
    public function predictOccupancy($hour) {
        if (count($this->historicalData) < 2) {
            return 50;  // Default estimate
        }
        
        $n = count($this->historicalData);
        $sumX = $sumY = $sumXY = $sumX2 = 0;
        
        foreach ($this->historicalData as $point) {
            $sumX += $point['x'];
            $sumY += $point['y'];
            $sumXY += $point['x'] * $point['y'];
            $sumX2 += $point['x'] * $point['x'];
        }
        
        $m = ($n * $sumXY - $sumX * $sumY) / ($n * $sumX2 - $sumX * $sumX);
        $b = ($sumY - $m * $sumX) / $n;
        
        $prediction = $m * $hour + $b;
        return max(0, min(100, round($prediction)));  // Clamp 0-100
    }
    
    // Predict peak hours
    public function getPeakHours() {
        $predictions = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $predictions[$hour] = $this->predictOccupancy($hour);
        }
        
        arsort($predictions);
        return array_slice(array_keys($predictions), 0, 5);
    }
    
    // Dynamic pricing recommendation
    public function recommendPrice($basePrice, $hour) {
        $occupancy = $this->predictOccupancy($hour);
        
        if ($occupancy > 80) {
            return $basePrice * 1.5;  // Surge pricing
        } elseif ($occupancy > 50) {
            return $basePrice * 1.2;
        } elseif ($occupancy < 30) {
            return $basePrice * 0.8;  // Discount pricing
        }
        
        return $basePrice;
    }
}
?>
```

**Benefits**:
- ✅ Predict demand patterns
- ✅ Real-time pricing optimization
- ✅ Better capacity planning

---

### **ML Model #2: ANOMALY DETECTION**
**Problem**: Detect suspicious parking behavior (overstays, frequent check-ins, etc.)

**Tech**: Isolation Forest concept / Statistical methods

**Location**: Create `/admin/ml/AnomalyDetector.php`

```php
<?php
/**
 * Anomaly Detection using Statistical Methods
 * Detects unusual parking behavior
 */

class AnomalyDetector {
    private $conn;
    private $threshold = 2.5;  // Standard deviation multiplier
    
    function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }
    
    // Detect overstay (Duration > 3 std devs from mean)
    public function detectOverstay() {
        $query = "SELECT 
                    HOUR(TIMEDIFF(vacated_at, occupied_at)) as duration,
                    vehicle_id,
                    space_id,
                    occupied_at
                  FROM occupancy_log
                  WHERE vacated_at IS NOT NULL
                  AND recorded_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        
        $result = mysqli_query($this->conn, $query);
        $durations = [];
        
        while ($row = mysqli_fetch_assoc($result)) {
            $durations[] = $row['duration'];
        }
        
        if (count($durations) < 3) return [];
        
        $mean = array_sum($durations) / count($durations);
        $variance = 0;
        
        foreach ($durations as $d) {
            $variance += pow($d - $mean, 2);
        }
        
        $stdDev = sqrt($variance / count($durations));
        $upperBound = $mean + ($this->threshold * $stdDev);
        
        $anomalies = [];
        $result = mysqli_query($this->conn, $query);
        
        while ($row = mysqli_fetch_assoc($result)) {
            if ($row['duration'] > $upperBound) {
                $anomalies[] = [
                    'type' => 'OVERSTAY',
                    'vehicle_id' => $row['vehicle_id'],
                    'duration' => $row['duration'] . ' hours',
                    'severity' => 'HIGH'
                ];
                
                $this->logAnomaly(
                    $row['space_id'],
                    $row['vehicle_id'],
                    'OVERSTAY',
                    'Duration: ' . $row['duration'] . ' hours'
                );
            }
        }
        
        return $anomalies;
    }
    
    // Detect frequent check-ins (Same user > 3 times/day)
    public function detectFrequentUsers() {
        $query = "SELECT 
                    userid,
                    DATE(booking_date) as booking_day,
                    COUNT(*) as check_ins
                  FROM userspace
                  WHERE booking_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                  GROUP BY userid, booking_day
                  HAVING check_ins > 3";
        
        $result = mysqli_query($this->conn, $query);
        $anomalies = [];
        
        while ($row = mysqli_fetch_assoc($result)) {
            $anomalies[] = [
                'type' => 'FREQUENT_USER',
                'user_id' => $row['userid'],
                'check_ins_today' => $row['check_ins'],
                'severity' => 'LOW'
            ];
        }
        
        return $anomalies;
    }
    
    private function logAnomaly($spaceId, $vehicleId, $type, $description) {
        $query = "INSERT INTO anomaly_log (space_id, vehicle_id, anomaly_type, description)
                  VALUES ($spaceId, $vehicleId, '$type', '$description')";
        mysqli_query($this->conn, $query);
    }
}
?>
```

**Benefits**:
- ✅ Detect parking violations early
- ✅ Identify VIP/frequent users for rewards
- ✅ Risk management

---

## 📋 IMPLEMENTATION ROADMAP

### **Phase 1: Database Setup (TODAY - 1 hour)**
- [ ] Create MySQL database schema
- [ ] Insert sample data
- [ ] Verify connections

### **Phase 2: DSA Integration (TODAY - 2 hours)**
- [ ] Create SpaceAllocator.php with Dijkstra's Algorithm
- [ ] Create WaitingListManager.php with Min Heap
- [ ] Integrate into existing search functionality
- [ ] Test with sample data

### **Phase 3: ML Integration (TODAY - 2 hours)**
- [ ] Create DemandForecaster.php
- [ ] Create AnomalyDetector.php
- [ ] Add ML dashboard showing predictions
- [ ] Set up data logging tables

### **Phase 4: UI Enhancements (TODAY/After submission - 1 hour)**
- [ ] Add "Recommended Space" feature
- [ ] Show peak hours on dashboard
- [ ] Display pricing recommendations
- [ ] Show anomaly alerts for admins

### **Phase 5: Testing & Documentation (TODAY - 30 mins)**
- [ ] Test all DSA implementations
- [ ] Verify ML predictions
- [ ] Document code and algorithms
- [ ] Create demo data

---

## 🧪 TESTING INSTRUCTIONS

### Test DSA Algorithms:

```php
<?php
// Test SpaceAllocator
require 'dsa/SpaceAllocator.php';

$allocator = new SpaceAllocator();
$space1 = new ParkingSpace(1, "10,20", true);
$space2 = new ParkingSpace(2, "50,60", true);
$space3 = new ParkingSpace(3, "100,100", false);

$availableSpaces = [$space1, $space2, $space3];
$nearest = $allocator->findNearestSpace("0,0", $availableSpaces);
echo "Nearest space: " . $nearest->id . " at " . $nearest->location;
?>
```

### Test ML Models:

```php
<?php
// Test DemandForecaster
require 'ml/DemandForecaster.php';

$forecaster = new DemandForecaster($conn);

// Predict occupancy at 6 PM
$occupancy = $forecaster->predictOccupancy(18);
echo "Expected occupancy at 6 PM: " . $occupancy . "%";

// Get recommended price
$price = $forecaster->recommendPrice(5.00, 18);
echo "Recommended price: $" . $price;
?>
```

---

## 📁 NEW FILE STRUCTURE AFTER INTEGRATION

```
Parking-Management-System/
├── admin/
│   ├── dsa/
│   │   ├── SpaceAllocator.php          ✨ NEW
│   │   └── WaitingListManager.php      ✨ NEW
│   ├── ml/
│   │   ├── DemandForecaster.php        ✨ NEW
│   │   └── AnomalyDetector.php         ✨ NEW
│   └── ml-dashboard.php                ✨ NEW
├── config/
│   ├── dbcon.php                       ✏️ UPDATED
│   └── function.php
├── user/
│   └── include/
│       └── dbcon.php                   ✏️ UPDATED
└── MAMP_SETUP_AND_DSA_ML_PLAN.md      📄 THIS FILE
```

---

## 🚀 QUICK START CHECKLIST

- [ ] Install MAMP on Mac
- [ ] Copy project to `/Applications/MAMP/htdocs/`
- [ ] Create database in PhpMyAdmin
- [ ] Run SQL schema
- [ ] Test login
- [ ] Create DSA files
- [ ] Create ML files
- [ ] Test algorithms
- [ ] Deploy and demo

---

**Good luck with your semester project! 🎓**
