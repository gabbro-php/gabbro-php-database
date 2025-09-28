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

use gabbro\feature\Closeable;
use gabbro\exception\SQLException;

/**
 * Defines a basic class for prepared statements.
 */
interface Statement extends Closeable {

    /**
     * Execute the statement.
     *
     * Resets the statement to it's original state and executes it. 
     * 
     * Data passed to this method will be automatically bound to the statement
     * before executing, if the SQL was formatted using supported placeholders. 
     *
     * @see Connection::prepare()
     *
     * @param mixed $data       Data to bind to the statement.
     *
     * @return int              Number of affected rows or -1 on error.
     *
     * @throws SQLException
     */
    function execute(mixed &...$data): int;

    /**
     * Execute the statement and return a Cursor.
     *
     * Resets the statement to it's original state and executes it. 
     * 
     * Data passed to this method will be automatically bound to the statement
     * before executing, if the SQL was formatted using supported placeholders. 
     *
     * @see Connection::prepare()
     *
     * @param mixed $data       Data to bind to the statement.
     *
     * @return Cursor           A Cursor pointing at the result of the query.
     *
     * @throws SQLException
     */
    function enquire(mixed &...$data): Cursor;
}
