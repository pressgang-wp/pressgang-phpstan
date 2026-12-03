<?php
namespace Fixtures\Properties;
use function PHPStan\Testing\assertType;
use PressGang\Attributes\Property;
class Person extends \Timber\CoreEntity {
 #[Property] protected function get_full_name(): string { return ''; }
 /** @return list<string> */
 #[Property] protected function get_tags(): array { return []; }
 #[Property] protected function get_partner(): ?Person { return null; }
 #[Property('headline')] protected function get_internal_title(): string { return ''; }
 #[Property] public function summary(): string { return ''; }
 /** @return non-empty-string */
 #[Property] protected function get_slug_label(): string { return 'x'; }
 #[Property] protected function get_first_name(): string {
  assertType('mixed', $this->meta('first_name'));
  assertType('string', $this->meta('full_name'));
  return '';
 }
 protected function get_helper(): string { return ''; }
}
class Student extends Person {
 protected function get_full_name(): string { return ''; }
}
class Plain {
 #[Property] protected function get_full_name(): string { return ''; }
}
class OwnMeta extends \Timber\CoreEntity {
 public function meta($field_name = '', $args = []): mixed { return null; }
 #[Property] protected function get_full_name(): string { return ''; }
}
function check(Person $person, Student $student, OwnMeta $own, string $key): void {
 assertType('string', $person->meta('full_name'));
 assertType('list<string>', $person->meta('tags'));
 assertType('Fixtures\\Properties\\Person|null', $person->meta('partner'));
 assertType('string', $person->meta('headline'));
 assertType('mixed', $person->meta('internal_title'));
 assertType('string', $person->meta('summary'));
 assertType('mixed', $person->meta('helper'));
 assertType('mixed', $person->meta($key));
 assertType('string', $student->meta('full_name'));
 assertType('mixed', $own->meta('full_name'));
 assertType('non-falsy-string|false', $person->full_name);
 assertType('non-empty-list<string>|false', $person->tags);
 assertType('Fixtures\\Properties\\Person|false', $person->partner);
 assertType('non-falsy-string|false', $person->headline);
 assertType('non-falsy-string|false', $student->full_name);
}
