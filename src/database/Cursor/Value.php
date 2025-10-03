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

namespace gabbro\database\Cursor;

use gabbro\exception\ValueTypeException;
use gabbro\io\Stream;
use gabbro\io\VariableStream;
use DateTimeImmutable;
use DateTimeInterface;
use Throwable;

/**
 * Wrapper for a single database column value.
 *
 * This class provides a unified interface for working with values
 * returned by a database cursor. It allows safe conversion to
 * native PHP types such as int, float, string, bool, DateTime,
 * or raw binary (BLOB), and throws a ValueTypeException when a
 * conversion is not possible.
 */
class Value {

    /**
     * Create a new Value wrapper.
     *
     * @param mixed $value  The raw column value as returned by the database driver.
     *
     * @return void
     */
    public function __construct(
        /**
         *
         */
        protected mixed $value = null
    ) {}

    /**
     * Check if the value is NULL.
     *
     * @return bool     True if the value is NULL, false otherwise.
     *                  An empty string is also considered NULL.
     */
    public function isNull(): bool {
        return $this->value === null 
                || (is_string($this->value) && empty($this->value));
    }
    
    /**
     * Get the value as an integer.
     *
     * - null - exception
     * - int - returned as-is
     * - float - truncated to int
     * - bool - 0 or 1
     * - numeric string - parsed to int
     *
     * @return ($allowNull is true ? int|null : int)
     *
     * @throws ValueTypeException if the value cannot be converted
     */
    public function asInt(bool $allowNull = false): int|null {
        if ($this->value === null) {
            if ($allowNull) {
                return null;
            }
            
            throw new ValueTypeException("Cannot cast NULL to int");

        } else if (is_int($this->value)) {
            return $this->value;

        } else if (is_float($this->value) || is_bool($this->value)) {
            return (int) $this->value;

        } else if (is_string($this->value) && is_numeric($this->value)) {
            return (int) $this->value;
        }

        throw new ValueTypeException(
            "Cannot convert value of type " . gettype($this->value) . " to int"
        );
    }
    
    /**
     * Get the value as a float.
     *
     * - null - exception
     * - float - returned as-is
     * - int/bool - cast to float
     * - numeric string - parsed to float
     *
     * @return ($allowNull is true ? float|null : float)
     *
     * @throws ValueTypeException if the value cannot be converted
     */
    public function asFloat(bool $allowNull = false): float|null {
        if ($this->value === null) {
            if ($allowNull) {
                return null;
            }
            
            throw new ValueTypeException("Cannot cast NULL to float");

        } else if (is_float($this->value)) {
            return $this->value;

        } else if (is_int($this->value) || is_bool($this->value)) {
            return (float) $this->value;

        } else if (is_string($this->value) && is_numeric($this->value)) {
            return (float) $this->value;
        }

        throw new ValueTypeException(
            "Cannot convert value of type " . gettype($this->value) . " to float"
        );
    }
    
    /**
     * Get the value as a boolean.
     *
     * - null - exception
     * - bool - returned as-is
     * - int/float - false if 0, true otherwise
     * - string - false if empty or "0", true otherwise
     *
     * @return ($allowNull is true ? bool|null : bool)
     *
     * @throws ValueTypeException if the value cannot be converted
     */
    public function asBoolean(bool $allowNull = false): bool|null {
        if ($this->value === null) {
            if ($allowNull) {
                return null;
            }
            
            throw new ValueTypeException("Cannot cast NULL to bool");

        } else if (is_bool($this->value)) {
            return $this->value;

        } else if (is_int($this->value) || is_float($this->value)) {
            return (bool) $this->value;

        } else if (is_string($this->value)) {
            return $this->value !== "" && $this->value !== "0";
        }

        throw new ValueTypeException(
            "Cannot convert value of type " . gettype($this->value) . " to bool"
        );
    }
    
    /**
     * Get the value as a string.
     *
     * Converts common scalar/database types to string.
     * - null - exception
     * - string - returned as-is
     * - int/float/bool - cast to string
     * - DateTimeInterface - formatted as RFC3339
     *
     * @return ($allowNull is true ? string|null : string)
     *
     * @throws ValueTypeException if the value cannot be converted
     */
    public function asString(bool $allowNull = false): string|null {
        if ($this->value === null) {
            if ($allowNull) {
                return null;
            }
            
            throw new ValueTypeException("Cannot cast NULL to string");

        } else if (is_string($this->value)) {
            return $this->value;

        } else if (is_int($this->value) || is_float($this->value) || is_bool($this->value)) {
            return (string) $this->value;

        } else if ($this->value instanceof DateTimeInterface) {
            return $this->value->format(DateTimeInterface::RFC3339);
        }

        throw new ValueTypeException(
            "Cannot convert value of type " . gettype($this->value) . " to string"
        );
    }
    
    /**
     * Get the value as a binary string (BLOB).
     *
     * - null - exception
     * - string - return a Stream
     *
     * The stream returned is just a variables stream working off of
     * a blob loaded into memory. This library has no support for large 
     * blobs that are streamed directly between the application and the database. 
     * If you need such a feature, then you are misusing the database anyways. 
     * The file system is already perfectly designed to deal with large data streams
     * and the database should be used only to store large blob record data.
     *
     * The blob feature in a database is useful for storing non-convertable data. 
     * Data that is not meant to be converted or interpreted in any way. It also
     * means that a database is not capable of properly indexing such data. The feature
     * should be limited to absolute necessity and the size of these blobs should be kept
     * at a minimum. 
     *
     * @return ($allowNull is true ? Stream|null : Stream)
     *
     * @throws ValueTypeException if the value cannot be converted
     */
    public function asBlob(bool $allowNull = false): Stream|null {
        if ($this->value === null) {
            if ($allowNull) {
                return null;
            }
            
            throw new ValueTypeException("Cannot cast NULL to BLOB");

        } else if (is_string($this->value)) {
            return new VariableStream($this->value);
        }
        
        throw new ValueTypeException(
            "Cannot convert value of type " . gettype($this->value) . " to BLOB"
        );
    }
    
    /**
     * Get the value as a DateTimeImmutable.
     *
     * Converts the underlying value into a DateTimeImmutable instance.
     *
     * Supported conversions:
     * - null - throws ValueTypeException
     * - DateTimeInterface - wrapped as DateTimeImmutable
     * - string - parsed using PHP's DateTime parser
     * - int - interpreted as a UNIX timestamp
     *
     * @return DateTimeImmutable The value as a DateTimeImmutable object.
     *
     * @throws ValueTypeException If the value is NULL, not convertible, or
     *                            the string/timestamp format is invalid.
     */
    public function asDateTime(): DateTimeImmutable {
        if ($this->value === null) {
            throw new ValueTypeException("Cannot cast NULL to DateTime");
        
        } else if ($this->value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($this->value);
        
        } else if (is_string($this->value)) {
            try {
                return new DateTimeImmutable($this->value);
                
            } catch (Throwable $e) {
                throw new ValueTypeException(
                    "Invalid datetime format: {$this->value}", 
                    previous: $e
                );
            }
            
        } else if (is_int($this->value)) {
            // interpret as UNIX timestamp
            try {
                return (new DateTimeImmutable())->setTimestamp($this->value);
                
            } catch (Throwable $e) {
                throw new ValueTypeException(
                    "Invalid UNIX timestamp: {$this->value}",
                    previous: $e
                );
            }
        }
        
        throw new ValueTypeException(
            "Cannot convert value of type " . gettype($this->value) . " to DateTime"
        );
    }
}

