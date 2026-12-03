<?php
namespace Fixtures\GuardedTypes;
use function PHPStan\Testing\assertType;
use Fixtures\Guarded\HandlesDynamicGetters;
class Model extends \Timber\CoreEntity {
 use HandlesDynamicGetters;
 public function get_display_label(): string {
  assertType('mixed', $this->meta('display_label'));
  assertType('int', $this->meta('count'));
  return '';
 }
 public function get_count(): int { return 0; }
 public function other(): void {
  assertType('string', $this->meta('display_label'));
 }
}
function check(Model $model): void {
 assertType('string', $model->meta('display_label'));
}
