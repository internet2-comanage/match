<?php
/**
 * COmanage Match Array Utility Functions 
 *
 * Portions licensed to the University Corporation for Advanced Internet
 * Development, Inc. ("UCAID") under one or more contributor license agreements.
 * See the NOTICE file distributed with this work for additional information
 * regarding copyright ownership.
 *
 * UCAID licenses this file to you under the Apache License, Version 2.0
 * (the "License"); you may not use this file except in compliance with the
 * License. You may obtain a copy of the License at:
 *
 * http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 *
 * @link          https://www.internet2.edu/comanage COmanage Project
 * @package       match
 * @since         COmanage Match v1.0.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 */

declare(strict_types = 1);

namespace App\Lib\Util;

class ArrayUtil {
  /**
   * Case-insensitive array_unique function
   *
   * @since  COmanage Match v1.0.0
   * @param  array     $array one-dimensional array
   * @return array     array with values converted to lower-case
   */
  public static function array_iunique($array) {
    $lowercaseArray = array_map(array(__CLASS__, 'mixedtolower'), $array);
    return array_intersect_key($array, array_unique($lowercaseArray));
  }
  
  /**
   * General purpose 'tolower' function that accepts all inputs 
   * and converts strings to lower case.
   *
   * @since  COmanage Match v1.0.0
   * @param  mixed     $val a value
   * @return mixed     value converted to lower-case if string or value untouched if not string
   */
  public static function mixedtolower($val) {
    if(is_string($val)) {
      return strtolower($val);
    }
    return $val;
  }
}  