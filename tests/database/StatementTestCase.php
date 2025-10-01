<?php
use PHPUnit\Framework\TestCase;
use gabbro\database\Statement;
use gabbro\database\Cursor;
use gabbro\database\Connection;

abstract class StatementTestCase extends TestCase {

    protected Connection $conn;
    protected Statement $stmt;

    abstract protected function createConnection(): Connection;

    protected function setUp(): void {
        $this->conn = $this->createConnection();
        $this->conn->execute("CREATE TABLE stmt_test (id INTEGER PRIMARY KEY, name TEXT)");
        $this->stmt = $this->conn->prepare("INSERT INTO stmt_test (name) VALUES (%s)");
    }

    public function testExecuteReturnsAffectedRows(): void {
        $name = "Charlie";
        $rows = $this->stmt->execute($name);
        $this->assertSame(1, $rows);
    }

    public function testQueryReturnsCursor(): void {
        $name = "Dave";
        $this->stmt->execute($name);
        $select = $this->conn->prepare("SELECT * FROM stmt_test WHERE name = %s");
        $cursor = $select->enquire($name);
        
        $this->assertInstanceOf(Cursor::class, $cursor);
        $this->assertTrue($cursor->moveToNext());
        $this->assertSame($name, $cursor->getValue("name")->asString());
    }
}
