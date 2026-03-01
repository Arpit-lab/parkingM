<?php
/**
 * WaitingListManager using Min Heap (Priority Queue)
 * DSA Algorithm #2: Efficient waiting list management with priority levels
 * 
 * Time Complexity: 
 *   - Insert: O(log n)
 *   - Extract Min: O(log n)
 *   - Peek: O(1)
 * Space Complexity: O(n)
 * 
 * This implementation uses a binary min-heap to manage a priority queue
 * for parking space waiting lists, ensuring fair and efficient allocation.
 */

class WaitingListEntry {
    public $userId;
    public $userName;
    public $spaceId;
    public $priority;      // 1: VIP, 2: Regular, 3: New user
    public $waitTime;      // Unix timestamp
    public $phone;
    public $email;
    
    function __construct($userId, $spaceId, $priority = 2, $name = '', $phone = '', $email = '') {
        $this->userId = $userId;
        $this->spaceId = $spaceId;
        $this->priority = $priority;
        $this->waitTime = time();
        $this->userName = $name;
        $this->phone = $phone;
        $this->email = $email;
    }
    
    public function getWaitDuration() {
        return time() - $this->waitTime;
    }
}

/**
 * MinHeap Data Structure
 * Maintains ordering based on priority and wait time
 */
class MinHeap {
    private $heap = [];
    private $size = 0;
    
    /**
     * Insert new element maintaining heap property
     * Time: O(log n)
     */
    public function push($entry) {
        $this->heap[$this->size] = $entry;
        $this->bubbleUp($this->size);
        $this->size++;
    }
    
    /**
     * Extract minimum element
     * Time: O(log n)
     */
    public function pop() {
        if ($this->size == 0) return null;
        
        $min = $this->heap[0];
        $this->size--;
        
        if ($this->size > 0) {
            $this->heap[0] = $this->heap[$this->size];
            unset($this->heap[$this->size]);
            $this->bubbleDown(0);
        } else {
            unset($this->heap[0]);
        }
        
        return $min;
    }
    
    /**
     * Peek at minimum element without removing
     * Time: O(1)
     */
    public function peek() {
        return isset($this->heap[0]) ? $this->heap[0] : null;
    }
    
    /**
     * Bubble up to maintain heap property after insertion
     */
    private function bubbleUp($idx) {
        while ($idx > 0) {
            $parentIdx = intval(($idx - 1) / 2);
            
            if ($this->compare($this->heap[$idx], $this->heap[$parentIdx]) < 0) {
                $this->swap($idx, $parentIdx);
                $idx = $parentIdx;
            } else {
                break;
            }
        }
    }
    
