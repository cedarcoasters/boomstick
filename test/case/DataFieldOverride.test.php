<?php

namespace BoomStickTest;

use BoomStick\Lib\Data\FieldOverride;
use BoomStick\Lib\Test\Kase;

final class DataFieldOverrideTest extends Kase
{
	public function testNewWithoutArguments()
	{
		$override = FieldOverride::new();
		$this->assertInstanceOf(FieldOverride::class, $override);
	}

	public function testSqlSkipUpdateStoresTheArgument()
	{
		$override = FieldOverride::new()->sqlSkipUpdate(true);
		$this->assertTrue($override->sqlSkipUpdate === true);
		$this->assertTrue(in_array('sqlSkipUpdate', $override->overridden));
	}

	public function testEmptyOptionRequiredIfAndTabIndexChain()
	{
		$override = FieldOverride::new();
		$back = $override->emptyOption(false)->requiredIf('name', 'yes', 'ye')->tabIndex(3.8);

		$this->assertTrue($back === $override);
		$this->assertTrue($override->emptyOption === false);
		$this->assertValueEquals('name', $override->requiredIf->otherField);
		$this->assertValueEquals('yes', $override->requiredIf->value);
		$this->assertValueEquals('ye', $override->requiredIf->contains);
		$this->assertValueEquals(3, $override->tabIndex);
		$this->assertInteger($override->tabIndex);
		$this->assertTrue(in_array('emptyOption', $override->overridden));
		$this->assertTrue(in_array('requiredIf', $override->overridden));
		$this->assertTrue(in_array('tabIndex', $override->overridden));
	}
}
