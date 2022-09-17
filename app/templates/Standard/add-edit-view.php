<?php
/**
 * COmanage Match Generic View Template For Add/Edit/View Actions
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

use \Cake\Utility\Inflector;

$action = $this->request->getParam('action');
// $this->name = Models
$modelsName = $this->name;
?>
<div class="titleNavContainer">
  <div class="pageTitle">
    <h1><?= $vv_title; ?></h1>
  </div>
</div>

<?php
// XXX this doesn't work yet because we don't include fields.inc until later
//     either create a second file to include earlier, or use a function to emit
//     the fields (which would be more consistent with how Views render...)
?>
<?php if(!empty($banners)): ?>
  <?php foreach($banners as $b): ?>
    <div class="co-info-topbox">
      <em class="material-icons">info</em>
      <?php print $b; ?>
    </div>
  <?php endforeach; // $banners ?>
<?php endif; // $banners ?>


<?php    
// By default, the form will POST to the current controller
print $this->Form->create($vv_obj);

$linkId = null;

if(!empty($vv_primary_link)) {
  if(!empty($this->request->getQuery($vv_primary_link))) {
    $linkId = $this->request->getQuery($vv_primary_link);
  } elseif(!empty($this->request->getData($vv_primary_link))) {
    $linkId = $this->request->getData($vv_primary_link);
  } elseif(!empty($vv_obj->$vv_primary_link)) {
    $linkId = $vv_obj->$vv_primary_link;
  }
}

print $this->Field->startControlSet($vv_obj, $this->name, $action, ($action == 'add' || $action == 'edit'));

include(TEMPLATES . $modelsName . DS . "fields.inc");

if(!empty($hidden)) {
  // Inject any hidden variables set by the include file
  foreach($hidden as $attr => $v) {
    print $this->Form->hidden($attr, ['value' => $v]);
  }
}

if($action == 'add' || $action == 'edit') {
  if(!empty($linkId)) {
    // Hidden values used to link to parent objects (eg: matchgrid_id)
    print $this->Form->hidden($vv_primary_link, ['value' => $linkId]);
  }
  
  print $this->Field->submit(__('match.op.save'));
}

print $this->Form->end();
print $this->Field->endControlSet();
