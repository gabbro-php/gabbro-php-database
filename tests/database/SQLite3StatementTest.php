<?php
use gabbro\database\Connection;
use gabbro\database\sqlite3\Connection as SQLiteConnection;

require_once __DIR__ . "/StatementTestCase.php";

class SQLite3StatementTest extends StatementTestCase {
    protected function createConnection(): Connection {
        return new SQLiteConnection(":memory:");
    }
}

