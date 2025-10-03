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
 * 
 */
interface Connection extends Closeable {

    /** 
     * Return the raw backed database resource.
     *
     * @return object|resource
     */
    function getRawDatabase();

    /**
     * Begin a transaction.
     *
     * Disable auto commit on the backed database resource to allow
     * any changes to be rolled back in case of errors. 
     *
     * Use `setTransactionSuccessful()` and `endTransaction()`
     * to commit the changes when ready.
     *
     * @return bool                     Returns true if transaction was successfully started.
     * @throws SQLException
     */
    function beginTransaction(): bool;

    /**
     * Set the transaction status.
     *
     * This defines how `endTransaction()` will perform when invoked. 
     * If this is set to `TRUE` then `endTransaction()` will commit all of the changes 
     * to the database. If set to `FALSE` it will roll back the changes and nothing 
     * will be committed. 
     *
     * @param bool $status
     * @return void
     */
    function setTransactionSuccessful(bool $status = true): void;
    
    /**
     * Get the current transaction status.
     *
     * @return bool
     */
    function isTransactionSuccessful(): bool;

    /**
     * End the current transaction.
     *
     * This will either commit or roll back any changes made during the transaction period. 
     * Which action is taken depends on the status set via `setTransactionSuccessful()`. 
     * If a transaction status was never set, the default is to roll back everything.
     *
     * @return bool
     * @throws SQLException
     */
    function endTransaction(): bool;
    
    /**
     * Do a full transaction using a closure.
     * This will handle start, commit and rollback automatically. 
     *
     * @template T
     * @param callable(Connection):T $block         A closure to perform the transaction.
     *
     * @return T                                    Returns whatever the `callable` returned.
     * @throws SQLException
     */
    function transaction(callable $block): mixed;

    /**
     * Escape user input.
     *
     * This method converts data types to their appropriate string representations.
     * It also excludes types that does not go directly into SQL Queries.
     *
     * | Type       | Description                                       |
     * | :--------- | :------------------------------------------------ |
     * | int|float  | Converted to string representation of their value |
     * | boolean    | Converted into 1 or 0 for true and false          |
     * | string     | Properly escaped and wrapped around single quotes |
     * | NULL       | Converted to string representation of NULL        |
     * | .          | Everything else is set to escaped string or NULL  |
     *
     * @param mixed $data       The value to escape.
     *
     * @return string           A safe escaped string.
     */
    function escape(mixed $data): string;

    /**
     * Get the name of this driver.
     *
     * This should be the name of the backed database driver 
     * like `mysql`, `mysqli` etc.
     *
     * @return string       The name of the database driver.
     */
    function driver(): string;

    /**
     * Get the name of the platform.
     *
     * This is the name of the database platform like `MySQL` or `SQLite`.
     *
     * @return string       The name of the platform.
     */
    function platform(): string;

    /**
     * Check to see if the database connection is open.
     *
     * This is just an inverse alias of `isClosed()` from 
     * the inherited `Closeable`.
     *
     * @return bool         True if the connection is alive, false otherwise.
     */
    function isConnected(): bool;
    
    /**
     * Get the id of the last inserted row.
     *
     * This method will return the id that was most recently inserted
     * from this connection instance. If two or more connections
     * are used, they will not affect each other.
     *
     * It requires that the table being inserted into, 
     * has an `INTEGER PRIMARY KEY` column.
     *
     * @return int<0,max>
     */
    function getLastInsertId(): int;

    /**
     * Prepares and returns a statement.
     *
     * You can use the following placeholder tags in the SQL. 
     * These will be converted into appropriate tags for the current database 
     * and used to bind values to the statement.
     *
     * __Placeholders__:
     *
     * | Chars            | Type                                    |
     * | :--------------- | :-------------------------------------- |
     * | %s, %{string}    | string                                  |
     * | %i, %{int}       | integer                                 |
     * | %l, %{long}      | long                                    |
     * | %f, %{float}     | float                                   |
     * | %d, %{double}    | double                                  |
     * | %t, %{datetime}  | Date time object, string or a timestamp |
     * | %b, %{blob}      | blob                                    |
     *
     * @param string $sql       SQL that this statement will execute.
     *
     * @return Statement        Returns the prepared statement
     *
     * @throws SQLException
     */
    function prepare(string $sql): Statement;

    /**
     * Execute a single statement on the database
     *
     * This will execute a single statement like `UPDATE`, `INSERT` etc. 
     * It will then return the number of rows that was affected by this statement. 
     *
     * Like prepared statements you can add placeholders to the SQL.
     *
     * __Placeholders__:
     *
     * | Chars            | Type                                    |
     * | :--------------- | :-------------------------------------- |
     * | %s, %{string}    | string                                  |
     * | %i, %{int}       | integer                                 |
     * | %l, %{long}      | long                                    |
     * | %f, %{float}     | float                                   |
     * | %d, %{double}    | double                                  |
     * | %t, %{datetime}  | Date time object, string or a timestamp |
     *
     * @param string $sql           The SQL string to execute.
     * @param mixed $data           Data for the placeholders.
     *
     * @return int                  Number of affected rows or -1 on error.
     *
     * @throws SQLException
     */
    function execute(string $sql, mixed ...$data): int;

    /**
     * Execute a query on the database.
     *
     * This will make a query to the database and return a result set with the
     * extracted information.
     *
     * Like prepared statements you can add placeholders to the SQL.
     *
     * __Placeholders__:
     *
     * | Chars            | Type                                    |
     * | :--------------- | :-------------------------------------- |
     * | %s, %{string}    | string                                  |
     * | %i, %{int}       | integer                                 |
     * | %l, %{long}      | long                                    |
     * | %f, %{float}     | float                                   |
     * | %d, %{double}    | double                                  |
     * | %t, %{datetime}  | Date time object, string or a timestamp |
     *
     * @param string $sql           The SQL string to execute.
     * @param mixed $data           Data for the placeholders.
     *
     * @return Cursor               A Cursor pointing at the returned data
     *
     * @throws SQLException
     */
    function enquire(string $sql, mixed ...$data): Cursor;
}
