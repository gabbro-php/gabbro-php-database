<?php declare(strict_types=1);
/*
 * This file is part of the Gabbro Project: https://github.com/Gabbro-PHP
 *
 * Copyright (c) 2025 Daniel Bergløv, License: MIT
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy of this software
 * and associated documentation files (the "Software"), to deal in the Software without restriction,
 * including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense,
 * and/or sell copies of the Software, and to permit persons to whom the Software is furnished to do so,
 * subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO
 * THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT.
 * IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY,
 * WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR
 * THE USE OR OTHER DEALINGS IN THE SOFTWARE.
 */

namespace gabbro\database\sqlite3;

use gabbro\database\BaseConnection;
use gabbro\exception\SQLException;
use SQLite3;
use Throwable;

/**
 * Connection class for `SQLite` databases
 */
class Connection extends BaseConnection {

    /**
     * @ignore
     *
     * @var SQLite3|null
     */
    protected SQLite3|null $db;
    
    /**
     * @ignore
     *
     * @var bool
     */
    protected bool $queryCount = false;
    
    /**
     * @ignore
     *
     * @var bool
     */
    protected bool $autoCommit = true;
    
    /**
     * @ignore
     *
     * @var bool
     */
    protected bool $rollback = true;
    
    /**
     * Open/Create SQLite database file.
     *
     * @param string|null $file     Path to the SQLite database.
     *                              If the database does not exist it will be created.
     *                              If `NULL` is passed then a `:memory:` database will be used.
     *
     * @param bool $queryCount      SQLite does not return any information about the number of rows that
     *                              is provided when doing a query. Setting this to 'true' will enable a hack that
     *                              provides this information, but it comes at a cost. Each query will add an additional
     *                              counting query to extract that information.
     *
     * @return void
     */
    public function __construct(string|null $file = null, bool $queryCount = false) {
        if (empty($file)) {
            $file = ":memory:";
        }
        
        try {
            /*
             * Looks strange, considering that exceptions is turned on in the second line.
             * But, sqlite will always throw exception in the constructor, just not in much else.
             */
            $sqlite = new SQLite3($file, SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);
            $sqlite->enableExceptions(true);
            $sqlite->busytimeout(20000);

        } catch (Throwable $e) {
            throw new SQLException($e->getMessage(), $e->getCode(), $e);
        }

        $this->queryCount = $queryCount;
        $this->db = $sqlite;
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::getRawDatabase()}
     */
    public function getRawDatabase(): SQLite3 {
        if ($this->db === null) {
            throw new SQLException("Cannot get closed database resource");
        }
        
        return $this->db;
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::close()}
     */
    public function close(): void {
        if ($this->db !== null) {
            try {
                $this->db->close();

            } catch (Throwable $e) {
                throw new SQLException($e->getMessage(), $e->getCode(), $e);

            } finally {
                $this->db = null;
            }
        }
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::isClosed()}
     */
    public function isClosed(): bool {
        return $this->db === null;
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::isConnected()}
     */
    public function isConnected(): bool {
        return $this->db !== null;
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::getLastInsertId()}
     */
    public function getLastInsertId(): int {
        if ($this->db === null) {
            return 0;
        }
    
        return $this->db->lastInsertRowID();
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::driver()}
     */
    public function driver(): string {
        return "sqlite3";
    }

    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::platform()}
     */
    public function platform(): string {
        return "SQLite";
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::beginTransaction()}
     */
    public function beginTransaction(): bool {
        if ($this->db === null) {
            throw new SQLException("Cannot begin transaction on closed database");
        
        } else if ($this->autoCommit) {
            try {
                $this->autoCommit = !$this->db->exec("BEGIN IMMEDIATE");
                $this->rollback = true;

            } catch (Throwable $e) {
                throw new SQLException($e->getMessage(), $e->getCode(), $e);
            }
        }

        return !$this->autoCommit;
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::endTransaction()}
     */
    public function endTransaction(): bool {
        if ($this->db === null) {
            throw new SQLException("Cannot end transaction on closed database");
        
        } else if (!$this->autoCommit) {
            try {
                if ($this->rollback) {
                    $this->autoCommit = $this->db->exec("ROLLBACK");
                    
                } else {
                    $this->autoCommit = $this->db->exec("COMMIT");
                }

            } catch (Throwable $e) {
                throw new SQLException($e->getMessage(), $e->getCode(), $e);
            }
        }

        return $this->autoCommit;
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::setTransactionSuccessful()}
     */
    public function setTransactionSuccessful(bool $status = true): void {
        if ($this->db === null) {
            throw new SQLException("Cannot change transaction status on closed database");
            
        } else if ($this->autoCommit) {
            throw new SQLException("Cannot change transaction status in non-transactional state");
        
        } else {
            $this->rollback = !$status;
        }
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::isTransactionSuccessful()}
     */
    public function isTransactionSuccessful(): bool {
        return $this->db === null || $this->autoCommit || !$this->rollback;
    }
    
    /**
     * {@inheritdoc}
     *
     * This method overrides the base class for `string` escapes. 
     * It uses `sqlite3` specific escape features for things. 
     *
     * @override {@see BaseConnection::escape()}
     */
    public function escape(mixed $data): string {
        if ($this->db === null) {
            throw new SQLException("Cannot use escape feature on closed database");
        
        } else if (is_string($data)) {
            try {
                return "'".$this->db->escapeString($data)."'";

            } catch (Throwable $e) {
                throw new SQLException($e->getMessage(), $e->getCode(), $e);
            }
        }

        return parent::escape($data);
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::prepare()}
     */
    public function prepare(string $sql): Statement {
        if ($this->db === null) {
            throw new SQLException("Cannot prepare statements on closed database");
        }
    
        return new Statement($this, $sql, $this->queryCount);
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::enquire()}
     */
    public function enquire(string $sql, mixed ...$data): Cursor {
        if ($this->db === null) {
            throw new SQLException("Cannot query a closed database");
            
        } else if (count($data) > 0) {
            $sql = $this->embedSQLValues($sql, ...$data);
        }
        
        $numRows = -1;

        if ($this->queryCount && substr(ltrim($sql), 0, 6) == "select") {
            try {
                /*
                 * Work-around for SQLite's missing number of rows feature
                 */
                $result = $this->db->query("SELECT COUNT(*) FROM ($sql) as innerCount");
                
                if ($result !== false) {
                    if (($row = $result->fetcharray(SQLITE3_NUM)) !== false) {
                        $numRows = $row[0];
                    }
                    
                    $result->finalize();
                }

            } catch (Throwable $e) {}
        }
        
        $result = false;

        try {
            $result = $this->db->query($sql);

        } catch (Throwable $e) {
            throw new SQLException($e->getMessage(), $e->getCode(), $e);
        }
        
        /*
         * This is to combat Bug: #64531
         *
         * Whenever that result set is accessed, the statement
         * that produced it, will be executed a second time. NOT good on statements
         * that make changes to the database. Now, such statements should not be executed
         * from this method, but it might and it should not produce issues.
         *
         * Also, these types of statements should not produce result sets to begin with,
         * and that is the way IMDB works, so this is also a mater of consistency.
         */
        if ($result !== false && $result->numColumns() == 0) {
            $result->finalize();
            $result = null;
            
        } else if ($result === false) {
            throw new SQLException($this->db->lastErrorMsg(), $this->db->lastErrorCode());
        }

        return new Cursor($result, $numRows);
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see BaseConnection::execute()}
     */
    public function execute(string $sql, mixed ...$data): int {
        if ($this->db === null) {
            throw new SQLException("Cannot execute statements on closed database");
            
        } else if (count($data) > 0) {
            $sql = $this->embedSQLValues($sql, ...$data);
        }
        
        $res = false;

        try {
            $res = $this->db->exec($sql);

        } catch (Throwable $e) {
            throw new SQLException($e->getMessage(), $e->getCode(), $e);
        }
        
        if ($res === false) {
            throw new SQLException($this->db->lastErrorMsg(), $this->db->lastErrorCode());
        }

        return $this->db->changes();
    }
}

