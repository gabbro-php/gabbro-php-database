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

use gabbro\exception\ValueTypeException;
use gabbro\exception\SQLException;
use gabbro\database\Statement as IStatement;
use gabbro\database\SqlParam;
use SQLite3Stmt;
use Throwable;
use Exception;
use DateTimeInterface;
use DateTimeImmutable;


/**
 * Prepared Statement class for `SQLite` databases
 */
class Statement implements IStatement {

    /**
     * @ignore
     *
     * @var Connection|null
     */
    protected Connection|null $conn = null;

    /**
     * @ignore
     *
     * @var SQLite3Stmt|null
     */
    protected SQLite3Stmt|null $stmt = null;
    
    /**
     * @ignore
     *
     * @var SQLite3Stmt|null
     */
    protected SQLite3Stmt|null $stmt_count = null;
    
    /**
     * @ignore
     *
     * @var Cursor|null
     */
    protected Cursor|null $cursor = null;
    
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
    protected bool $reset = false;
    
    /** 
     * @ignore
     * 
     * @var array<int,SqlParam>
     */
    protected array $boundVals = [];
    
    /** 
     * @ignore
     * 
     * @var array<string,int>
     */
    protected array $types = [
        "datetime" => SQLITE3_INTEGER,
        "int" => SQLITE3_INTEGER,
        "long" => SQLITE3_INTEGER,
        "float" => SQLITE3_FLOAT,
        "double" => SQLITE3_FLOAT,
        "string" => SQLITE3_TEXT,
        "blob" => SQLITE3_BLOB
    ];

    /**
     * Creates a new prepared statement.
     *
     * @param Connection $conn      An `SQLite3` connection instance.
     * @param string $sql           SQL to use on each statement execution.

     * @param bool $queryCount      SQLite does not return any information about the number of rows that
     *                              is provided when doing a query. Setting this to 'true' will enable a hack that
     *                              provides this information, but it comes at a cost. Each query will add an additional
     *                              counting query to extract that information.
     *
     * @return void
     */
    public function __construct(Connection $conn, string $sql, bool $queryCount = false) {
        $db = $conn->getRawDatabase();
        $params = [];
        $sql = $conn->parseSQLParam($sql, $params);
        
        try {
            $stmt = $db->prepare($sql);
            
            if ($stmt === false) {
                throw new SQLException("Failed to prepare SQL Statement");
            }
            
            foreach ($params as $pos => $param) {
                $i = $param->index;
                
                if (isset($this->boundVals[$i])) {
                    $param = $this->boundVals[$i];
                
                } else {
                    $this->boundVals[$i] = $param;
                }
                
                $stmt->bindParam(
                    $pos+1,
                    $param->value,
                    $this->types[ $param->type ] ?? SQLITE3_NULL
                );
            }

            $this->stmt = $stmt;
            $this->conn = $conn;

        } catch (Throwable $e) {
            throw new SQLException($e->getMessage(), $e->getCode(), $e);
        }

        if ($queryCount && substr(ltrim($sql), 0, 6) == "select") {
            /*
             * Try creating the row count work-around stmt.
             * However, do not crash if it fails, we do have other methods to use.
             */
            try {
                $stmt_count = $db->prepare("SELECT COUNT(*) FROM ($sql) as innerCount");

                if ($stmt_count !== false) {
                    foreach ($params as $pos => $param) {
                        $param = $this->boundVals[$param->index];

                        $stmt_count->bindParam(
                            $pos+1,
                            $param->value,
                            $this->types[ $param->type ] ?? SQLITE3_NULL
                        );
                    }

                    $this->stmt_count = $stmt_count;
                }

            } catch (Throwable $e) {}
        }
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see IStatement::close()}
     */
    function close(): void {
        if ($this->stmt !== null) {
            if ($this->cursor !== null) {
                $this->cursor->close();
                $this->cursor = null;
            }
            
            if ($this->stmt_count !== null) {
                $this->stmt_count->close();
                $this->stmt_count = null;
            }
        
            $this->stmt->close();
            $this->stmt = null;
            $this->conn = null;
            $this->boundVals = [];
        }
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see IStatement::isClosed()}
     */
    function isClosed(): bool {
        return $this->stmt === null;
    }
    
