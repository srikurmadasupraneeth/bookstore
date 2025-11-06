<?php
require_once __DIR__ . '/../util/DatabaseUtil.php';

abstract class BaseDataProvider {
    protected $db; 

    public function __construct() {
        $this->db = DatabaseUtil::getConnection();
    }
}