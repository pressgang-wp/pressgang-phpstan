<?php
namespace Fixtures\GuardedRecursion;
use Fixtures\Guarded\HandlesDynamicGetters;
class Model extends \Timber\CoreEntity {
 use HandlesDynamicGetters;
 public function get_display_label(): string {
  return (string) $this->meta('display_label');
 }
}
