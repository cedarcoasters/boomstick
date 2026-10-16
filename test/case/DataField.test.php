<?php

namespace BoomStickTest;

use BoomStick\Lib\Data\Field;
use BoomStick\Lib\Test\Kase;

final class DataFieldTest extends Kase
{
	public function testEmptyOptionDefaultsTrue()
	{
		$field = new Field('varchar(8)');
		$this->assertInstanceOf(Field::class, $field);
		$this->assertValueEquals('text', $field->type);
		$this->assertTrue($field->emptyOption === true);
	}

	public function testRequiredIfAndTabIndexRoundTrip()
	{
		$field = new Field('text');
		$field->requiredIf = (object)['otherField' => 'name', 'value' => 'yes', 'contains' => null];
		$field->tabIndex = 4;

		$this->assertValueEquals('name', $field->requiredIf->otherField);
		$this->assertValueEquals(4, $field->tabIndex);
	}

	public function testSetTypeRejectsUnknownType()
	{
		$caught = false;
		try {
			new Field('not-a-type');
		}
		catch(\InvalidArgumentException $e) {
			$caught = true;
		}
		$this->assertTrue($caught);
	}

	public function testBuildNumericOptions()
	{
		$attributes = Field::buildNumericOptions('unsigned', true, 'tinyint');
		$this->assertTrue(str_contains($attributes, 'data-min-value="0"'));

		$displayWidth = Field::buildNumericOptions('int(11)', true, 'int');
		$this->assertTrue(str_contains($displayWidth, 'data-min-value="-2147483648"') === true);
		$this->assertTrue(str_contains($displayWidth, 'data-double-precision-whole') === false);

		$decimal = Field::buildNumericOptions('decimal(10,2)', false, 'int');
		$this->assertTrue(str_contains($decimal, 'data-double-precision-whole="10"') === true);
		$this->assertTrue(str_contains($decimal, 'data-double-precision-decimal="2"') === true);
	}
}
