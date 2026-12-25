<?php
require_once('UserDataSet.php');

class ChargePointData extends UserData{
    // class for individual charge point
    protected $_id, $_Address1, $_Address2, $_Postcode,$_Lat, $_Lng, $_Cost, $_Owner, $_location;
    public function __construct ($dbRow) {
        $this->_id = $dbRow['id'];
        $this->_Address1 = $dbRow['address1'];
        $this->_Address2 = $dbRow['address2'];
        $this->_Postcode = $dbRow['postcode'];
        $this->_Lat = $dbRow['lat'];
        $this->_Lng = $dbRow['lng'];
        $this->_Cost = $dbRow['cost'];
        $this->_Owner = $dbRow['owner'];

        $this->_location = $dbRow['address1'] . ", " . $dbRow['address2'] . ", " . $dbRow['postcode'];
    }
    public function getChargePointID(){
        return $this->_id;
    }
    public function getAddress1(){
        return $this->_Address1;
    }
    public function getAddress2(){
        return $this->_Address2;
    }
    public function getPostcode(){
        return $this->_Postcode;
    }
    public function getChargePointAddress() {
        return $this->_location;
    }
    public function getChargePointLatitude(){
        return $this->_Lat;
    }
    public function getChargePointLongitude(){
        return $this->_Lng;
    }

    public function getChargePointCost(){
        return $this->_Cost;
    }

    public function getChargePointOwner(){
        return $this->_Owner;
    }
    public function getChargePointOwnerDetails()
    {
        $userDataSet = new UserDataSet();
        $ownerData = $userDataSet->getUserByID($this->_Owner);
        return $ownerData;
    }



}