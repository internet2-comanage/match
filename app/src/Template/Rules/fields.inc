<?php
/**
 * COmanage Match Rules Fields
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

use \App\Lib\Enum\ConfidenceModeEnum;
use \App\Lib\Enum\SearchTypeEnum;
?>
<script type="text/javascript">
  // JS specific to these fields
  
  function fields_update_gadgets() {
    // Hide or show gadgets according to current state
    
// XXX continue from here - build javascript arrays with listing of attributes
//     for each configuration of interest, then show/hide appropriately
    var mode = document.getElementById('confidence-mode').value;
    
    if(mode == '<?= ConfidenceModeEnum::Canonical ?>') {
      // Hide attributes that are not Search Exact or Search Substring
      //$("#referenceid-start").closest('li').show('fade');
    } else if(mode == '<?= ConfidenceModeEnum::Potential ?>') {
      // Hide attributes that are not Search Distance or Search Substring
      //$("#referenceid-start").closest('li').hide('fade');
    }
  }
  
  function js_local_onload() {
// XXX this doesn't run, probably because comanage.js doesn't load correctly?
    fields_update_gadgets();
  }
</script>
<?php
// This view does not support read-only
if($action == 'add' || $action == 'edit') {
  print $this->Field->control('name');
  print $this->Field->control('description', [], false);
  print $this->Field->control('confidence_mode', ['empty' => true]);
  print $this->Field->control('ordr');

// XXX only list attribute that make sense for canonical vs potential
//     eg if "Search Exact" is not ticked (and/or maybe subtring), attribute should not be available for 
//     canonical rules
// XXX we need $attributes passed directly from the controller (where matchgrid_id=cur_id)
  
  print "<li>" . __('match.fd.search_types') . "</li>\n";
  
  $i = 0;
  
  foreach($attributes as $a) {
    // Calculate the current value, since cake automagic doesn't seem to get it
    $id = null;
    $val = SearchTypeEnum::Skip;
    
    if(!empty($vv_obj->rule_attributes)) {
      // This will return an array even though we expect one value
      $curvals = \Cake\Utility\Hash::extract($vv_obj->rule_attributes, '{n}[attribute_id='.$a->id.']');
      
      if(!empty($curvals[0])) {
        $id = $curvals[0]->id;
        $val = $curvals[0]->search_type;
      }
    }
    
    if($id) {
      print $this->Form->hidden('rule_attributes.'.$i.'.id', ['value' => $id]);
    }
    print $this->Form->hidden('rule_attributes.'.$i.'.attribute_id', ['value' => $a->id]);
  // XXX don't allow Distance or Substring if Canonical (though substring could be ok for canonical?)
    print $this->Field->control('rule_attributes.'.$i.'.search_type', ['value' => $val], true, $a->name);
    $i++;
  }
}