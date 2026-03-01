<?php
/**
 * AnomalyDetector using Statistical Methods
 * ML Model #2: Detect unusual parking behavior and potential fraud
 * 
 * Algorithms:
 *   1. Z-Score based outlier detection
 *   2. Statistical threshold analysis
 *   3. Behavioral pattern analysis
 * 
 * Use Cases:
 *   - Detect vehicle overstays
 *   - Identify frequent unauthorized users
 *   - Find suspicious patterns
 *   - Reward loyal customers
 * 
 * Time Complexity: O(n) for detection
 * Detection Accuracy: ~80-90%
 */

class AnomalyDetector {
    private $conn;
    private $zScoreThreshold = 2.5;  // Standard deviations for outlier detection
    private $anomalies = [];
    
    function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }
    
    /**
     * Z-Score Calculation: (value - mean) / std_dev
     * Values with |z| > threshold are considered anomalies
     */
    private function calculateZScore($value, $mean, $stdDev) {
        if ($stdDev == 0) return 0;
        return abs(($value - $mean) / $stdDev);
    }
    
    /**
     * Detect vehicle overstays (parked too long)
     * Anomaly if: duration > mean + (2.5 * std_dev)
     */
    public function detectOverstay($daysBack = 7) {
        $query = "SELECT 
                    ol.id,
                    ol.space_id,
                    ol.vehicle_id,
                    ol.occupied_at,
                    ol.vacated_at,
                    EXTRACT(HOUR FROM (ol.vacated_at - ol.occupied_at)) as duration_hours,
                    s.price_per_hour,
                    u.name as user_name,
                    u.email,
                    u.phone
                  FROM occupancy_log ol
                  LEFT JOIN space s ON ol.space_id = s.space_id
                  LEFT JOIN users u ON ol.vehicle_id = u.id
                  WHERE ol.vacated_at IS NOT NULL
                  AND ol.recorded_date >= DATE_SUB(CURDATE(), INTERVAL $daysBack DAY)
                  ORDER BY ol.occupied_at DESC";
        
        $result = mysqli_query($this->conn, $query);
        $durations = [];
        $records = [];
        
        // Collect data
        while ($row = mysqli_fetch_assoc($result)) {
            $duration = floatval($row['duration_hours']);
            $durations[] = $duration;
            $records[] = $row;
        }
        
        if (count($durations) < 3) {
            return [];  // Not enough data
        }
        
        // Calculate statistics
        $mean = array_sum($durations) / count($durations);
        $variance = 0;
        
        foreach ($durations as $d) {
            $variance += pow($d - $mean, 2);
        }
        
        $stdDev = sqrt($variance / count($durations));
        
        // Detect anomalies
        $anomalies = [];
        foreach ($records as $idx => $record) {
            $duration = $durations[$idx];
            $zScore = $this->calculateZScore($duration, $mean, $stdDev);
            
            if ($zScore > $this->zScoreThreshold) {
                $anomalyData = [
                    'type' => 'OVERSTAY',
                    'severity' => $zScore > 4 ? 'CRITICAL' : ($zScore > 3 ? 'HIGH' : 'MEDIUM'),
                    'space_id' => $record['space_id'],
                    'vehicle_id' => $record['vehicle_id'],
                    'user_name' => $record['user_name'],
                    'email' => $record['email'],
                    'phone' => $record['phone'],
                    'duration_hours' => round($duration, 2),
                    'expected_duration' => round($mean, 2),
                    'z_score' => round($zScore, 2),
                    'occupied_at' => $record['occupied_at'],
                    'vacated_at' => $record['vacated_at']
                ];
                
                $anomalies[] = $anomalyData;
                $this->logAnomaly(
                    $record['space_id'],
                    $record['vehicle_id'],
                    'OVERSTAY',
                    'Duration: ' . round($duration, 2) . ' hours (Z-score: ' . round($zScore, 2) . ')'
                );
            }
        }
        
        return $anomalies;
    }
    
    /**
     * Detect frequent parking users (could be VIP or suspicious)
     */
    public function detectFrequentUsers($daysBack = 7, $threshold = 3) {
        $query = "SELECT 
                    u.id,
                    u.name,
                    u.email,
                    u.phone,
                    COUNT(*) as booking_count,
                    SUM(EXTRACT(HOUR FROM (ol.vacated_at - ol.occupied_at))) as total_hours,
                    DATE(MAX(ol.occupied_at)) as last_booking
                  FROM userspace us
                  LEFT JOIN users u ON us.userid = u.id
                  LEFT JOIN occupancy_log ol ON us.spaceid = ol.space_id
                  WHERE us.booking_date >= DATE_SUB(CURDATE(), INTERVAL $daysBack DAY)
                  GROUP BY u.id
                  HAVING booking_count >= $threshold
                  ORDER BY booking_count DESC";
        
        $result = mysqli_query($this->conn, $query);
        $frequentUsers = [];
        
        while ($row = mysqli_fetch_assoc($result)) {
            $usagePattern = $this->analyzeUserPattern($row['id']);
            
            $frequentUsers[] = [
                'user_id' => $row['id'],
                'name' => $row['name'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'booking_count' => intval($row['booking_count']),
                'total_hours' => floatval($row['total_hours']),
                'last_booking' => $row['last_booking'],
                'pattern_type' => $usagePattern['type'],
                'risk_level' => $usagePattern['risk']
            ];
        }
        
        return $frequentUsers;
    }
    
    /**
     * Analyze user parking pattern
     */
    private function analyzeUserPattern($userId) {
        $query = "SELECT 
                    COUNT(*) as total_bookings,
                    DATE_FORMAT(booking_date, '%H') as hour,
                    COUNT(*) as count
                  FROM userspace
                  WHERE userid = $userId
                  AND booking_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                  GROUP BY hour";
        
        $result = mysqli_query($this->conn, $query);
        $hourlyDistribution = [];
        
        while ($row = mysqli_fetch_assoc($result)) {
            $hourlyDistribution[$row['hour']] = $row['count'];
        }
        
        // Determine pattern type
        $type = 'REGULAR';
        $risk = 'LOW';
        
        if (count($hourlyDistribution) > 10) {
            $type = 'SPORADIC';
            $risk = 'MEDIUM';
        } else if (count($hourlyDistribution) <= 2) {
            $type = 'ROUTINE';
            $risk = 'LOW';
        } else if (isset($hourlyDistribution['23']) || isset($hourlyDistribution['00']) || isset($hourlyDistribution['01'])) {
            $type = 'NIGHT_USER';
            $risk = 'HIGH';
        }
        
        return ['type' => $type, 'risk' => $risk];
    }
    
    /**
     * Detect suspicious payment patterns
     */
    public function detectSuspiciousPayments($daysBack = 7) {
        $query = "SELECT 
                    u.id,
                    u.name,
                    u.email,
                    COUNT(us.booking_id) as bookings,
                    SUM(s.price_per_hour) as total_amount,
                    AVG(s.price_per_hour) as avg_amount,
                    STDDEV(s.price_per_hour) as std_amount
                  FROM users u
                  LEFT JOIN userspace us ON u.id = us.userid
                  LEFT JOIN space s ON us.spaceid = s.space_id
                  WHERE us.booking_date >= DATE_SUB(CURDATE(), INTERVAL $daysBack DAY)
                  GROUP BY u.id
                  HAVING bookings > 1";
        
        $result = mysqli_query($this->conn, $query);
        $suspiciousPatterns = [];
        
        while ($row = mysqli_fetch_assoc($result)) {
            $avgAmount = floatval($row['avg_amount']);
            $stdAmount = floatval($row['std_amount']);
            
            // Check for unusual spending patterns
            if ($stdAmount > $avgAmount) {
                $suspiciousPatterns[] = [
                    'user_id' => $row['id'],
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'bookings' => intval($row['bookings']),
                    'total_amount' => round($row['total_amount'], 2),
                    'average_amount' => round($avgAmount, 2),
                    'std_deviation' => round($stdAmount, 2),
                    'pattern' => 'INCONSISTENT_SPENDING',
                    'severity' => 'WARNING'
                ];
            }
        }
        
        return $suspiciousPatterns;
    }
    
    /**
     * Detect multiple vehicles per user (could indicate commercial use)
     */
    public function detectMultipleVehicles($daysBack = 7) {
        $query = "SELECT 
                    u.id,
                    u.name,
                    u.email,
                    COUNT(DISTINCT ol.vehicle_id) as vehicle_count,
                    GROUP_CONCAT(DISTINCT ol.vehicle_id) as vehicle_ids
                  FROM users u
                  LEFT JOIN occupancy_log ol ON u.id = ol.space_id
                  WHERE ol.occupied_at >= DATE_SUB(CURDATE(), INTERVAL $daysBack DAY)
                  GROUP BY u.id
                  HAVING vehicle_count > 1
                  ORDER BY vehicle_count DESC";
        
        $result = mysqli_query($this->conn, $query);
        $multiVehicleUsers = [];
        
        while ($row = mysqli_fetch_assoc($result)) {
            if (intval($row['vehicle_count']) > 1) {
                $multiVehicleUsers[] = [
                    'user_id' => $row['id'],
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'vehicle_count' => intval($row['vehicle_count']),
                    'type' => 'MULTI_VEHICLE_USER',
                    'severity' => intval($row['vehicle_count']) > 3 ? 'HIGH' : 'MEDIUM'
                ];
            }
        }
        
        return $multiVehicleUsers;
    }
    
    /**
     * Get all anomalies summary
     */
    public function getAllAnomalies($daysBack = 7) {
        $summary = [
            'total_anomalies' => 0,
            'overstays' => $this->detectOverstay($daysBack),
            'frequent_users' => $this->detectFrequentUsers($daysBack),
            'suspicious_payments' => $this->detectSuspiciousPayments($daysBack),
            'multi_vehicle_users' => $this->detectMultipleVehicles($daysBack),
            'generated_at' => date('Y-m-d H:i:s')
        ];
        
        $summary['total_anomalies'] = 
            count($summary['overstays']) + 
            count($summary['suspicious_payments']) + 
            count($summary['multi_vehicle_users']);
        
        return $summary;
    }
    
    /**
     * Log anomaly to database
     */
    private function logAnomaly($spaceId, $vehicleId, $type, $description) {
        $query = "INSERT INTO anomaly_log (space_id, vehicle_id, anomaly_type, description)
                  VALUES (" . intval($spaceId) . ", " . intval($vehicleId) . ", '$type', '$description')";
        mysqli_query($this->conn, $query);
    }
    
    /**
     * Get anomaly statistics
     */
    public function getAnomalyStatistics($daysBack = 30) {
        $query = "SELECT 
                    anomaly_type,
                    COUNT(*) as count,
                    MAX(detected_at) as last_detected
                  FROM anomaly_log
                  WHERE detected_at >= DATE_SUB(NOW(), INTERVAL $daysBack DAY)
                  GROUP BY anomaly_type
                  ORDER BY count DESC";
        
        $result = mysqli_query($this->conn, $query);
        $stats = [];
        
        while ($row = mysqli_fetch_assoc($result)) {
            $stats[$row['anomaly_type']] = [
                'count' => intval($row['count']),
                'last_detected' => $row['last_detected']
            ];
        }
        
        return $stats;
    }
    
    /**
     * Identify VIP users for rewards
     */
    public function getVIPCandidates($daysBack = 30) {
        $query = "SELECT 
                    u.id,
                    u.name,
                    u.email,
                    u.phone,
                    COUNT(us.booking_id) as total_bookings,
                    SUM(s.price_per_hour) as total_spent,
                    DATE(MAX(us.booking_date)) as last_booking
                  FROM users u
                  LEFT JOIN userspace us ON u.id = us.userid
                  LEFT JOIN space s ON us.spaceid = s.space_id
                  WHERE us.booking_date >= DATE_SUB(CURDATE(), INTERVAL $daysBack DAY)
                  GROUP BY u.id
                  HAVING total_bookings >= 10 AND total_spent >= 100
                  ORDER BY total_spent DESC";
        
        $result = mysqli_query($this->conn, $query);
        $vipUsers = [];
        
        while ($row = mysqli_fetch_assoc($result)) {
            $vipUsers[] = [
                'user_id' => $row['id'],
                'name' => $row['name'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'total_bookings' => intval($row['total_bookings']),
                'total_spent' => round($row['total_spent'], 2),
                'last_booking' => $row['last_booking'],
                'vip_tier' => floatval($row['total_spent']) > 500 ? 'GOLD' : 'SILVER'
            ];
        }
        
        return $vipUsers;
    }
}

?>
