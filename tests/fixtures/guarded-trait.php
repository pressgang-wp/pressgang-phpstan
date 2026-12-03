<?php
namespace Fixtures\Guarded;
/** Stands in for framework versions whose trait guards a getter's self-reads. */
trait HandlesDynamicGetters {
 use \PressGang\Traits\HandlesDynamicGetters;
 /** @var array<string, true> */
 private array $resolving_getters = [];
}
