<?php

namespace BoomStickTest;

use BoomStick\Lib\Data\Transform;
use BoomStick\Lib\Test\Kase;

final class DataTransformTest extends Kase
{
	public function testPercentToDecimal()
	{
		$this->assertValueEquals(0.125, Transform::percentToDecimal('12.5%', 100));
		$this->assertValueEquals(0.0, Transform::percentToDecimal('abc'));

		$names = [];
		foreach((new \ReflectionMethod(Transform::class, 'percentToDecimal'))->getParameters() as $parameter) {
			$names[] = $parameter->getName();
		}
		$this->assertFalse(in_array('range', $names, true));
	}

	public function testArrayToCSV()
	{
		$this->assertValueEquals('a,b', Transform::arrayToCSV(['a', 'b']));
		$this->assertValueEquals('a|b', Transform::arrayToCSV(['a', 'b'], '|'));
		$this->assertValueEquals('', Transform::arrayToCSV(''));
		$this->assertValueEquals('solo', Transform::arrayToCSV('solo'));
	}
}