    /**
     * @ignore
     *
     * Helper to bind values for the next prepared statement. 
     *
     * @param mixed &...$data
     */
    protected function bindValues(mixed &...$data): void {
        foreach ($data as $pos => &$value) {
            $param = $this->boundVals[$pos];
            
            // We need to handle DateTime as this is set to INTEGER in the prepared statement.
            if ($param->type == "datetime" && !is_int($value)) {
                try {
                    if ($value instanceof DateTimeInterface) {
                        $dt = $value;
                    
                    } else if (is_float($value)) {
                        $dt = DateTimeImmutable::createFromFormat("U.u", sprintf("%.6F", $value));
                        
                        if ($dt === false) {
                            throw new Exception("Invalid format");
                        }
                    
                    } else if (is_string($value)) {
                        $dt = new DateTimeImmutable($value);
                    
                    } else {
                        throw new Exception("Invalid format");
                    }
                    
                    $dt = $dt->getTimestamp();
                    $param->value = &$dt;
                    
                } catch (Throwable $e) {
                    throw new ValueTypeException(
                        "Invalid datetime format", 
                        previous: $e
                    );
                }
                
            } else {
                $param->value = &$value;
            }
        }
        
        var_dump($this->boundVals);
    }
    
    /**
     * {@inheritdoc}
     *
     * The {@see Cursor} returned by this method is bound to this instance. 
     * It will be automatically closed when running the statement again or
     * when closing this statement. 
     *
     * @override {@see IStatement::enquire()}
     */
    public function enquire(mixed &...$data): Cursor {
        if ($this->stmt === null) {
            throw new SQLException("Cannot query a closed statement");
            
        } else {
            $this->bindValues(...$data);
        }

        $numRows = -1;
        
        if ($this->stmt_count !== null) {
            try {
                if ($this->stmt_count->reset()) {
                    $result = $this->stmt_count->execute();
                    
                    if ($result !== false) {
                        if (($row = $result->fetcharray(SQLITE3_NUM)) !== false) {
                            $numRows = $row[0];
                        }
                        
                        $result->finalize();
                        $result = null;
                    }
                }

            } catch (Throwable $e) {}
        }
        
        if ($this->cursor !== null) {
            $this->cursor->close();
            $this->cursor = null;
            
            if ($this->reset && !$this->stmt->reset()) {
                throw new SQLException("Failed to reset the prepared statement");
            }
        }
        
        $result = false;
        
        try {        
            $result = $this->stmt->execute();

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
        if ($result !== false) {
            if ($result->numColumns() == 0) {
                $result->finalize();
                $result = null;
            }
            
        } else {
            /** @phpstan-ignore-next-line */
            $db = $this->conn->getRawDatabase();
            // Should not be required, if the connection is setup to throw exceptions.
            throw new SQLException($db->lastErrorMsg(), $db->lastErrorCode());
        }
        
        $this->reset = true;
        $this->cursor = new Cursor($result, $numRows);
        
        return $this->cursor;
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see IStatement::execute()}
     */
    public function execute(mixed &...$data): int {
        if ($this->stmt === null) {
            throw new SQLException("Cannot execute a closed statement");
            
        } else {
            $this->bindValues(...$data);
        }
        
        if ($this->reset && !$this->stmt->reset()) {
            throw new SQLException("Failed to reset the prepared statement");
        }
        
        $result = false;

        try {        
            $result = $this->stmt->execute();
            $this->reset = true;

        } catch (Throwable $e) {
            throw new SQLException($e->getMessage(), $e->getCode(), $e);
        }
        
        /** @phpstan-ignore-next-line */
        $db = $this->conn->getRawDatabase();
        $numRows = $db->changes();
        
        /*
         * Not needed, close it and remove the reference
         */
        if ($result !== false) {
            $result->finalize();
            $result = null;
            
        } else {
            // Should not be required, if the connection is setup to throw exceptions.
            throw new SQLException($db->lastErrorMsg(), $db->lastErrorCode());
        }
        
        return $numRows;
    }
}

