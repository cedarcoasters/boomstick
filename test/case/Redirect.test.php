<?php

namespace BoomStickTest;

use BoomStick\Lib\ControllerAPI;
use BoomStick\Lib\Test\Kase;

class RedirectProbe extends ControllerAPI
{
	public function destinationIsValid($destination)
	{
		return $this->isValidRedirectDestination($destination);
	}
}

final class RedirectTest extends Kase
{
	public function testRelativeDestinations()
	{
		$probe = new RedirectProbe();
		$this->assertFalse($probe->destinationIsValid('//evil.example'));
		$this->assertFalse($probe->destinationIsValid('https://evil.example/'));
		$this->assertTrue($probe->destinationIsValid('/'));
		$this->assertTrue($probe->destinationIsValid('/not-found'));
	}
}
