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
?>
<script type="text/javascript">
  // JS specific to these fields
  
  function fields_update_gadgets() {
    // Hide or show gadgets according to current state
    
    var req = document.getElementById('required').checked;
    
    if(req) {
      // If the RuleAttribute is Required, we can't Match Empty Values since the
      // attribute isn't permitted to be empty
      
      document.getElementById('match-empty').closest('li').hidden = true;
      // XXX we want .show('fade') but jquery apparently not set up?
      // or maybe not... instant update actually looks better
    } else {
      document.getElementById('match-empty').closest('li').hidden = false;
    }
  }
  
  function js_local_onload() {
    fields_update_gadgets();
  }
</script>
<?php  
// This view does not support read-only
if($action == 'add' || $action == 'edit') {
  print $this->Field->control('attribute_id', ['empty' => true]);
  print $this->Field->control('crosscheck_attribute_id', ['empty' => true], false, __('match.fd.RuleAttributes.crosscheck_attribute_id'));
  print $this->Field->control('search_type', ['empty' => true]);
  print $this->Field->control('required', ['onChange'=>'fields_update_gadgets();'], false);
  print $this->Field->control('match_empty', [], false);
}