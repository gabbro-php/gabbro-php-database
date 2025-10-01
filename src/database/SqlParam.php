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

/**
 * Used to store SQL Param information.
 *
 * This is used when parsing SQL placeholders to store
 * the param data type, it's position and bound value.
 *
 * @see BaseConnection::parseSQLParamCallback()
 * @see BaseConnection::parseSQLParam()
 */
class SqlParam {
    
    /**
     * The datatype of this param.
     * 
     * The datatype is defined by the placeholder e.g. `%s` for `string` or `%d` for `float`.
     *
     * @var string $type
     */
    public string $type;
    
    /**
     * The data position for this param.
     *
     * This is not the position where the param is placed in the SQL. 
     * This is the position of the data that should be bound to this param. 
     * The position is defined in the order they apear in SQL e.g. `%s`, 
     * unless overwritten using a positional param e.g. `%2s`.
     *
     * @var int $index
     */
    public int $index;
    
    /**
     * The bound value of this param.
     *
     * @var mixed|null $value
     */
    public mixed $value = null;
    
    /**
     * Create a new SqlParam instance.
     *
     * @param string $type      Datatype of this param e.g. `s`, `d` etc.
     * @param int $index        The data position for this param.
     *
     * @return void
     */
    public function __construct(string $type, int $index) {
        $this->type = $type;
        $this->index = $index;
    }
}

