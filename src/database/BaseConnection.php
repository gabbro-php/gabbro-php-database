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

use gabbro\feature\Stringable;
use gabbro\utils\Shift;
use gabbro\parser\Parser;
use DateTimeInterface;

/**
 * Base Connection class that drivers can extend from.
 */
abstract class BaseConnection implements Connection {

    /**
     * Characters that should be escaped when inserting inline into SQL.
     *
     * These are default values, however each database driver class 
     * should make use of the escape feature provided by the backed driver. 
     *
     * @var list<string>
     */
    const CHR_ESC = ['\\', "\0", "\n", "\r", "'", '"', "\x1a"];
    

    /**
     * Replacement values for escaped characters.
     *
     * These are used as replacement characters for {@see BaseConnection::CHR_ESC}.
     *
     * @see BaseConnection::escape()
     *
     * @var list<string>
     */
    const CHR_REP = ['\\\\', '\\0', '\\n', '\\r', "\\'", '\\"', '\\Z'];

    /**
     * {@inheritdoc}
     *
     * This provides only basic escaping. 
     * At the very least driver classes should extend this to escape 
     * `string` values and call `super` on remaining types. 
     *
     * @see BaseConnection::CHR_ESC
     * @see BaseConnection::CHR_REP
     *
     * @override {@see Connection::escape()}
     */
    public function escape(mixed $data): string {
        if (is_int($data) || is_float($data)) {
            return strval($data);

        } else if (is_bool($data)) {
            return $data ? "1" : "0";

        } else if (is_string($data)) {
            return "'".str_replace(static::CHR_ESC, static::CHR_REP, $data)."'";

        } else if ($data instanceof Stringable) {
            return $this->escape( strval($data) );

        } else {
            return "NULL";
        }
    }
    
    /**
     * Parse SQL placeholders into database parameters.
     *
     * Each placeholder is replaced by a standard database parameter marker (`?`),
     * while details about its type and target index are collected into the
     * `$params` array.
     *
     * Example:
     * ```php
     * $params = [];
     * $sql = $conn->parseSQLParam(
     *     "SELECT * FROM users WHERE id = %i AND role = %{string}",
     *     $params
     * );
     *
     * // $sql === "SELECT * FROM users WHERE id = ? AND role = ?"
     * // $params[0] = SqlParam("int", 0)
     * // $params[1] = SqlParam("string", 1)
     * ```
     *
     * @param string $sql
     *      The SQL string to parse.
     *
     * @param list<SqlParam> &$params
     *      Output list that will be populated with {@see SqlParam} objects
     *      describing each placeholder’s type and target index.
     *
     * @return string
     *      The SQL string with all placeholders replaced by `?`.
     */
    public function parseSQLParam(string $sql, array &$params): string {
        return Parser::formatCallback($sql, function(string $type, int $target, int $index) use (&$params): string {
            $type = match ($type) {
                's' => "string",
                'f' => "float",
                'd' => "double",
                'i' => "int",
                'l' => "long",
                't' => "datetime",
                'b' => "blob",
                        
                default => $type
            };
        
            $params[] = new SqlParam($type, $target);
            
            return "?";
        });
    }

    /**
     * Replace all placeholders in an SQL string.
     *
     * This method will replace all the placeholder with the values from the
     * `$values` arguments. While doing so, data will be converted into appropriate types and
     * `string` values will be escaped by the `escape()` method.
     *
     * __Placeholders__:
     *
     * | Chars | Type    |
     * | :---- | :------ |
     * | %s    | string  |
     * | %i    | integer |
     * | %f    | float   |
     * | %d    | numeric |

     * @param string $sql           The SQL string.
     * @param mixed $values         Data for the `$sql` placeholders.
     *
     * @return string               Parsed SQL string.
     */
    public function embedSQLValues(string $sql, mixed &...$values): string {
        return Parser::formatCallback($sql, function(string $type, int $target, int $index) use (&$values): string {
            $value = $values[$target];
            $value = match ($type) {
                's', "string"   => Shift::toString($value),
                'f', "float"    => Shift::toFloat($value),
                'd', "double"   => Shift::toFloat($value),
                'i', "int"      => Shift::toInteger($value),
                'l', "long"     => Shift::toInteger($value),

                't', "datetime" => is_string($value)
                        ? Shift::toString($value) : Shift::toNumber($value),
                        
                default => null
            };
            
            return $this->escape($value);
        });
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {@see Connection::transaction()}
     */
    public function transaction(callable $block): mixed {
        $this->beginTransaction();
        
        try {
            $result = $block($this);
            $this->setTransactionSuccessful();
            
            return $result;
        
        } finally {
            $this->endTransaction();
        }
    }
}
