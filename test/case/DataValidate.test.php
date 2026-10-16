<?php

namespace BoomStickTest;

use BoomStick\Lib\Data\Validate;
use BoomStick\Lib\Test\Kase;

final class DataValidateTest extends Kase
{
	public function testCheckMaxCharLength()
	{
		Validate::checkMaxCharLength('abcd', 4);
		$error = $this->valueError(function() {
			Validate::checkMaxCharLength('abcde', 4);
		});
		$this->assertTrue(str_contains($error->getMessage(), '4'));
		$this->assertTrue(str_contains($error->getMessage(), '10') === false);
	}

	public function testCheckMaxNumericRange()
	{
		Validate::checkMaxNumericRange(10, 10);
		$this->valueError(function() {
			Validate::checkMaxNumericRange(11, 10);
		});
		$this->valueError(function() {
			Validate::checkMaxNumericRange(-11, 10);
		});
	}

	public function testCheckGreaterThanZero()
	{
		Validate::checkGreaterThanZero(1);
		$this->valueError(function() {
			Validate::checkGreaterThanZero(0);
		});
	}

	public function testIsValidDBEntity()
	{
		Validate::isValidDBEntity('good_name');
		$this->valueError(function() {
			Validate::isValidDBEntity('Bad');
		});
	}

	public function testIsValidCode()
	{
		Validate::isValidCode('A_b-1');
		$this->valueError(function() {
			Validate::isValidCode('bad name');
		});
	}

	public function testIsValidCodeUpperOnly()
	{
		Validate::isValidCodeUpperOnly('AB_1');
		$this->valueError(function() {
			Validate::isValidCodeUpperOnly('ab');
		});
	}

	public function testIsValidCodeLowerOnly()
	{
		Validate::isValidCodeLowerOnly('ab_1');
		$this->valueError(function() {
			Validate::isValidCodeLowerOnly('AB');
		});
	}

	public function testIsValidDBEntityCSV()
	{
		Validate::isValidDBEntityCSV('aa,bb');
		$this->valueError(function() {
			Validate::isValidDBEntityCSV('aa,BB');
		});
	}

	public function testIsLinkURL()
	{
		Validate::isLinkURL('https://google.com/');
		$this->valueError(function() {
			Validate::isLinkURL('not a url');
		});
	}

	private function valueError(callable $fn)
	{
		try {
			$fn();
		}
		catch(\ValueError $error) {
			return $error;
		}
		throw new \Exception('ValueError was not thrown');
	}
}
