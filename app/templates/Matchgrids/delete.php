<?php
/**
 * COmanage Matchgrid Delete Page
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
 * @since         COmanage Match v1.1.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 */

declare(strict_types = 1);

?>
<div class="pageTitleContainer">
  <div class="pageTitle">
    <h1><?= $vv_title; ?></h1>
  </div>
</div>

<div class="co-info-topbox">
  <em class="material-icons">info</em>     
  <?= __('match.in.delete.matchgrid.info'); ?>
</div>
 
<?= $this->Form->create() //$vv_delete_matchgrid_form); ?>

<fieldset class="content-fieldset">
  <legend><?= __('match.in.delete.matchgrid.prompt', [$vv_matchgrid]); ?></legend>
  <?php  
    $this->Form->setTemplates([
      'radioWrapper' => '<div class="form-check">{{input}}{{label}}</div>',
      'nestingLabel' => '<label class="form-check-label" {{attrs}}>{{text}}</label>'
    ]);
    print $this->Form->radio('remove',
      [
        [
          'value' => 'leave', 
          'text' => __('match.op.delete.matchgrid.leave', [$vv_matchgrid]),
          'class' => 'form-check-input',
          'checked' => 'checked'
        ],
        [
          'value' => 'remove', 
          'text' => __('match.op.delete.matchgrid.remove', [$vv_matchgrid]), 
          'class' => 'form-check-input'
        ]
      ]);
  ?>
</fieldset>

<?= $this->Form->submit(__('match.op.confirm')) ?>
<?= $this->Form->end() ?>
