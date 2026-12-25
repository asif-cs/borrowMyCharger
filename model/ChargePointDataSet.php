<?php
require_once('model/ChargePointData.php');
require_once('model/Database.php');

class ChargePointDataSet
{
    protected $_dbHandle, $_dbInstance;

    public function __construct()
    {
        $this->_dbInstance = Database::getInstance();
        $this->_dbHandle = $this->_dbInstance->getdbConnection();
    }

    public function fetchAllChargePoints()
    {
        $sqlQuery = "SELECT ev.*, u.username, u.profilephoto 
        FROM ev_chargepoints AS ev
        INNER JOIN users AS u ON ev.owner = u.id";
        $statement = $this->_dbHandle->prepare($sqlQuery);
        $statement->execute();
        $row = $statement->fetchAll(PDO::FETCH_ASSOC);
        return $row;
    }

    public function getChargePoint($id)
    {
        $query = $this->_dbHandle->prepare("SELECT * FROM ev_chargepoints WHERE id = :id");
        $query->bindValue(':id', $id);
        $query->execute();
        $result = $query->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            return $result;
        }

        return null; // Return null if no charge point with the given ID is found
    }


    public function getOwnerDetails($chargePointID)
    {
        // Fetch the charge point data
        $query = $this->_dbHandle->prepare("SELECT owner FROM ev_chargepoints WHERE id = :id");
        $query->bindValue(':id', $chargePointID);
        $query->execute();
        $result = $query->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            return null; // Return null if the charge point doesn't exist
        }

        $ownerID = $result['owner'];

        // Fetch the owner data
        $query = $this->_dbHandle->prepare("SELECT * FROM users WHERE id = :id");
        $query->bindValue(':id', $ownerID);
        $query->execute();
        $ownerData = $query->fetch(PDO::FETCH_ASSOC);

        return $ownerData; // Return the owner data (null if not found)
    }

    // Helper method to check if the owner already has a charge point
    private function hasChargePoint($ownerID)
    {
        $query = $this->_dbHandle->prepare("SELECT COUNT(*) FROM ev_chargepoints WHERE owner = :owner");
        $query->bindValue(':owner', $ownerID);
        $query->execute();
        $count = $query->fetchColumn();
        return ($count > 0);
    }

    public function setChargePoint($ownerID, $chargePointData)
    {
        try {
            // Sanitize charge point data
            $address1 = $this->sanitizeInput($chargePointData['address1']);
            $address2 = $this->sanitizeInput($chargePointData['address2']);
            $postcode = $this->sanitizeInput($chargePointData['postcode']);
            $cost = $this->sanitizeInput($chargePointData['cost']);
            $lat = $this->sanitizeInput($chargePointData['lat']);
            $lng = $this->sanitizeInput($chargePointData['lng']);

            // Input validation for charge point data
            if (!$this->validateAddress($address1) || !$this->validateAddress($address2) || !$this->validatePostcode($postcode) || !$this->validateCost($cost) || !$this->validateLatitude($lat) || !$this->validateLongitude($lng)) {
                return "Invalid charge point input. Please check the form fields.";
            }
            // Check if the owner already has a charge point
            if ($this->hasChargePoint($ownerID)) {
                // Perform the update operation
                $sqlQuery = "UPDATE ev_chargepoints SET  address1 = :address1, address2 = :address2,
                postcode = :postcode, cost = :cost, lat = :lat, lng = :lng WHERE owner = :owner";
                $statement = $this->_dbHandle->prepare($sqlQuery);

                // Bind the parameters for the update query
                $statement->bindValue(':address1', $address1);
                $statement->bindValue(':address2', $address2);
                $statement->bindValue(':postcode', $postcode);
                $statement->bindValue(':cost', $cost);
                $statement->bindValue(':lat', $lat);
                $statement->bindValue(':lng', $lng);
                $statement->bindValue(':owner', $ownerID);

                // Execute the update query
                if ($statement->execute()) {
                    return true;
                } else {
                    return false;
                }
            } else {
                // Register a new charge point for this owner
                $sqlQuery = "INSERT INTO ev_chargepoints (owner, address1, address2, postcode, cost, lat, lng) 
                VALUES (:owner, :address1, :address2, :postcode, :cost, :lat, :lng)";
                $statement = $this->_dbHandle->prepare($sqlQuery);

                // Bind the parameters for the insert query
                $statement->bindValue(':owner', $ownerID);
                $statement->bindValue(':address1', $address1);
                $statement->bindValue(':address2', $address2);
                $statement->bindValue(':postcode', $postcode);
                $statement->bindValue(':cost', $cost);
                $statement->bindValue(':lat', $lat);
                $statement->bindValue(':lng', $lng);

                // Execute the insert query
                if ($statement->execute()) {
                    return true;
                } else {
                    return false;
                }
            }
        } catch (PDOException $e) {
            return "Database error: " . $e->getMessage();
        } catch (Exception $e) {
            return $e->getMessage();
        }
    }

    private function sanitizeInput($data)
    {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }

    private function validateAddress($address)
    {
        if (empty($address)) {
            throw new Exception("Address cannot be empty.");
        }

        if (strlen($address) > 100) {
            throw new Exception("Address cannot be longer than 100 characters.");
        }

        if (!preg_match("/^[a-zA-Z0-9\s,]+$/", $address)) {
            throw new Exception("Address can only contain letters, numbers, spaces, and commas.");
        }

        return true; // Return true if the address is valid.
    }


    private function validatePostcode($postcode)
    {
        if (empty($postcode)) {
            throw new Exception("Postcode cannot be empty.");
        }
        return true; // Return true if the postcode is valid.
    }

    private function validateCost($cost)
    {
        if (!is_numeric($cost) || $cost <= 0) {
            throw new Exception("Invalid cost value. Cost must be a numeric value greater than zero.");
        }
        return true; // Return true if the cost is valid.
    }

    private function validateLatitude($lat)
    { if (!is_numeric($lat) || $lat < -90 || $lat > 90) {
            throw new Exception("Invalid latitude value. Latitude must be a numeric value between -90 and 90.");
        }
        return true; // Return true if the latitude is valid.
    }
    private function validateLongitude($lng)
    {
        if (!is_numeric($lng) || $lng < -180 || $lng > 180) {
            throw new Exception("Invalid longitude value. Longitude must be a numeric value between -180 and 180.");
        }
        return true; // Return true if the longitude is valid.
    }
}
