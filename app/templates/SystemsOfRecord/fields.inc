<?php
/**
 * COmanage Match Systems of Record Fields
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

use \App\Lib\Enum\ResolutionModeEnum;
use \App\Lib\Enum\TrustModeEnum;
?>
<script nonce="<?= $vv_js_nonce ?>">
  // JS specific to these fields

  function fields_update_gadgets() {
    // Hide or show gadgets according to current state

    var method = document.getElementById('resolution-mode').value;

    if(method == '<?= ResolutionModeEnum::External ?>') {
      $("#notification-email").closest('li').show();
    } else {
      $("#notification-email").closest('li').hide();
    }
  }

  $(function() {
    fields_update_gadgets();

    $('#resolution-mode').change(function() {
      fields_update_gadgets();
    });
  });
</script>
<?php
// This view does not support read-only
if($action == 'add' || $action == 'edit') {
  print $this->Field->control('label');
  
  print $this->Field->control('trust_mode',
                              ['empty' => true,
                               'default' => TrustModeEnum::Standard ]);

  print $this->Field->control('resolution_mode',
                              ['empty' => true]);

  print $this->Field->control('notification_email', [], false);
}
