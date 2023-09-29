<?php
/**
 * COmanage Match Meta Table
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

namespace App\Model\Table;

use Cake\ORM\Query;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class MetaTable extends Table {
  /**
   * Update the current "upgrade" version.
   *
   * @since  COmanage Match v1.2.0
   * @return string     Current "upgrade" version, per the database
   * @throws RuntimeException
   */
  public function getUpgradeVersion(): string {
    $meta = $this->get(1);

    return $meta->upgrade_version;
  }

  /**
   * Update the current "upgrade" version.
   *
   * @since  COmanage Match v1.0.0
   * @param  string $version New current version
   * @return bool            True on success
   * @throws RuntimeException
   */
  
  public function setUpgradeVersion(string $version): bool {
    $meta = $this->newEmptyEntity();
    $meta->id = 1;
    $meta->upgrade_version = $version;

    if(!$this->save($meta)) {
      throw new \RuntimeException(__('match.er.save', ['Meta']));
    }

    return true;
  }

  /**
   * Set validation rules.
   * 
   * @since  COmanage Match v1.0.0
   * @param  Validator $validator Validator
   * @return \Cake\Validation\Validator Validator
   */
  
  public function validationDefault(Validator $validator): Validator {
    $validator->add(
      'upgrade_version',
      'length',
      [ 'rule' => [ 'maxLength', 16 ],
        'message' => __('match.er.val.length', [16]) ]
    );
    $validator->notEmptyString('upgrade_version');
    
    return $validator; 
  }
}