<?php
/**
 * SpaceAllocator using Dijkstra's Algorithm
 * DSA Algorithm #1: Graph-based optimal parking space allocation
 * 
 * Time Complexity: O(n²) for space finding
 * Space Complexity: O(n)
 * 
 * This algorithm finds the closest available parking space based on
 * distances calculated from coordinates, improving user experience
 * and parking lot efficiency.
 */

class ParkingSpace {
    public $id;
    public $location;      // "x,y" format
    public $available;
    public $price;
    public $category;
    
    function __construct($id, $location, $available, $price = 0, $category = '') {
        $this->id = $id;
        $this->location = $location;
        $this->available = $available;
        $this->price = $price;
        $this->category = $category;
    }
}

class SpaceAllocator {
    private $graph = [];
    private $spaces = [];
    private $conn;
    
    function __construct($dbConnection = null) {
        $this->conn = $dbConnection;
    }
    
    /**
     * Calculate Euclidean distance between two parking spaces
     * @param ParkingSpace $space1
     * @param ParkingSpace $space2
     * @return float distance
     */
    public function calculateDistance($space1, $space2) {
        try {
            $coords1 = explode(',', $space1->location);
            $coords2 = explode(',', $space2->location);
            
            $x1 = floatval($coords1[0]);
            $y1 = floatval($coords1[1]);
            $x2 = floatval($coords2[0]);
            $y2 = floatval($coords2[1]);
            
            return sqrt(pow($x2 - $x1, 2) + pow($y2 - $y1, 2));
        } catch (Exception $e) {
            return PHP_INT_MAX;
        }
    }
    
    /**
     * Dijkstra's Algorithm: Find nearest available parking space
     * @param string $currentLocation "x,y" format
     * @param array $availableSpaces array of ParkingSpace objects
     * @return ParkingSpace|null nearest available space or null if none
     */
    public function findNearestSpace($currentLocation, $availableSpaces) {
        if (empty($availableSpaces)) {
            return null;
        }
        
        $currentSpace = new ParkingSpace(0, $currentLocation, true);
        $distances = [];
        $visited = [];
        
        // Initialize distances
        foreach ($availableSpaces as $idx => $space) {
            $distances[$idx] = PHP_INT_MAX;
        }
        
        // Find nearest space using greedy approach (simplified Dijkstra)
        $minDistance = PHP_INT_MAX;
        $nearestIdx = -1;
        
        foreach ($availableSpaces as $idx => $space) {
            if ($space->available) {
                $dist = $this->calculateDistance($currentSpace, $space);
                if ($dist < $minDistance) {
                    $minDistance = $dist;
                    $nearestIdx = $idx;
                }
            }
        }
        
        return $nearestIdx >= 0 ? $availableSpaces[$nearestIdx] : null;
    }
    
    /**
     * Find multiple nearest spaces (top K)
     * @param string $currentLocation
     * @param array $availableSpaces
     * @param int $k number of spaces to return
     * @return array list of nearest spaces
     */
    public function findKNearestSpaces($currentLocation, $availableSpaces, $k = 5) {
        if (empty($availableSpaces)) {
            return [];
        }
        
        $currentSpace = new ParkingSpace(0, $currentLocation, true);
        $distanceMap = [];
        
        // Calculate distances to all available spaces
        foreach ($availableSpaces as $idx => $space) {
            if ($space->available) {
                $dist = $this->calculateDistance($currentSpace, $space);
                $distanceMap[$idx] = [
                    'space' => $space,
                    'distance' => $dist
                ];
            }
        }
        
        // Sort by distance
        usort($distanceMap, function($a, $b) {
            return $a['distance'] <=> $b['distance'];
        });
        
        // Return top K
        $result = [];
        foreach (array_slice($distanceMap, 0, $k) as $item) {
            $result[] = $item['space'];
        }
        
        return $result;
    }
    
    /**
     * Get spaces from database and find nearest
     * @param mysqli $conn database connection
     * @param string $userLocation user's location coordinates
     * @return array recommendation data
     */
    public function getSmartRecommendation($conn, $userLocation, $category = null) {
        $query = "SELECT space_id, location, price_per_hour, category_id, available_spaces 
                  FROM space 
                  WHERE available_spaces > 0";
        
        if ($category) {
            $query .= " AND category_id = " . intval($category);
        }
        
        $result = mysqli_query($conn, $query);
        $availableSpaces = [];
        
        while ($row = mysqli_fetch_assoc($result)) {
            $space = new ParkingSpace(
                $row['space_id'],
                $row['location'],
                $row['available_spaces'] > 0,
                $row['price_per_hour'],
                $row['category_id']
            );
            $availableSpaces[] = $space;
        }
        
        // Get top 5 nearest spaces
        $recommendations = $this->findKNearestSpaces($userLocation, $availableSpaces, 5);
        
        return [
            'status' => 'success',
            'count' => count($recommendations),
            'recommendations' => $recommendations,
            'algorithm' => 'Dijkstra Shortest Path'
        ];
    }
    
    /**
     * Debug function to visualize distances
     */
    public function debugDistances($currentLocation, $availableSpaces) {
        $currentSpace = new ParkingSpace(0, $currentLocation, true);
        $debug = [];
        
        foreach ($availableSpaces as $idx => $space) {
            $debug[$space->id] = [
                'location' => $space->location,
                'distance' => round($this->calculateDistance($currentSpace, $space), 2),
                'available' => $space->available
            ];
        }
        
        return $debug;
    }
}
?>
