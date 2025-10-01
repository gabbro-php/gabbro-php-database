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

use gabbro\database\Cursor as ICursor;
use gabbro\database\BaseCursor;
use gabbro\exception\SQLException;
use SQLite3Result;
use Throwable;

/**
 * Result cursor for `SQLite` databases
 */
class Cursor extends BaseCursor {

    /**
     * @ignore
     *
     * @var SQLite3Result|null
     */
    protected SQLite3Result|null $result;
    
    /**
     * @ignore
     *
     * @var int
     */
    protected int $offset = -1;
    
    /** 
     * @ignore 
     *
     * Cache for the current row.
     *
     * We must keep track of EOL as Sqlite will reset the pointer on the second
     * call to fetchArray(), which could cause issues. 
     * A reset should only happen with a call to `moveTo(0)`.
     *
     * @var mixed[]|false $cache
     **/
    protected array|false $cache = [];
    
    /**
     * @ignore
     *
     * @var int
     */
    protected int $numRows = 0;
    
    /**
     * Create a Cursor for an SQLite3 query.
     *
     * @param SQLite3Result|null $result        The actual `SQLite3` result.
     *
     * @param int $numRows                      Optional number of rows.
     *                                          If this is not supplied, then other means will be used to
     *                                          get the row count if requested.
     *
     * @return void
     */
    public function __construct(SQLite3Result|null $result, int $numRows = -1) {
        $this->result = $result;
        $this->numRows = $numRows;
        
        if (!is_object($result)) {
            $this->cache = false;
        }
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {$see ICursor::close()}
     */
    function close(): void {
        if ($this->result !== null) {
            try {
                $this->result->finalize();

            } catch (Throwable $e) {
                throw new SQLException($e->getMessage(), $e->getCode(), $e);

            } finally {
                $this->result = null;
            }
            
            $this->offset = -1;
            $this->cache = false;
            $this->numRows = 0;
        }
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {$see ICursor::isClosed()}
     */
    function isClosed(): bool {
        return $this->result === null;
    }
    
    /**
     * {@inheritdoc}
     *
     * Since SQLite does not support seek on it's pointer, this feature can be slow
     * depending on the setup. If negative values are used then it will need to know about
     * the number of rows. It will get this information from {@see Cursor::getCount()}. 
     * But even on positive positions it has to manually fetch it's way through the result, 
     * which can be slow on large results.
     *
     * A simple `moveTo(0)` will reset the pointer which is supported by SQLite and therefor
     * safe so use regardless of the result size.
     *
     * @override {$see ICursor::moveTo()}
     */
    function moveTo(int $pos): bool {
        if ($this->result !== null) {
            if ($pos < 0) {
                $numRows = $this->getCount();
                $pos = $numRows + $pos;

                if ($pos < 0) {
                    return false;
                }
            }
            
            if (!$this->internal_seek($pos)) {
                $this->internal_seek($this->offset);

            } else {
                $this->offset = $pos;
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {$see ICursor::moveToNext()}
     */
    function moveToNext(): bool {
        if ($this->result !== null && $this->cache !== false) {
            $this->offset++;
        
            if (($this->cache = $this->result->fetcharray(SQLITE3_BOTH)) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {$see ICursor::isEOL()}
     */
    function isEOL(): bool {
        return $this->result === null || $this->cache === false;
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {$see ICursor::getPosition()}
     */
    function getPosition(): int {
        return $this->isEOL() ? -1 : $this->offset;
    }
    
    /**
     * {@inheritdoc}
     *
     * If the `queryCount` option was not enabled on the query, then this method will 
     * fall back to manual counting the rows. The result will be cached so no further counting 
     * is required on multiple calls, but the initial call will be slow on large results. 
     *
     * If row counting is required then the best option is to enable `queryCount` in the {@see Connection}
     * for large queries and keep it disabled for small queries, as `queryCount` will make use of 
     * double queries to obtain this information.
     *
     * @override {$see ICursor::getCount()}
     */
    function getCount(): int {
        if ($this->numRows < 0 && $this->result !== null) {
            try {
                $this->result->reset();
                $this->numRows = 0;

                while($this->result->fetchArray() !== false) {
                    $this->numRows++;
                }

            } catch (Throwable $e) {
                throw new SQLException($e->getMessage(), $e->getCode(), $e);
            }

            $this->moveTo($this->offset);
        }
        
        return $this->numRows;
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {$see ICursor::getColumnCount()}
     */
    function getColumnCount(): int {
        if ($this->result !== null) {
            return $this->result->numColumns();
        }
        
        return 0;
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {$see ICursor::getColumn()}
     */
    function getColumn(int|string $column, mixed $default = null): mixed {
        if ($this->cache !== false) {
            return $this->cache[$column] ?? $default;
        }
        
        return $default;
    }
    
    /**
     * @ignore
     * 
     * Internal seek feature for SQLite3.
     *
     * The SQLite3 driver does not support a seek feature. 
     * The only available way to move the pointer is to reset it. 
     * We will make use of this feature to reset the pointer and then
     * fetch our way through the result until we reach the seek position.
     *
     * This is not the best option, but it is what we got available. 
     */
    private function internal_seek(int $pos): bool {
        if ($this->result === null) {
            return false;
        }
    
        try {
            $this->result->reset();
            $offset = -1;

            for (; $offset < $pos; $offset++) {
                if (($this->cache = $this->result->fetcharray(SQLITE3_BOTH)) == false) {
                    return false;
                }
            }

            return true;

        } catch (Throwable $e) {
            throw new SQLException($e->getMessage(), $e->getCode(), $e);
        }
    }
}

