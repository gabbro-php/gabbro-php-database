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

namespace gabbro\database;

use gabbro\database\Cursor\Value;
use gabbro\feature\Closeable;
use gabbro\exception\SQLException;

/**
 * Defines a basic cursor class.
 */
interface Cursor extends Closeable {

    /**
     * Execute a closure with this cursor, ensuring that the cursor is properly
     * released afterwards.
     *
     * @template T
     * @param callable(self):T $closure   Closure to execute with this cursor.
     * @return T                          The result of the closure.
     */
    function with(callable $closure): mixed;
    
    /**
     * Move the cursor to the first row, and if a row exists, invoke the closure
     * with this cursor. The closure is not invoked if the cursor is empty.
     *
     * **Important**
     * This is mostly meant when you only care about the first result. 
     * But if you for some reason want to iterate the cursor, make sure to
     * use a `do/while` loop and not a normal `while`, seen as the first call
     * to {@see Cursor::moveToNext()} has already been done.
     *
     * @template T
     * @param callable(self):T $closure   Closure to execute with this cursor,
     *                                    only if at least one row is available.
     *
     * @return T|null                     The result of the closure, or null if
     *                                    the cursor was empty.
     */
    function withFirst(callable $closure): mixed;

    /**
     * Moves the pointer to a requested position.
     *
     * Jump to a specific position in the result. 
     * A `0` will jump to the beginning while `-1` will jump to the end. 
     * You can use positives to move downwards and negatives to move upwards.
     *
     * @param int $pos      The new pointer position.
     *
     * @return bool         Returns 'false' if position is out of range.
     *
     * @throws SQLException
     */
    function moveTo(int $pos): bool;
    
    /**
     * Move the pointer to the next row.
     *
     * @return bool     Returns 'false' if position is out of range e.g. `EOL`.
     */
    function moveToNext(): bool;
    
    /**
     * Check to see if the Cursor is EOL.
     *
     * @return bool     Returns 'true' if position is at `EOL`.
     */
    function isEOL(): bool;
    
    /**
     * Get the current pointer position.
     *
     * @return int      Returns the current position or `-1` if `EOL`.
     */
    function getPosition(): int;
    
    /**
     * Get the row count from the query.
     *
     * @return int      Returns the number of available rows.
     */
    function getCount(): int;
    
    /**
     * Get the column count from the query.
     *
     * @return int      Returns the number of available columns.
     */
    function getColumnCount(): int;
    
    /**
     * Get a column value.
     *
     * Get the value from a specific column. 
     * This can either be the column position of the query 
     * or the name of the column.
     *
     * @template T
     * @param int|string $column   The position or name of the column.
     * @param mixed      $default  The default value to use when the column
     *                             contains `NULL`. If not provided, `NULL`
     *                             will be assumed.
     *
     * @return ($default is null ? T|null : T)  The value of the column.
     */
    function getColumn(int|string $column, mixed $default = null): mixed;
    
    
    /**
     * Get a column value as a Value wrapper.
     *
     * Retrieves the value from the specified column in the current row
     * and wraps it in a {@see Value} object. The column may be referenced
     * by its numeric position in the result set or by its column name.
     *
     * If the column value is `NULL`, the provided default will be used
     * instead. The default is wrapped into a Value object in the same way
     * as values retrieved from the database.
     *
     * @param int|string $column   The position or name of the column.
     * @param mixed      $default  The default value to use when the column
     *                             contains `NULL`. If not provided, `NULL`
     *                             will be assumed.
     *
     * @return Value  The wrapped column value.
     */
    function getValue(int|string $column, mixed $default = null): Value;
}
