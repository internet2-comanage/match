<?php
/**
 * COmanage Match Rule Attributes Fields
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

use \App\Lib\Enum\ConfidenceModeEnum;
use \App\Lib\Enum\SearchTypeEnum;

$fields = [];

// This view does not support read-only
if($action == 'add' || $action == 'edit') {
  $fields[] = ['fieldName' => 'attribute_id', 'options' => ['empty' => true]];
  $fields[] = [
    'fieldName' => 'crosscheck_attribute_id', 
    'options' => ['empty' => true], 
    'required' => false, 
    'labelText' => __('match.fd.RuleAttributes.crosscheck_attribute_id')
  ];
  $fields[] = ['fieldName' => 'search_type', 'options' => ['empty' => true]];
  $fields[] = ['fieldName' => 'required', 'required' => false];
  $fields[] = ['fieldName' => 'match_empty', 'required' => false];
}

// Top links
$topLinks = [];

// Subnavigation tabs
$subnav = [
  'name' => 'rule',
  'active' => 'attributes'
];

?>

<script nonce="<?= $vv_js_nonce ?>">
  // JS specific to these fields

  function fields_update_gadgets() {
    // Hide or show gadgets according to current state

    var req = document.getElementById('required').checked;

    if(req) {
      // If the RuleAttribute is Required, we can't Match Empty Values since the
      // attribute isn't permitted to be empty
      $("#match-empty").closest('li').hide();
    } else {
      $("#match-empty").closest('li').show();
    }
  }

  $(function() {
    fields_update_gadgets();

    $('#required').change(function() {
      fields_update_gadgets();
    });
  });
</script>
