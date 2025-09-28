<?php
use gabbro\database\Connection;
use gabbro\database\sqlite3\Connection as SQLiteConnection;

require_once __DIR__ . "/CursorTestCase.php";

class SQLite3CursorTest extends CursorTestCase {
    protected function createConnection(): Connection {
        return new SQLiteConnection(":memory:");
    }
}
