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

use Cake\ORM\TableRegistry;

class Sequence extends ReferenceIdService {
  /**
   * Generate a Reference Identifier.
   *
   * @since  COmanage Match v1.0.0
   * @param  Matchgrid     $mgConfig Matchgrid Configuration
   * @param  ADOConnection $dbc      ADODB Database Connection Handle
   * @return string Reference Identifier
   * @throws RuntimeException
   */
  
  public function generate(\App\Model\Entity\Matchgrid $mgConfig, \ADOConnection $dbc) {
    $MatchgridSettings = TableRegistry::getTableLocator()->get('MatchgridSettings');
    
    // We'll use the matchgrid ID rather than name in the sequence name to avoid
    // issues if the matchgrid is renamed for some reason.
    
    $seq = "mg_seq_" . (string)$mgConfig->id;
    $prefix = $MatchgridSettings->getReferenceIdPrefix($mgConfig->id);
    
    $refId = $prefix . (string)$dbc->genId($seq, $MatchgridSettings->getReferenceIdStart($mgConfig->id));
    
    return $refId;
  }
}