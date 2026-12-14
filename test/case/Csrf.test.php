<?php

namespace BoomStickTest;

use BoomStick\Lib\Session\LocalPHP;
use BoomStick\Lib\Test\Kase;

final class CsrfTest extends Kase
{
	public function testValidateCsrfTokenRejectsArray()
	{
		$local = new LocalPHP('kase', 60);
		$local->CSRFToken();
		$accepted = $local->validateCSRFToken(array('not-a-string'));
		$this->assertFalse($accepted);
	}
}