    /**
     * Bubble down to maintain heap property after extraction
     */
    private function bubbleDown($idx) {
        while (true) {
            $smallest = $idx;
            $left = 2 * $idx + 1;
            $right = 2 * $idx + 2;
            
            if ($left < $this->size && $this->compare($this->heap[$left], $this->heap[$smallest]) < 0) {
                $smallest = $left;
            }
            
            if ($right < $this->size && $this->compare($this->heap[$right], $this->heap[$smallest]) < 0) {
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
    
    /**
     * Compare two entries
     * Returns: < 0 if a has higher priority, > 0 if b has higher priority
     */
    private function compare($entryA, $entryB) {
        // First compare by priority (lower number = higher priority)
        if ($entryA->priority != $entryB->priority) {
            return $entryA->priority - $entryB->priority;
        }
        // If same priority, compare by wait time (earlier = higher priority)
        return $entryA->waitTime - $entryB->waitTime;
    }
    
    private function swap($i, $j) {
        $temp = $this->heap[$i];
        $this->heap[$i] = $this->heap[$j];
        $this->heap[$j] = $temp;
    }
    
    public function isEmpty() {
        return $this->size == 0;
    }
    
    public function size() {
        return $this->size;
    }
    
    public function getAll() {
        $result = [];
        for ($i = 0; $i < $this->size; $i++) {
            $result[] = $this->heap[$i];
        }
        return $result;
    }
}

/**
 * WaitingListManager
 * Manages parking space waiting lists using priority queue
 */
class WaitingListManager {
    private $conn;
    private $pq;
    
    function __construct($dbConnection = null) {
        $this->conn = $dbConnection;
        $this->pq = new MinHeap();
    }
    
    /**
     * Add user to waiting list
     * Priority: 1 = VIP (returning customers), 2 = Regular, 3 = New users
     */
    public function addToWaitingList($userId, $spaceId, $priority = 2, $userData = null) {
        $name = $userData['name'] ?? 'User #' . $userId;
        $phone = $userData['phone'] ?? '';
        $email = $userData['email'] ?? '';
        
        $entry = new WaitingListEntry($userId, $spaceId, $priority, $name, $phone, $email);
        $this->pq->push($entry);
        
        // Store in database
        if ($this->conn) {
            $query = "INSERT INTO waiting_list (user_id, space_id, priority, added_at) 
                      VALUES ($userId, $spaceId, $priority, NOW())";
            mysqli_query($this->conn, $query);
        }
        
        return [
            'status' => 'success',
            'message' => "User #$userId added to waiting list (Priority: $priority)",
            'position' => $this->pq->size()
        ];
    }
    
    /**
     * Get next user in waiting list
     */
    public function getNextUser() {
        return $this->pq->pop();
    }
    
    /**
     * Peek next user without removing
     */
    public function peekNextUser() {
        return $this->pq->peek();
    }
    
    /**
     * Get current waiting list (sorted by priority)
     */
    public function getWaitingList() {
        return $this->pq->getAll();
    }
    
    /**
     * Get user position in waiting list
     */
    public function getUserPosition($userId) {
        $list = $this->pq->getAll();
        foreach ($list as $idx => $entry) {
            if ($entry->userId == $userId) {
                return $idx + 1;  // 1-indexed
            }
        }
        return -1;  // Not found
    }
    
    /**
     * Remove user from waiting list
     */
    public function removeFromWaitingList($userId) {
        $list = $this->pq->getAll();
        $this->pq = new MinHeap();
        
        $removed = false;
        foreach ($list as $entry) {
            if ($entry->userId != $userId) {
                $this->pq->push($entry);
            } else {
                $removed = true;
                if ($this->conn) {
                    $query = "DELETE FROM waiting_list WHERE user_id = $userId";
                    mysqli_query($this->conn, $query);
                }
            }
        }
        
        return [
            'status' => $removed ? 'success' : 'not_found',
            'message' => $removed ? "User #$userId removed from waiting list" : "User not found in waiting list"
        ];
    }
    
    /**
     * Get user's wait duration
     */
    public function getWaitDuration($userId) {
        $list = $this->pq->getAll();
        foreach ($list as $entry) {
            if ($entry->userId == $userId) {
                return $entry->getWaitDuration();
            }
        }
        return -1;
    }
    
    /**
     * Update user priority (useful for loyalty/VIP upgrades)
     */
    public function upgradePriority($userId, $newPriority) {
        $list = $this->pq->getAll();
        $this->pq = new MinHeap();
        
        $upgraded = false;
        foreach ($list as $entry) {
            if ($entry->userId == $userId) {
                $entry->priority = $newPriority;
                $upgraded = true;
                if ($this->conn) {
                    $query = "UPDATE waiting_list SET priority = $newPriority WHERE user_id = $userId";
                    mysqli_query($this->conn, $query);
                }
            }
            $this->pq->push($entry);
        }
        
        return [
            'status' => $upgraded ? 'success' : 'not_found',
            'message' => $upgraded ? "Priority updated to $newPriority" : "User not found"
        ];
    }
    
    /**
     * Get statistics
     */
    public function getStatistics() {
        $list = $this->pq->getAll();
        $stats = [
            'total_waiting' => count($list),
            'vip_count' => 0,
            'regular_count' => 0,
            'new_count' => 0,
            'avg_wait_time' => 0
        ];
        
        $totalWait = 0;
        foreach ($list as $entry) {
            switch ($entry->priority) {
                case 1: $stats['vip_count']++; break;
                case 2: $stats['regular_count']++; break;
                case 3: $stats['new_count']++; break;
            }
            $totalWait += $entry->getWaitDuration();
        }
        
        if (count($list) > 0) {
            $stats['avg_wait_time'] = round($totalWait / count($list), 2);
        }
        
        return $stats;
    }
    
    /**
     * Check if queue is empty
     */
    public function hasWaitingUsers() {
        return !$this->pq->isEmpty();
    }
    
    /**
     * Clear waiting list
     */
    public function clearWaitingList() {
        $this->pq = new MinHeap();
        if ($this->conn) {
            mysqli_query($this->conn, "TRUNCATE TABLE waiting_list");
        }
        return ['status' => 'success', 'message' => 'Waiting list cleared'];
    }
}

?>
