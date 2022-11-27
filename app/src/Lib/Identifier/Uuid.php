<?php
/**
 * COmanage Match Reference ID Service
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
 * @link          http://www.internet2.edu/comanage COmanage Project
 * @package       match
 * @since         COmanage Match v1.0.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 */

declare(strict_types = 1);

namespace App\Lib\Identifier;

use Doctrine\DBAL\Connection as DBALConnection;

class Uuid extends ReferenceIdService {
  /**
   * Generate a Reference Identifier.
   *
   * @since  COmanage Match v1.0.0
   * @param  Matchgrid      $mgConfig Matchgrid Configuration
   * @param  DBALConnection $dbc      DBAL Database Connection Handle
   * @return string Reference Identifier
   * @throws RuntimeException
   */
  
  public function generate(\App\Model\Entity\Matchgrid $mgConfig, DBALConnection $dbc) {
    // GUID generation based on https://stackoverflow.com/questions/2040240/php-function-to-generate-v4-uuid
    
    // could use openssl_random_pseudo_bytes(16)
    // random_bytes Requires PHP 7
    $data = random_bytes(16);
    
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // set version to 0100
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // set bits 6-7 to 10
    
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
  }
}