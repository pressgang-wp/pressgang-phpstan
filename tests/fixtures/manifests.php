<?php
namespace Fixtures\Manifests;
use PressGang\Controllers\AbstractController;
trait SharedGetter { protected function get_shared(): string { return ''; } }
abstract class ParentController extends AbstractController {
 protected function get_parent_value(): string { return ''; }
}
class ValidController extends ParentController {
 use SharedGetter;
 protected array $context_getters = ['shared', 'parent_value', 'alias' => 'fetch_posts', 'local'];
 protected function fetch_posts(): array { return []; }
 protected function get_local(): string { return ''; }
 /** @pressgang-context-helper */
 protected function get_helper(): string { return ''; }
}
class MissingController extends AbstractController {
 protected array $context_getters = ['missing', 'renamed' => 'fetch_missing'];
}
class OrphanController extends AbstractController {
 protected array $context_getters = [];
 protected function get_unused(): string { return ''; }
}
class InheritedManifest extends ValidController {}
class OverrideManifest extends ValidController {
 protected array $context_getters = ['shared', 'parent_value', 'local', 'alias' => 'fetch_posts'];
}
class OrdinaryClass {
 protected array $context_getters = ['missing'];
 protected function get_unused(): string { return ''; }
}
class AttributedController extends AbstractController {
 #[\PressGang\Attributes\Context]
 protected function get_outputs(): array { return []; }
 #[\PressGang\Attributes\Context('featured')]
 protected function get_hero_featured(): string { return ''; }
}
class AttributedChild extends AttributedController {
 protected function get_outputs(): array { return []; }
}
class InvalidAttributedController extends AbstractController {
 #[\PressGang\Attributes\Context]
 private function get_secret(): string { return ''; }
 #[\PressGang\Attributes\Context]
 protected function get_item(int $id): int { return $id; }
}
class HelperController extends AbstractController {
 #[\PressGang\Attributes\ContextHelper]
 protected function get_limit(): int { return 3; }
 #[\PressGang\Attributes\ContextHelper]
 protected function get_base(): int { return 1; }
}
class HelperChild extends HelperController {
 protected function get_base(): int { return 2; }
}
class ConflictController extends AbstractController {
 #[\PressGang\Attributes\Context]
 #[\PressGang\Attributes\ContextHelper]
 protected function get_both(): string { return ''; }
}
