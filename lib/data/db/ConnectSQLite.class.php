<?php
/**    ____                       _____ __  _      __
 *    / __ )____  ____  ____ ___ / ___// /_(_)____/ /__
 *   / __  / __ \/ __ \/ __ `__ \\__ \/ __/ / ___/ //_/
 *  / /_/ / /_/ / /_/ / / / / / /__/ / /_/ / /__/ ,<
 * /_____/\____/\____/_/ /_/ /_/____/\__/_/\___/_/|_|
 *
 * BoomStick.com - A framework for high explosive performance
 * Copyright 2012 - 2025, BlazePHP.com
 *
 * Licensed under The MIT License
 * Any redistribution of this file's contents, both
 * as a whole, or in part, must retain the above information
 *
 * @license       MIT License (http://www.opensource.org/licenses/mit-license.php)
 * @copyright     Copyright 2012 - 2025, BlazePHP.com
 * @link          http://blazePHP.com
 */

namespace BoomStick\Lib\Data\Db;

use \PDO;

class ConnectSQLite extends Connect
{
	private $dbLocation;

	public function __construct(string $path)
	{
		if(!is_file($path)) {
			throw new \InvalidArgumentException(__CLASS__.'::'.__FUNCTION__.' - The database file ['.$path.'] does not exist.');
		}

		$this->dbLocation = $path;
		$this->pdo = new PDO('sqlite:'.$path, null, null, [
			 PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION
			,PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
		]);
	}

	public function getDatabasePath(): string
	{
		return $this->dbLocation;
	}

	public function databaseExists(): bool
	{
		return is_file($this->dbLocation);
	}

	public function initTable()
	{
		return new TableSQLite($this);
	}
}
