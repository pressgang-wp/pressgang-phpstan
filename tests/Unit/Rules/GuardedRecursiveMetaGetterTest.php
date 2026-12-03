<?php
/**
 * GuardedRecursiveMetaGetterTest for PressGang static analysis.
 */

namespace PressGang\PHPStan\Tests\Unit\Rules;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PressGang\PHPStan\Rules\RecursiveMetaGetterRule;
/**
 * Verifies the rule stays silent when the framework's trait guards self-reads.
 *
 * @extends RuleTestCase<RecursiveMetaGetterRule>
 */
class GuardedRecursiveMetaGetterTest extends RuleTestCase {
	/** {@inheritDoc} */
	protected function getRule(): Rule {
		return self::getContainer()->getByType( RecursiveMetaGetterRule::class );
	}

	/** {@inheritDoc} */
	public static function getAdditionalConfigFiles(): array {
		return array( __DIR__ . '/../../phpstan-guarded.neon', __DIR__ . '/../../../rules.neon' );
	}

	/**
	 * A getter reading its own meta field is not reported.
	 *
	 * @return void
	 * @test
	 */
	public function allows_self_reads(): void {
		$this->analyse( array( __DIR__ . '/../../fixtures/guarded-recursion.php' ), array() );
	}
}
