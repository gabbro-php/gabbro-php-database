<?php
use PHPUnit\Framework\TestCase;
use gabbro\database\Cursor;
use gabbro\database\Connection;

abstract class CursorTestCase extends TestCase {

    protected Connection $conn;

    abstract protected function createConnection(): Connection;

    protected function setUp(): void {
        $this->conn = $this->createConnection();
        $this->conn->execute("CREATE TABLE cursor_test (id INTEGER PRIMARY KEY, name TEXT)");
        $this->conn->execute("INSERT INTO cursor_test (name) VALUES (%s)", "Eve");
        $this->conn->execute("INSERT INTO cursor_test (name) VALUES (%s)", "Frank");
    }

    public function testMoveToAndGetColumn(): void {
        $cursor = $this->conn->enquire("SELECT * FROM cursor_test ORDER BY id");

        $this->assertTrue($cursor->moveTo(0));
        $this->assertSame("Eve", $cursor->getColumn("name"));

        $this->assertTrue($cursor->moveToNext());
        $this->assertSame("Frank", $cursor->getColumn("name"));
    }

    public function testIsEOL(): void {
        $cursor = $this->conn->enquire("SELECT * FROM cursor_test ORDER BY id");

        $cursor->moveTo(0);
        $this->assertFalse($cursor->isEOL());

        while ($cursor->moveToNext()) {}
        $this->assertTrue($cursor->isEOL());
    }

    public function testGetCount(): void {
        $cursor = $this->conn->enquire("SELECT * FROM cursor_test");
        $this->assertSame(2, $cursor->getCount());
    }
}
