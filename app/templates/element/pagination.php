<?php
/**
 * COmanage Common Pagination Element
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
 * @package       common
 * @since         COmanage Common v1.0.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 */

/**
 * THIS FILE IS MASTERED IN THE COMMON REPOSITORY.
 */

  // Which product are we?
  $product = __('product.code');
  $paginationClass = "without-pagination-elements";
  if($this->Paginator->hasPage(2)) {
    $paginationClass = "with-pagination-elements";
  }
?>

<div id="pagination" class="<?php print $paginationClass; ?>">
  <span class="paginationCounter">
    <?= $this->Paginator->counter('pages', ['format' => __($product.'.in.pagination.format')]) ?>
  </span>
  <?php if($this->Paginator->hasPage(2)): ?>
    <!-- show the pagination elements if there is more than 1 page -->
    <ul class="paginationLinks">
      <?php if($this->Paginator->counter('{{page}}') != '1'): ?>
        <?= $this->Paginator->first(__($product.'.op.first')) ?>
        <?= $this->Paginator->prev(__($product.'.op.previous')) ?>
      <?php endif; ?>
      <?= $this->Paginator->numbers(); ?>
      <?php if($this->Paginator->hasNext()): ?>
        <?= $this->Paginator->next(__($product.'.op.next')) ?>
        <?= $this->Paginator->last(__($product.'.op.last')) ?>
      <?php endif; ?>
    </ul>

    <form id="goto-page"
          class="pagination-form"
          method="get">
      <label for="pageNum"><?= __($product.'.op.page.goto') ?></label>
      <input type="text" size="3" name="pageNum" id="pageNum"/>
      <input type="submit" value="<?= __($product.'.op.go') ?>"/>
    </form>

    <script nonce="<?= $vv_js_nonce ?>">
      $('#goto-page').submit(function() {
        gotoPage(this.pageNum.value,
          <?= $this->Paginator->counter('{{pages}}') ?>,
          '<?= __('match.er.pagenum.nan') ?>',
          '<?= __('match.er.pagenum.exceeded', [$this->Paginator->counter('{{pages}}')]) ?>',
          '<?= $this->Paginator->generateUrl() ?>');
        return false;
      });
    </script>
  <?php endif; ?>

  <?php if($this->Paginator->counter('{{count}}') > 25): ?>
    <?php 
      // Provide a form for setting the page limit.
      // Default is 25 records, current maximum is 100.
      // For now we will simply hard-code the options from 25 - 100.
      
      print $this->Form->create(null, [ 'type' => 'get', 'class' => 'pagination-form' ]);
      
      // This is similar to Paginator->limitControl, but we have to manually
      // re-insert query params that we want to maintain through the limit adjustment

      // Note: we specifically do NOT retain the 'page' param, because we should always go
      // back to page one when using this form; otherwise we can easily get a page/limit mismatch that breaks.
      $queryParams = ['sort', 'direct'];
      
      if(!empty($vv_primary_link)) {
        $queryParams[] = $vv_primary_link;
      }
      
      foreach($queryParams as $p) {
        if(!empty($this->request->getQuery($p))) {
          print $this->Form->hidden($p, ['default' => $this->request->getQuery($p)]);
        }
      }

      print $this->Form->control('limit', [
        'id' => 'pagination-limit',
        'type' => 'select',
        'label' => __($product.'.op.page.display'),
        'value' => $this->request->getQuery('limit'),
        'options' => [25 => 25, 50 => 50, 100 => 100]
      ]);
      
      print $this->Form->end();
    ?>
    
    <script nonce="<?= $vv_js_nonce ?>">
      $('#pagination-limit').change(function() {
        $(this).closest('form').submit();
      });
    </script>
    
  <?php endif; ?>
  
</div>

