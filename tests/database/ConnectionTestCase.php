<?php
use PHPUnit\Framework\TestCase;
use gabbro\database\Connection;
use gabbro\database\Statement;
use gabbro\database\Cursor;

abstract class ConnectionTestCase extends TestCase {

    /** @var Connection */
    protected Connection $conn;

    /** Must be implemented by concrete test to provide a connection instance */
    abstract protected function createConnection(): Connection;

    protected function setUp(): void {
        $this->conn = $this->createConnection();
    }

    public function testExecuteReturnsAffectedRows(): void {
        $rows = $this->conn->execute("CREATE TABLE test (id INTEGER PRIMARY KEY, name TEXT)");
        $this->assertSame(0, $rows);

        $rows = $this->conn->execute("INSERT INTO test (name) VALUES (%s)", "Alice");
        $this->assertSame(1, $rows);
    }

    public function testQueryReturnsCursor(): void {
        $this->conn->execute("CREATE TABLE test2 (id INTEGER PRIMARY KEY, name TEXT)");
        $this->conn->execute("INSERT INTO test2 (name) VALUES (%s)", "Bob");

        $cursor = $this->conn->enquire("SELECT * FROM test2 WHERE name = %s", "Bob");
        $this->assertInstanceOf(Cursor::class, $cursor);
        $this->assertTrue($cursor->moveToNext());
        $this->assertSame("Bob", $cursor->getValue("name")->asString());
    }

    public function testPrepareReturnsStatement(): void {
        $stmt = $this->conn->prepare("SELECT 1");
        $this->assertInstanceOf(Statement::class, $stmt);
    }
}
