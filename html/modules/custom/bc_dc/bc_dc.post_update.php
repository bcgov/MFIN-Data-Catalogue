<?php

/**
 * @file
 * Post update functions for bc_dc.
 */

use Drupal\Core\Cache\Cache;

/**
 * Remove empty '<p></p>' Summary values from data_set nodes.
 *
 * These were written by bc_dc_node_presave() when a data_set was saved
 * without a body. They make the field non-empty, which hides the "Required"
 * marker on the Build page and lets the record pass required-field checks.
 */
function bc_dc_post_update_clear_empty_data_set_body(): string {
  $database = \Drupal::database();
  $empty_values = ['', '<p></p>'];

  $nids = $database->select('node__body', 'b')
    ->fields('b', ['entity_id'])
    ->condition('b.bundle', 'data_set')
    ->condition('b.body_value', $empty_values, 'IN')
    ->condition($database->condition('OR')
      ->isNull('b.body_summary')
      ->condition('b.body_summary', ''))
    ->distinct()
    ->execute()
    ->fetchCol();

  foreach (['node__body', 'node_revision__body'] as $table) {
    $database->delete($table)
      ->condition('bundle', 'data_set')
      ->condition('body_value', $empty_values, 'IN')
      ->condition($database->condition('OR')
        ->isNull('body_summary')
        ->condition('body_summary', ''))
      ->execute();
  }

  if ($nids) {
    \Drupal::entityTypeManager()->getStorage('node')->resetCache($nids);
    Cache::invalidateTags(array_map(fn ($nid) => 'node:' . $nid, $nids));
  }

  return (string) t('Cleared empty Summary on @count data_set nodes.', ['@count' => count($nids)]);
}
