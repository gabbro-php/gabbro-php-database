<?php
use gabbro\database\Connection;
use gabbro\database\sqlite3\Connection as SQLiteConnection;

require_once __DIR__ . "/ConnectionTestCase.php";

class SQLite3IntegrationTest extends ConnectionTestCase {
    protected function createConnection(): Connection {
        return new SQLiteConnection(":memory:");
    }
}

