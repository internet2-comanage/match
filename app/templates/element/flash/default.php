
<?php
/*
 * COmanage Match Default Flash Template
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

  // Reference examples from Cake 3
  $class = 'message';
  if (!empty($params['class'])) {
    $class .= ' ' . $params['class'];
  }
  if (!isset($params['escape']) || $params['escape'] !== false) {
    $message = h($message);
  }
?>
<?php /*
<div class="<?= h($class) ?>" onclick="this.classList.add('hidden');"><?= $message ?></div>
*/ ?>

<?php
  if(!empty($message)) {
    // Strip tags then escape quotes before handing Flash message to noty.js
    $filteredMessage = filter_var(filter_var($message,FILTER_SANITIZE_STRING,FILTER_FLAG_NO_ENCODE_QUOTES),FILTER_SANITIZE_ADD_SLASHES);
    // Replace all newlines with html breaks
    $filteredMessage = str_replace(array("\r", "\n"), '<br/>', $filteredMessage);
    print "<script>generateFlash('" . $filteredMessage . "', '" . $class . "');</script>";
  }
?>

