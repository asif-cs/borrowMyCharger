<?php
include_once('model/Database.php');

class Pagination {
    private $dbHandle, $dbInstance;
    private $limit;
    private $offset;
    private $total;
    private $search;
    private $cost;
    private $orderBy;
    private $order;
    private $userLat;
    private $userLng;
    private $userRadius;

    public function __construct($radius, $search, $orderBy, $order, $lat, $lng, $limit, $offset, $cost) {
        $this->dbInstance = Database::getInstance();
        $this->dbHandle = $this->dbInstance->getdbConnection();

        // Initialize properties
        $this->search = $search;
        $this->orderBy = $orderBy;
        $this->order = $order;
        $this->limit = $limit;
        $this->offset = $offset;
        $this->userLat = $lat;
        $this->userLng = $lng;
        $this->userRadius = $radius;
        $this->cost = $cost;
    }

    // Retrieve data based on parameters
    public function getData() {
        // SQL query to retrieve data based on provided parameters
        $query = "SELECT ev_chargepoints.*, users.profilephoto, users.username,
                  (6371 * ACOS(COS(RADIANS(:lat)) * COS(RADIANS(ev_chargepoints.lat)) * COS(RADIANS(ev_chargepoints.lng) - RADIANS(:lng)) + SIN(RADIANS(:lat)) * SIN(RADIANS(ev_chargepoints.lat)))) AS distance
                  FROM ev_chargepoints
                  INNER JOIN users ON ev_chargepoints.owner = users.id
                  WHERE (ev_chargepoints.address1 LIKE :search OR ev_chargepoints.address2 LIKE :search OR ev_chargepoints.postcode LIKE :search)";

        // Add cost filtering if provided
        if ($this->cost !== null) {
            $query .= " AND ev_chargepoints.cost <= :cost";
        }

        // Filtering results based on calculated distance
        if ($this->userRadius !== null) {
            $query .= " GROUP BY ev_chargepoints.id HAVING distance <= :radius";
        }

        // Add ordering (with safety check)
        $validSortBy = ['cost', 'distance', 'id'];
        $validOrder = ['asc', 'desc'];
        if (in_array($this->orderBy, $validSortBy) && in_array($this->order, $validOrder)) {
            $query .= " ORDER BY $this->orderBy $this->order";
        }

        // Conditionally append LIMIT and OFFSET
        if ($this->limit !== null && $this->offset !== null) {
            $query .= " LIMIT :offset, :limit";
        }

        // Prepare the statement
        $stmt = $this->dbHandle->prepare($query);

        // Bind parameters
        $searchParam = '%' . $this->search . '%';
        $stmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
        $stmt->bindParam(':lat', $this->userLat, PDO::PARAM_STR);
        $stmt->bindParam(':lng', $this->userLng, PDO::PARAM_STR);
        // Bind parameters if provided
        if ($this->cost !== null) {
            $stmt->bindParam(':cost', $this->cost, PDO::PARAM_STR);
        }
        if ($this->userRadius !== null) {
            $stmt->bindParam(':radius', $this->userRadius, PDO::PARAM_INT);
        }
        if ($this->limit !== null && $this->offset !== null) {
            $stmt->bindParam(':offset', $this->offset, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $this->limit, PDO::PARAM_INT);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($rows === false) {
            throw new Exception("Error executing query: " . implode(" ", $stmt->errorInfo()));
        }
        return $rows;
    }

    // Calculate total count of records
    private function setTotal() {
        $searchParam = '%' . $this->search . '%';
        $stmt = $this->dbHandle->prepare("SELECT COUNT(*) FROM ev_chargepoints WHERE address1 LIKE :search OR address2 LIKE :search OR postcode LIKE :search");
        $stmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
        $stmt->execute();
        $this->total = (int) $stmt->fetchColumn();
    }

    // Check if there are more pages
    public function hasMoreData() {
        $currentDataSet = ceil($this->offset / $this->limit) + 1;
        $totalDataLength = ceil($this->total / $this->limit);
        return $currentDataSet < $totalDataLength;
    }

    // Get paginated data with additional information
    public function getPaginationData($view) {
        try {
            $data = $this->getData();
            switch ($view) {
                case 'map':
                    return ['data' => $data];
                case 'list':
                    $this->setTotal();
                    return ['data' => $data, 'hasMore' => $this->hasMoreData()];
                default:
                    throw new Exception("Invalid view type provided.");
            }
        } catch (Exception $e) {
            throw new Exception("Error: " . $e->getMessage());
        }
    }
}