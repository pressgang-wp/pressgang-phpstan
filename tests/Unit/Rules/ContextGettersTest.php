<?php
/**
 * ContextGettersTest for PressGang static analysis.
 */

namespace PressGang\PHPStan\Tests\Unit\Rules;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PressGang\PHPStan\Rules\ContextGettersRule;
/**
 * Verifies rule diagnostics against source fixtures.
 *
 * @extends RuleTestCase<ContextGettersRule>
 */
class ContextGettersTest extends RuleTestCase {
	/** {@inheritDoc} */
	protected function getRule(): Rule {
		return self::getContainer()->getByType( ContextGettersRule::class );
	}

	/** {@inheritDoc} */
	public static function getAdditionalConfigFiles(): array {
		return array( __DIR__ . '/../../phpstan.neon', __DIR__ . '/../../../rules.neon' );
	}

	/**
	 * Checks contract.
	 *
	 * @return void
	 * @test
	 */
	public function checks_contract(): void {
		$this->analyse(
			array( __DIR__ . '/../../fixtures/manifests.php' ),
			array(
				array( 'Context manifest in Fixtures\\Manifests\\MissingController calls missing method get_missing().', 16 ),
				array( 'Context manifest in Fixtures\\Manifests\\MissingController calls missing method fetch_missing().', 16 ),
				array( 'Fixtures\\Manifests\\InvalidAttributedController::get_secret() is marked #[Context] so it must be public or protected and take no required parameters.', 41 ),
				array( 'Fixtures\\Manifests\\InvalidAttributedController::get_item() is marked #[Context] so it must be public or protected and take no required parameters.', 43 ),
				array( 'Fixtures\\Manifests\\ConflictController::get_both() is marked both #[Context] and as a context helper; it is published, so remove the helper marker or the #[Context].', 56 ),
			)
		);
	}
	/**
	 * Block helpers do not participate in controller manifests.
	 *
	 * @return void
	 * @test
	 */
	public function ignores_block_helpers(): void {
		$this->analyse( array( __DIR__ . '/../../fixtures/blocks.php' ), array() );
	}
}
